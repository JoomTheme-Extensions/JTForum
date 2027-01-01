<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Model;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use JoomlaTR\Component\JtForum\Administrator\Helper\WritePolicy;
defined('_JEXEC') or die;

trait CommunityTrait
{
    private function checkPosting(): void
    {
        $id = (int) $this->getCurrentUser()->id;
        $until = $this->getDatabase()->setQuery("SELECT muted_until FROM #__jtforum_members WHERE user_id=$id")->loadResult();
        if ((int) $until > time()) {
            throw new \InvalidArgumentException(Text::_('COM_JTFORUM_MUTED'));
        }
    }

    private function publication(int $category): int
    {
        $this->checkPosting();
        $pending = ComponentHelper::getParams('com_jtforum')->get('approval', 0)
            && !$this->canPost($category, 'forum.moderate');
        $this->setState('forum.pending', $pending);
        return (int) !$pending;
    }

    public function markSeen(int $topic): void
    {
        $id = (int) $this->getCurrentUser()->id;
        if (!$id || $topic < 0) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        if ($topic) $this->getTopic($topic, $this->getCategories());
        $db = $this->getDatabase();
        $time = time();
        $sql = "INSERT INTO #__jtforum_seen (user_id,topic_id,seen_at) VALUES ($id,$topic,$time)";
        $sql .= $db->getServerType() === 'postgresql'
            ? ' ON CONFLICT (user_id,topic_id) DO UPDATE SET seen_at=EXCLUDED.seen_at'
            : " ON DUPLICATE KEY UPDATE seen_at=$time";
        $db->setQuery($sql)->execute();
    }

    public function community(array $categories, ?array $topic, array $records): array
    {
        $db = $this->getDatabase();
        $user = $this->getCurrentUser();
        $id = (int) $user->id;
        $ids = implode(',',array_map('intval',array_keys($categories))) ?: '0';
        $scope = " FROM #__jtforum_topics t WHERE t.state=1 AND t.catid IN ($ids)";
        $data = ['seen'=>[], 'alerts'=>[], 'related'=>[]];
        if ($id) {
            $wanted = implode(',', array_map('intval', $topic ? [$topic['id']] : array_column($records,'id'))) ?: '0';
            $data['seen'] = $db->setQuery("SELECT topic_id,seen_at FROM #__jtforum_seen WHERE user_id=$id AND topic_id IN (0,$wanted)")->loadAssocList('topic_id','seen_at');
        }
        if ($topic) {
            $cat = (int) $topic['catid'];
            $tid = (int) $topic['id'];
            $words = array_slice(array_filter(preg_split('/[^\pL\pN]+/u',$topic['title']),fn($w)=>mb_strlen($w)>=4),0,6);
            if ($words) {
                $match = implode(' OR ',array_map(fn($w)=>'LOWER(t.title) LIKE '.$db->quote('%'.mb_strtolower($w).'%'),$words));
                $data['related']=$db->setQuery("SELECT t.id,t.title".$scope." AND t.catid=$cat AND t.id<>$tid AND ($match) ORDER BY t.id DESC",0,5)->loadAssocList();
            }
            return $data;
        }
        $data['stats']=$db->setQuery('SELECT COUNT(*) AS topics, COALESCE(SUM((SELECT COUNT(*) FROM #__jtforum_posts p WHERE p.topic_id=t.id AND p.state=1)),0) AS replies'.$scope)->loadAssoc();
        return $data;
    }

