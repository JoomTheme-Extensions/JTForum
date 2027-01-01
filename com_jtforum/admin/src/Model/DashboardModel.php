<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Model;

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseModel;
use Joomla\CMS\User\CurrentUserInterface;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Database\ParameterType;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentStorage;

\defined('_JEXEC') or die;

final class DashboardModel extends BaseModel implements DatabaseAwareInterface, CurrentUserInterface
{
    use DatabaseAwareTrait;
    use CurrentUserTrait;
    use ModerationScopeTrait;

    public function memberData(int $id): array
    {
        $this->checkAccess();
        $db = $this->getDatabase();
        $data = $db->setQuery('SELECT COUNT(*) AS profiles FROM #__jtforum_profiles')->loadAssoc();
        $data['muted'] = (int)$db->setQuery('SELECT COUNT(*) FROM #__jtforum_members WHERE muted_until>'.time())->loadResult();
        if ($id>0) {
            $data['user'] = $db->setQuery("SELECT u.id,u.name,p.bio,p.signature,m.muted_until FROM #__users u LEFT JOIN #__jtforum_profiles p ON p.user_id=u.id LEFT JOIN #__jtforum_members m ON m.user_id=u.id WHERE u.id=$id")->loadAssoc();
        }
        return $data;
    }

    public function saveMemberSettings(int $id,int $hours,string $operation,string $bio,string $signature): void
    {
        $this->checkAccess();
        if (!$this->getCurrentUser()->authorise('core.admin','com_jtforum') || $id<=0 || empty($this->memberData($id)['user'])
            || $hours < -1 || $hours>8760 || mb_strlen($bio)>600 || mb_strlen($signature)>160) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        }
        $db=$this->getDatabase();
        $db->transactionStart();
        try {
            \JoomlaTR\Component\JtForum\Administrator\Helper\WritePolicy::lock($db);
            if ($hours>=0) {
                $db->setQuery("DELETE FROM #__jtforum_members WHERE user_id=$id")->execute();
                if ($hours) {
                    $ban=(object)['user_id'=>$id,'muted_until'=>time()+3600*$hours];
                    $db->insertObject('#__jtforum_members',$ban);
                }
            }
            if ($operation==='avatar') {
                $db->setQuery("UPDATE #__jtforum_profiles SET avatar='' WHERE user_id=$id")->execute();
            } elseif ($operation==='profile') {
                $row=(object)['user_id'=>$id,'bio'=>$bio,'signature'=>$signature];
                if ($db->setQuery("SELECT user_id FROM #__jtforum_profiles WHERE user_id=$id")->loadResult()) {
                    $db->updateObject('#__jtforum_profiles',$row,'user_id');
                } else {
                    $row->avatar='';
                    $db->insertObject('#__jtforum_profiles',$row);
                }
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    public function hasCategories(): bool
    {
        $this->checkAccess();
        $db = $this->getDatabase();
        $query = $db->createQuery()->select('id')->from($db->quoteName('#__categories'))
            ->where("extension = 'com_jtforum' AND published <> -2");
        return (bool) $db->setQuery($query, 0, 1)->loadResult();
    }

    public function getOverview(int $limit = 5): array
    {
        $categories = $this->categories();
        if (!$categories) {
            return ['counts' => [], 'recent' => []];
        }

        $db = $this->getDatabase();
        $base = $db->createQuery()
            ->from($db->quoteName('#__jtforum_topics', 't'))
            ->whereIn($db->quoteName('t.catid'), array_keys($categories), ParameterType::INTEGER);
        $counts = (clone $base)->select('COUNT(*) AS total')
            ->select('COUNT(CASE WHEN t.state = 0 THEN 1 END) AS hidden_count')
            ->select('COUNT(CASE WHEN t.locked = 1 THEN 1 END) AS locked_count')
            ->select('COUNT(CASE WHEN t.pinned = 1 THEN 1 END) AS pinned_count');
        $data = $db->setQuery($counts)->loadAssoc();
        $reported = (clone $base)->select('COUNT(*)')
            ->where('EXISTS (SELECT 1 FROM #__jtforum_reports r WHERE r.topic_id = t.id AND r.state = 0)');
        $data['reported'] = (int) $db->setQuery($reported)->loadResult();

        $data['categories'] = count($categories);
        foreach (['replies' => 'posts', 'open_reports' => 'reports'] as $key => $table) {
            $query = (clone $base)->select('COUNT(*)')
                ->join('INNER', $db->quoteName('#__jtforum_' . $table, 'a') . ' ON a.topic_id = t.id');
            if ($key === 'open_reports') {
                $query->where('a.state = 0');
            }
            $data[$key] = (int) $db->setQuery($query)->loadResult();
        }

        if ($limit === 0) {
            return ['counts' => $data, 'recent' => []];
        }
        $limit = in_array($limit, [3, 5, 10, 20], true) ? $limit : 5;
        $latest = $base->select($db->quoteName(['t.id', 't.catid', 't.title', 't.created', 't.state']))
            ->order($db->quoteName('t.id') . ' DESC');
        $recent = $db->setQuery($latest, 0, $limit)->loadAssocList();
        foreach ($recent as $index => $row) {
            $recent[$index]['category'] = $categories[(int) $row['catid']];
        }

        return ['counts' => $data, 'recent' => $recent];
    }

    private function checkAccess(): void
    {
        $user = $this->getCurrentUser();
        if ($user->guest || $user->block || !$user->authorise('core.admin', 'com_jtforum')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
    }

    public function getLegacyCount(): int
    {
        $this->checkAccess();
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select('COUNT(*)')
            ->from($db->quoteName('#__jtforum_attachments'))
            ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''));

        return (int) $db->setQuery($query)->loadResult();
    }

    public function migrateAttachments(): int
    {
        $this->checkAccess();
        AttachmentStorage::directory(true);
        $db = $this->getDatabase();
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'topic_id']))
            ->from($db->quoteName('#__jtforum_attachments'))
            ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
            ->order($db->quoteName('id') . ' ASC');
        $rows = $db->setQuery($query, 0, 10)->loadAssocList();
        $count = 0;

        foreach ($rows as $row) {
            $id = (int) $row['id'];
            $topic = (int) $row['topic_id'];
            $key = '';
            $committing = false;
            $db->transactionStart();
            try {
                // Use the existing topic lock convention to serialize moderator removal.
                $query = $db->createQuery()
                    ->update($db->quoteName('#__jtforum_topics'))
                    ->set($db->quoteName('id') . ' = ' . $db->quoteName('id'))
                    ->where($db->quoteName('id') . ' = :topic')
                    ->bind(':topic', $topic, ParameterType::INTEGER);
                $db->setQuery($query)->execute();
                $query = $db->createQuery()
                    ->select($db->quoteName(['payload', 'size_bytes', 'digest']))
                    ->from($db->quoteName('#__jtforum_attachments'))
                    ->where($db->quoteName('id') . ' = :id')
                    ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
                    ->bind(':id', $id, ParameterType::INTEGER);
                $file = $db->setQuery($query)->loadAssoc();
                if ($file) {
                    $bytes = AttachmentStorage::readLegacy($file['payload'], (int) $file['size_bytes'], $file['digest']);
                    $key = AttachmentStorage::write($bytes, (int) $file['size_bytes'], $file['digest']);
                    // The file was read back and hash-checked before clearing the old payload.
                    $query = $db->createQuery()
                        ->update($db->quoteName('#__jtforum_attachments'))
                        ->set($db->quoteName('storage_key') . ' = :key')
                        ->set($db->quoteName('payload') . ' = ' . $db->quote(''))
                        ->where($db->quoteName('id') . ' = :id')
                        ->where($db->quoteName('storage_key') . ' = ' . $db->quote(''))
                        ->bind(':key', $key)
                        ->bind(':id', $id, ParameterType::INTEGER);
                    $db->setQuery($query)->execute();
                    if ($db->getAffectedRows() !== 1) {
                        throw new \RuntimeException(Text::_('COM_JTFORUM_STORAGE_UNAVAILABLE'));
                    }
                }
                $committing = true;
                $db->transactionCommit();
                if ($file) {
                    $count++;
                }
            } catch (\Throwable $error) {
                $db->transactionRollback();
                if (!$committing) {
                    AttachmentStorage::remove($key);
                }
                throw new \RuntimeException(Text::sprintf('COM_JTFORUM_MIGRATION_FAILED', $id), 0, $error);
            }
        }

        return $count;
    }
}
