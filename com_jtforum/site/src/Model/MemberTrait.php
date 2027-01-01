<?php
/** @license GNU General Public License version 2 or later */
namespace JoomlaTR\Component\JtForum\Site\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use JoomlaTR\Component\JtForum\Administrator\Helper\WritePolicy;

\defined('_JEXEC') or die;

trait MemberTrait
{
    public function pageLength(bool $replies): int
    {
        $params = ComponentHelper::getParams('com_jtforum');
        return max(5, min(100, (int) ($replies ? $params->get('reply_page', 50) : $params->get('topic_page', 30))));
    }

    public function memberCards(array $ids): array
    {
        $params = ComponentHelper::getParams('com_jtforum');
        if (!$ids || !$params->get('member_pages', 1)) {
            return [];
        }
        $db = $this->getDatabase();
        $fields = ['u.id', 'u.name', 'u.registerDate', 'p.bio'];
        if ($params->get('member_avatars', 1)) {
            $fields[] = 'p.avatar';
        }
        if ($params->get('member_signatures', 1)) {
            $fields[] = 'p.signature';
        }
        $query = $db->createQuery()->select($db->quoteName($fields))
            ->from($db->quoteName('#__users', 'u'))
            ->leftJoin('#__jtforum_profiles AS p ON p.user_id = u.id')
            ->where($db->quoteName('u.block') . ' = 0')
            ->whereIn('u.id', array_map('intval', $ids), \Joomla\Database\ParameterType::INTEGER);
        $cards = $db->setQuery($query)->loadAssocList('id');
        $groups = array_filter(array_map('intval', (array) $params->get('verified_groups', [])));
        if ($cards && $groups) {
            $membership = $db->createQuery()->select('user_id')->from('#__user_usergroup_map')
                ->whereIn('user_id', array_keys($cards), \Joomla\Database\ParameterType::INTEGER)
                ->whereIn('group_id', array_values($groups), \Joomla\Database\ParameterType::INTEGER);
            foreach ($db->setQuery($membership)->loadColumn() as $id) {
                $cards[$id]['verified'] = true;
            }
        }
        return $cards;
    }

    public function discussionRoles(array $cards, array $records): array
    {
        $roles = [];
        $admins = [];
        foreach ($records as $row) {
            $id = (int) $row['user_id'];
            $category = (int) $row['catid'];
            if (!isset($cards[$id]) || isset($roles[$category][$id])) {
                continue;
            }
            $admins[$id] ??= \Joomla\CMS\Access\Access::check($id, 'core.admin')
                || \Joomla\CMS\Access\Access::check($id, 'core.admin', 'com_jtforum');
            $roles[$category][$id] = $admins[$id] ? 'ADMIN'
                : (\Joomla\CMS\Access\Access::check($id, 'forum.moderate', 'com_jtforum.category.' . $category) ? 'MOD' : '');
        }
        return $roles;
    }