    public function notices(array $categories): array
    {
        $db = $this->getDatabase();
        $user = $this->getCurrentUser();
        $id = (int)$user->id;
        if (!$id || !$categories) return [];
        $ids = implode(',',array_map('intval',array_keys($categories)));
        $cfg = ComponentHelper::getParams('com_jtforum');
        $on = fn($key) => $cfg->get('hub_'.$key,1);
        $follow = $on('follow') ? "EXISTS (SELECT 1 FROM #__jtforum_subscriptions s WHERE s.user_id=$id AND ((s.target_type='topic' AND s.target_id=t.id) OR (s.target_type='category' AND s.target_id=t.catid)))" : '1=0';
        $mine = "EXISTS (SELECT 1 FROM #__jtforum_posts m WHERE m.topic_id=t.id AND m.user_id=$id AND m.state=1 AND m.id<p.id)";
        $reply = $on('reply') ? "t.user_id=$id" : '1=0';
        $joined = $on('participation') ? $mine : '1=0';
        $quote = $on('quote') ? "((t.user_id=$id OR $mine) AND p.body LIKE '%#jtforum-post-%')" : '1=0';
        $handle = (string)$user->username;
        $pattern = $db->quote('%@'.mb_strtolower($handle).'%');
        $mention = fn($a) => $on('mention') ? "LOWER($a.body) LIKE $pattern" : '1=0';
        $scope = "t.state=1 AND t.catid IN ($ids)";
        $seen = " LEFT JOIN #__jtforum_seen r ON r.user_id=$id AND r.topic_id=t.id";
        $all = (int)$db->setQuery("SELECT seen_at FROM #__jtforum_seen WHERE user_id=$id AND topic_id=0")->loadResult();
        $posts = "SELECT t.id,t.title,t.user_id,p.created,p.body,r.seen_at,CASE WHEN $reply THEN 'reply' WHEN $joined THEN 'participation' WHEN $follow THEN 'follow' ELSE '' END AS kind
            FROM #__jtforum_topics t JOIN #__jtforum_posts p ON p.topic_id=t.id $seen WHERE $scope AND p.state=1 AND p.user_id<>$id AND ($reply OR $joined OR $follow OR $quote OR ".$mention('p').")";
        $topics = "SELECT t.id,t.title,t.user_id,t.created,t.body,r.seen_at,CASE WHEN $follow THEN 'follow' ELSE '' END AS kind
            FROM #__jtforum_topics t $seen WHERE $scope AND t.user_id<>$id AND ($follow OR ".$mention('t').")";
        $events = [];
        $quotes = [];
        foreach ($db->setQuery("SELECT * FROM ($posts UNION ALL $topics) n ORDER BY created DESC",0,30)->loadAssocList() as $row) {
            $time = strtotime($row['created'].' UTC');
            if ($time <= max($all,(int)$row['seen_at'])) continue;
            $row['sent_at'] = $time;
            if ($on('mention') && preg_match('/(?<!\w)@'.preg_quote($handle,'/').'(?![\w.-])/iu',strip_tags($row['body']))) {
                $row['kind']='mention';
            } elseif ($on('quote') && preg_match('/<blockquote[^>]*>\s*<p>\s*<strong>\s*<a [^>]*#jtforum-post-(\d+)"/i',$row['body'],$match)) {
                $row['quoted'] = (int)$match[1];
                $quotes[] = $row['quoted'];
            }
            $events[]=$row;
        }
        $owners = $quotes ? $db->setQuery("SELECT id,topic_id FROM #__jtforum_posts WHERE user_id=$id AND state=1 AND id IN (".implode(',',$quotes).")")->loadAssocList('id','topic_id') : [];
        $signals = "SELECT t.id,t.title,a.kind,a.sent_at FROM #__jtforum_signals a JOIN #__jtforum_topics t ON t.id=a.topic_id $seen
            WHERE $scope AND a.user_id=$id AND a.sent_at>$all AND a.sent_at>COALESCE(r.seen_at,0)
            AND (a.post_id=0 OR EXISTS (SELECT 1 FROM #__jtforum_posts p WHERE p.id=a.post_id AND p.topic_id=t.id AND p.state=1))
            AND (a.kind='like' OR a.post_id=t.accepted_post_id) ORDER BY a.sent_at DESC";
        foreach ($db->setQuery($signals,0,30)->loadAssocList() as $row) {
            if ($on($row['kind']) && ($row['kind']!=='solution' || $cfg->get('member_solutions',1))) $events[]=$row;
        }
        usort($events,fn($a,$b)=>$b['sent_at']<=>$a['sent_at']);
        $result=[];
        foreach (array_slice($events,0,30) as $row) {
            $tid=(int)$row['id'];
            if (isset($row['quoted']) && ($row['quoted'] ? ($owners[$row['quoted']]??0)==$tid : $row['user_id']==$id)) $row['kind']='quote';
            if ($row['kind']) $result[$tid] ??= ['title'=>$row['title'],'kind'=>$row['kind']];
        }
        return $result;
    }
}
