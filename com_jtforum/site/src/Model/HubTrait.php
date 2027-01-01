<?php
/** @license GNU General Public License version 2 or later */
namespace JoomlaTR\Component\JtForum\Site\Model;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use JoomlaTR\Component\JtForum\Administrator\Helper\WritePolicy;

defined('_JEXEC') or die;

trait HubTrait
{
    private function hubUser(): int
    {
        $u = $this->getCurrentUser();
        if (!$u->id || $u->guest || $u->block) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }
        return (int) $u->id;
    }

    private function preferences(int $id): array
    {
        return $this->getDatabase()->setQuery("SELECT * FROM #__jtforum_prefs WHERE user_id=$id")->loadAssoc()
            ?: ['visible'=>(int) ((int) ComponentHelper::getParams('com_jtforum')->get('hub_online', 1) === 2), 'accept_pm'=>1, 'bell'=>1];
    }

    private function messaging(): bool
    {
        $p = ComponentHelper::getParams('com_jtforum');
        return $p->get('hub_pm', 0) && $p->get('member_pages', 1);
    }

    public function hub(): array
    {
        $id = $this->hubUser();
        $p = ComponentHelper::getParams('com_jtforum');
        $prefs = $this->preferences($id);
        $pm = $this->messaging();
        return [
            'prefs'=>$prefs, 'pm'=>$pm, 'bell'=>$prefs['bell'] && $p->get('hub_bell', 1),
            'unread'=>$pm ? (int) $this->getDatabase()->setQuery("SELECT COUNT(*) FROM #__jtforum_messages m JOIN #__users u ON u.id=m.user_id AND u.block=0 WHERE m.peer=$id AND m.opened=0")->loadResult() : 0,
            'me'=>$p->get('hub_avatar', 1) ? ($this->memberCards([$id])[$id] ?? []) : [],
        ];
    }

    public function activeMembers(): array
    {
        $params = ComponentHelper::getParams('com_jtforum');
        $mode = (int) $params->get('hub_online', 1);
        if (!in_array($mode, [1, 2], true)) {
            return [];
        }
        // A saved privacy preference always overrides the site default.
        $default = $mode === 2 ? 1 : 0;
        $db = $this->getDatabase();
        $stamp = 's.' . $db->quoteName('time');
        if ($db->getServerType() === 'postgresql') {
            $stamp = "CAST($stamp AS BIGINT)";
        }
        $rows = $db->setQuery("SELECT DISTINCT u.id,u.name FROM #__session s
            LEFT JOIN #__jtforum_prefs f ON f.user_id=s.userid
            JOIN #__users u ON u.id=s.userid AND u.block=0
            WHERE COALESCE(f.visible,$default)=1 AND s.client_id=0 AND s.guest=0 AND s.userid>0 AND $stamp > ".(time()-300)." ORDER BY u.name,u.id", 0, 30)->loadAssocList();
        if ($rows && $params->get('member_pages', 1) && $params->get('member_avatars', 1) && $params->get('hub_avatar', 1)) {
            $query = $db->createQuery()->select('user_id, avatar')->from('#__jtforum_profiles')
                ->whereIn('user_id', array_map('intval', array_column($rows, 'id')), \Joomla\Database\ParameterType::INTEGER);
            $avatars = $db->setQuery($query)->loadAssocList('user_id');
            foreach ($rows as $index => $row) {
                $rows[$index]['avatar'] = $avatars[$row['id']]['avatar'] ?? '';
            }
        }
        return $rows;
    }

    private function contact(int $peer, array $categories): array
    {
        $id = $this->hubUser();
        $db = $this->getDatabase();
        if (!$this->messaging() || $peer < 1 || $peer === $id) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'), 404);
        }
        $pair = "(user_id=$id AND peer=$peer) OR (user_id=$peer AND peer=$id)";
        $existing = $db->setQuery("SELECT id FROM #__jtforum_messages WHERE $pair",0,1)->loadResult();
        if (!$existing) {
            $this->member($peer, $categories);
        }
        $name = $db->setQuery("SELECT name FROM #__users WHERE id=$peer AND block=0")->loadResult();
        if (!$name) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'),404);
        }
        $blocks = $db->setQuery("SELECT user_id FROM #__jtforum_blocks WHERE $pair")->loadColumn();
        return ['name'=>$name,'peer'=>$peer,'blocked'=>in_array($id,$blocks),
            'allowed'=>!$blocks && $this->preferences($peer)['accept_pm'] && $this->preferences($id)['accept_pm']];
    }

    public function mailbox(int $peer, int $start, array $categories): array
    {
        $id = $this->hubUser();
        $db = $this->getDatabase();
        if (!$this->messaging()) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'),404);
        }
        $data = $peer ? $this->contact($peer, $categories) : [];
        $pair = "(m.user_id=$id OR m.peer=$id)";
        if ($peer) {
            $pair = "((m.user_id=$id AND m.peer=$peer) OR (m.user_id=$peer AND m.peer=$id))";
            $query = "SELECT m.* FROM #__jtforum_messages m WHERE $pair ORDER BY m.id DESC";
        } else {
            $query = "SELECT u.name,u.id AS peer,x.last_id,x.unread FROM
                (SELECT CASE WHEN m.user_id=$id THEN m.peer ELSE m.user_id END AS contact_id,
                MAX(m.id) AS last_id, SUM(CASE WHEN m.peer=$id AND m.opened=0 THEN 1 ELSE 0 END) AS unread
                FROM #__jtforum_messages m WHERE $pair GROUP BY CASE WHEN m.user_id=$id THEN m.peer ELSE m.user_id END) x
                JOIN #__users u ON u.id=x.contact_id AND u.block=0 ORDER BY x.last_id DESC";
        }
        $rows = $db->setQuery($query,$start,31)->loadAssocList();
        return $data + ['rows'=>array_slice($rows,0,30),'more'=>count($rows)>30,'start'=>$start];
    }

    public function hubAction(string $op, int $peer, $post): void
    {
        $id = $this->hubUser();
        $db = $this->getDatabase();
        $params = ComponentHelper::getParams('com_jtforum');
        $db->transactionStart();
        try {
            WritePolicy::lock($db);
            if ($op === 'settings') {
                $old = $this->preferences($id);
                $visible = $params->get('hub_online',1) ? (int)$post->getBool('visible') : (int)$old['visible'];
                $accept = $this->messaging() ? (int)$post->getBool('accept_pm') : (int)$old['accept_pm'];
                $bell = $params->get('hub_bell',1) ? (int)$post->getBool('bell') : (int)$old['bell'];
                $db->setQuery("DELETE FROM #__jtforum_prefs WHERE user_id=$id")->execute();
                $db->setQuery("INSERT INTO #__jtforum_prefs (user_id,visible,accept_pm,bell) VALUES ($id,$visible,$accept,$bell)")->execute();
            } else {
                $user = $this->contact($peer,$this->getCategories());
                switch ($op) {
                    case 'read':
                        $last = max(0,$post->getInt('last'));
                        $db->setQuery("UPDATE #__jtforum_messages SET opened=1 WHERE peer=$id AND user_id=$peer AND id<=$last")->execute();
                        break;
                    case 'block':
                    case 'unblock':
                        $db->setQuery("DELETE FROM #__jtforum_blocks WHERE user_id=$id AND peer=$peer")->execute();
                        if ($op === 'block') {
                            $db->setQuery("INSERT INTO #__jtforum_blocks (user_id,peer) VALUES ($id,$peer)")->execute();
                        }
                        break;
                    case 'send':
                        $this->checkPosting();
                        if (!$user['allowed']) {
                            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_HUB_BLOCKED'));
                        }
                        $body = trim($post->getString('message',''));
                        if ($body === '' || mb_strlen($body)>2000 || !mb_check_encoding($body,'UTF-8')) {
                            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_HUB_INVALID'));
                        }
                        $now = time();
                        $window = $db->setQuery("SELECT COUNT(*) AS total, MAX(sent_at) AS recent FROM #__jtforum_messages WHERE user_id=$id AND sent_at>".($now-86400))->loadObject();
                        if ($window->total >= max(1,min(500,(int)$params->get('hub_daily',30)))
                            || $now-(int)$window->recent < max(1,min(3600,(int)$params->get('hub_interval',30)))) {
                            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_HUB_LIMIT'));
                        }
                        $row = (object)['user_id'=>$id,'peer'=>$peer,'body'=>$body,'sent_at'=>$now];
                        $db->insertObject('#__jtforum_messages',$row);
                        break;
                    default:
                        throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'),404);
                }
            }
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    public function favoriteIds(int $topic): array
    {
        $id = $this->hubUser();
        return $this->getDatabase()->setQuery("SELECT post_id FROM #__jtforum_favorites WHERE user_id=$id AND topic_id=$topic")->loadColumn();
    }

    public function favoritePosts(array $categories, int $start): array
    {
        $id = $this->hubUser();
        $cats = implode(',',array_map('intval',array_keys($categories))) ?: '0';
        $rows = $this->getDatabase()->setQuery("SELECT f.topic_id,f.post_id,t.title,
            (SELECT COUNT(*) FROM #__jtforum_posts priorpost WHERE priorpost.topic_id=t.id AND priorpost.state=1 AND priorpost.id<f.post_id) AS preceding_count
            FROM #__jtforum_favorites f JOIN #__jtforum_topics t ON t.id=f.topic_id
            WHERE f.user_id=$id AND t.state=1 AND t.catid IN ($cats)
            AND (f.post_id=0 OR EXISTS (SELECT 1 FROM #__jtforum_posts p WHERE p.id=f.post_id AND p.topic_id=t.id AND p.state=1))
            ORDER BY f.saved_at DESC,f.topic_id DESC,f.post_id DESC",$start,31)->loadAssocList();
        return ['rows'=>array_slice($rows,0,30),'more'=>count($rows)>30,'start'=>$start];
    }

    public function saveFavorite(int $topic, int $post, bool $save): void
    {
        $id = $this->hubUser();
        $this->getTopic($topic,$this->getCategories());
        $db = $this->getDatabase();
        if ($post < 0 || ($post && !$db->setQuery("SELECT id FROM #__jtforum_posts WHERE id=$post AND topic_id=$topic AND state=1")->loadResult())) {
            throw new \RuntimeException(Text::_('JERROR_PAGE_NOT_FOUND'),404);
        }
        $sql = "DELETE FROM #__jtforum_favorites WHERE user_id=$id AND topic_id=$topic AND post_id=$post";
        if ($save) {
            $sql = "INSERT INTO #__jtforum_favorites (user_id,topic_id,post_id,saved_at) VALUES ($id,$topic,$post,".time().")";
            $sql .= $db->getServerType()==='postgresql' ? ' ON CONFLICT DO NOTHING' : ' ON DUPLICATE KEY UPDATE saved_at=saved_at';
        }
        $db->setQuery($sql)->execute();
    }

    private function signal(int $topic, int $post, string $kind, bool $active): void
    {
        $db = $this->getDatabase();
        $actor = $this->hubUser();
        $where = $kind === 'solution' ? '' : " AND post_id=$post";
        $db->setQuery("DELETE FROM #__jtforum_signals WHERE topic_id=$topic AND actor=$actor AND kind=".$db->quote($kind).$where)->execute();
        if (!$active || !ComponentHelper::getParams('com_jtforum')->get('hub_'.$kind,1)) return;
        $owner = (int)$db->setQuery($post
            ? "SELECT user_id FROM #__jtforum_posts WHERE id=$post AND topic_id=$topic AND state=1"
            : "SELECT user_id FROM #__jtforum_topics WHERE id=$topic AND state=1")->loadResult();
        if ($owner && $owner !== $actor) {
            $row = (object)['user_id'=>$owner,'actor'=>$actor,'topic_id'=>$topic,'post_id'=>$post,'kind'=>$kind,'sent_at'=>time()];
            $db->insertObject('#__jtforum_signals',$row);
        }
    }
}