    public function member(int $id, array $categories): array
    {
        $card = $this->memberCards([$id])[$id] ?? null;
        $db = $this->getDatabase();
        $own = $id === (int) $this->getCurrentUser()->id;
        if (!$card || $id <= 0) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }
        $card['own'] = $own;
        $card['bio'] = (string) $db->setQuery('SELECT bio FROM #__jtforum_profiles WHERE user_id = ' . $id)->loadResult();
        $visible = implode(',', array_map('intval', array_keys($categories))) ?: '0';
        $scope = ' WHERE t.state = 1 AND t.catid IN (' . $visible . ')';
        $topics = ' FROM #__jtforum_topics AS t';
        $posts = ' INNER JOIN #__jtforum_posts AS p ON p.topic_id = t.id AND p.state = 1';
        foreach (['topics', 'replies'] as $type) {
            $offset = max(0, (int)$this->getState('member.'.$type, 0));
            $reply = $type === 'replies';
            $alias = $reply ? 'p' : 't';
            $from = $topics . ($reply ? $posts : '') . $scope . ' AND ' . $alias . '.user_id = ' . $id;
            $card[$type] = (int) $db->setQuery('SELECT COUNT(*)' . $from)->loadResult();
            $fields = $reply ? ', p.id AS post_id, (SELECT COUNT(*) FROM #__jtforum_posts AS prev WHERE prev.topic_id = t.id AND prev.state = 1 AND prev.id < p.id) AS preceding' : '';
            $offset = min(intdiv(max(0,$card[$type]-1),10),intdiv($offset,10))*10;
            $card[$type.'_start'] = $offset;
            $card[$type . '_list'] = $db->setQuery('SELECT t.id, t.title, ' . $alias . '.created' . $fields
                . $from . ' ORDER BY ' . $alias . '.created DESC, ' . $alias . '.id DESC', $offset, 10)->loadAssocList();
        }
        if (!$own && !$card['topics'] && !$card['replies']) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }
        if (ComponentHelper::getParams('com_jtforum')->get('member_likes', 1)) {
            $card['likes'] = (int) $db->setQuery('SELECT COUNT(*)' . $topics
                . ' JOIN #__jtforum_likes AS l ON l.topic_id = t.id'
                . ' LEFT JOIN #__jtforum_posts AS p ON p.topic_id = t.id AND p.id = l.post_id AND p.state = 1'
                . $scope . ' AND ((l.post_id = 0 AND t.user_id = ' . $id . ') OR p.user_id = ' . $id . ')')->loadResult();
        }
        $user = $this->getUserFactory()->loadUserById($id);
        $card['role'] = $user->authorise('core.admin', 'com_jtforum') ? 'ADMIN' : '';
        if (!$card['role']) {
            foreach ($categories as $category => $row) {
                if ($user->authorise('forum.moderate', 'com_jtforum.category.' . (int) $category)) {
                    $card['role'] = 'MOD';
                    break;
                }
            }
        }
        return $card;
    }

    private function avatar(array $file): string
    {
        $error = new \InvalidArgumentException(Text::_('COM_JTFORUM_MEMBER_IMAGE_ERROR'));
        $path = $file['tmp_name'] ?? '';
        if (!function_exists('imagecreatefromstring') || !function_exists('imagejpeg')
            || ($file['error'] ?? -1) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || filesize($path) > 1048576) {
            throw $error;
        }
        $info = @getimagesize($path);
        if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || min($info[0], $info[1]) < 1 || max($info[0], $info[1]) > 2048) {
            throw $error;
        }
        $bytes = file_get_contents($path);
        $image = $bytes === false ? null : \JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy::decodeImage($bytes, $info);
        if (!$image) {
            throw $error;
        }
        $size = min($info[0], $info[1]);
        $out = imagecreatetruecolor(128, 128);
        if (!$out) {
            throw $error;
        }
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagecopyresampled($out, $image, 0, 0, intdiv($info[0]-$size, 2), intdiv($info[1]-$size, 2), 128, 128, $size, $size);
        ob_start();
        try {
            if (!imagejpeg($out, null, 82)) {
                throw $error;
            }
            // Only the generated thumbnail is stored, never the uploaded original.
            return base64_encode(ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }

    public function saveMember(string $bio, string $signature, array $file, bool $remove): void
    {
        $params = ComponentHelper::getParams('com_jtforum');
        $user = $this->getCurrentUser();
        $id = (int) $user->id;
        if (!$id || $user->guest || $user->block || !$params->get('member_pages', 1)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        if (mb_strlen($bio) > 600 || mb_strlen($signature) > 160) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }
        $avatar = $params->get('member_avatars', 1) && !$remove && ($file['error'] ?? 4) !== UPLOAD_ERR_NO_FILE
            ? $this->avatar($file) : null;
        $db = $this->getDatabase();
        $db->transactionStart();
        try {
            WritePolicy::check($db, $id);
            $old = $db->setQuery('SELECT * FROM #__jtforum_profiles WHERE user_id = ' . $id)->loadObject();
            $record = (object) ['user_id' => $id, 'bio' => $bio,
                'signature' => $params->get('member_signatures', 1) ? $signature : ($old->signature ?? ''),
                'avatar' => $remove ? '' : ($avatar ?? $old->avatar ?? '')];
            if ($old) {
                $db->updateObject('#__jtforum_profiles', $record, 'user_id');
            } else {
                $db->insertObject('#__jtforum_profiles', $record);
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }
}
