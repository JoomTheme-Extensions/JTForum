<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Controller;

use Joomla\CMS\Language\Multilanguage;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use JoomlaTR\Component\JtForum\Administrator\Helper\ReportOptions;
use JoomlaTR\Component\JtForum\Site\Service\DiscussionDraft;

\defined('_JEXEC') or die;

/**
 * Session-protected discussion submissions.
 */
final class DiscussionController extends BaseController
{
    public function topic(): void
    {
        $this->saveDiscussion(false);
    }

    public function reply(): void
    {
        $this->saveDiscussion(true);
    }

    public function profile(): void
    {
        $model = $this->communityModel();
        $input = $this->app->getInput();
        $id = (int) $this->app->getIdentity()->id;
        $return = Route::_('index.php?option=com_jtforum&view=forum&member=' . $id, false);
        try {
            $model->saveMember(trim($input->post->getString('bio', '')), trim($input->post->getString('signature', '')),
                (array) $input->files->get('avatar', [], 'raw'), $input->post->getBool('remove_avatar', false));
            $this->setRedirect($return, Text::_('COM_JTFORUM_MEMBER_SAVED'));
        } catch (\InvalidArgumentException $e) {
            $this->setRedirect($return, $e->getMessage(), 'warning');
        }
    }

    public function solution(): void
    {
        $model = $this->communityModel();
        $input = $this->app->getInput()->post;
        $id = $input->getInt('topicid');
        $post = $input->getInt('postid');
        $model->chooseSolution($id, $post, $input->getBool('remove'));
        $this->setRedirect(Route::_('index.php?option=com_jtforum&view=forum&topicid=' . $id
            . '&start=' . max(0, $input->getInt('start')), false) . '#jtforum-post-' . $post);
    }

    public function react(): void
    {
        $input = $this->app->getInput();

        if ($input->getMethod() !== 'POST') {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 405);
        }

        if (!$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $this->getModel('Forum', 'Site', ['ignore_request' => true]);
        $model->setState('forum.language', Multilanguage::isEnabled() ? $this->app->getLanguage()->getTag() : null);
        $id = $input->post->getInt('topicid', 0);
        $postId = $input->post->getInt('postid', -1);
        $action = $input->post->getCmd('reaction', '');

        if ($postId < 0 || !in_array($action, ['like', 'unlike'], true)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_INVALID_MESSAGE'), 400);
        }

        $model->setReaction($id, $postId, $action === 'like');
        $offset = max(0, min(100000, $input->post->getInt('start', 0)));
        $this->setRedirect(Route::_('index.php?option=com_jtforum&view=forum&topicid=' . $id . '&start=' . $offset, false));
    }

    private function communityModel(): \JoomlaTR\Component\JtForum\Site\Model\ForumModel
    {
        $input = $this->app->getInput();
        if ($input->getMethod() !== 'POST') {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 405);
        }
        if (!$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }
        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $this->getModel('Forum', 'Site', ['ignore_request' => true]);
        $model->setState('forum.language', Multilanguage::isEnabled() ? $this->app->getLanguage()->getTag() : null);

        return $model;
    }

    public function favorite(): void
    {
        $model = $this->communityModel();
        $input = $this->app->getInput()->post;
        $topic = $input->getInt('topicid');
        $post = $input->getInt('postid');
        $model->saveFavorite($topic,$post,$input->getBool('save'));
        $target = 'index.php?option=com_jtforum&view=forum&topicid='.$topic.'&start='.max(0,$input->getInt('start'));
        $this->setRedirect(Route::_($target,false).'#jtforum-post-'.$post);
    }

    public function hub(): void
    {
        $model = $this->communityModel();
        $post = $this->app->getInput()->post;
        $op = $post->getCmd('op');
        $peer = $post->getInt('peer');
        $target = Route::_('index.php?option=com_jtforum&view=forum&hub=' . ($op === 'settings' ? 'settings' : 'inbox&peer='.$peer),false);
        try {
            $model->hubAction($op,$peer,$post);
            $this->setRedirect($target,Text::_($op === 'send' ? 'COM_JTFORUM_HUB_SENT' : 'COM_JTFORUM_HUB_SAVED'));
        } catch (\InvalidArgumentException $error) {
            $this->setRedirect($target,$error->getMessage(),'warning');
        }
    }

    public function readall(): void
    {
        $this->communityModel()->markSeen(0);
        $this->setRedirect(Route::_('index.php?option=com_jtforum&view=forum', false));
    }

    public function manage(): void
    {
        $site = $this->communityModel();
        $post = $this->app->getInput()->post;
        $id = $post->getInt('topicid');
        $op = $post->getCmd('op');
        $topic = $site->getTopic($id, $site->getCategories());
        if (!$site->canPost((int)$topic['catid'],'forum.moderate') || !in_array($op,['pin','unpin','lock','unlock','move'],true)) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        }
        $model = $this->getModel('Moderation','Administrator',['ignore_request'=>true]);
        $model->moderate($id, $op==='move' ? $post->getInt('destination') : 0, $op);
        $this->setRedirect(Route::_('index.php?option=com_jtforum&view=forum'.($op==='move'?'':'&topicid='.$id), false));
    }

    public function impression(): void
    {
        $model = $this->communityModel();
        $id = $this->app->getInput()->post->getInt('topicid');
        /** @var \Joomla\CMS\Application\SiteApplication $app */
        $app = $this->app;
        $session = $app->getSession();
        if (!$app->getIdentity()->guest) $model->markSeen($id);
        $recent = $session->get('com_jtforum.recent', []);
        if (!$app->getInput()->post->getBool('read_only', false) && !in_array($id, $recent, true)) {
            $model->recordView($id);
            $recent[] = $id;
            $session->set('com_jtforum.recent', array_slice($recent, -100));
        }
        $app->setHeader('Cache-Control', 'private, no-store', true);
        $app->sendHeaders();
        echo 'OK';
        $this->app->close();
    }

    public function edit(): void
    {
        $model = $this->communityModel();
        $post = $this->app->getInput()->post;
        $id = $post->getInt('topicid');
        $message = $post->getInt('postid', -1);
        $data = $post->get('jform', [], 'raw');
        if ($message < 0 || !is_array($data)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_INVALID_MESSAGE'), 400);
        }
        $return = 'index.php?option=com_jtforum&view=forum&topicid=' . $id . '&start=' . max(0, $post->getInt('start'));
        try {
            $model->editMessage($id, $message, $data);
            $this->setRedirect(Route::_($return, false) . '#jtforum-post-' . $message, Text::_('COM_JTFORUM_MESSAGE_SAVED'));
        } catch (\InvalidArgumentException $error) {
            /** @var \Joomla\CMS\Application\SiteApplication $app */
            $app = $this->app;
            $key = DiscussionDraft::save($app->getSession(), (int) $app->getIdentity()->id, $id, 0, $message, $data);
            $return .= '&editpost=' . $message . '&draft=' . $key;
            $this->setRedirect(Route::_($return, false) . '#jtforum-editor', $error->getMessage(), 'warning');
        }
    }

    public function subscribe(): void
    {
        $model = $this->communityModel();
        $post = $this->app->getInput()->post;
        $type = $post->getCmd('target_type', '');
        $id = $post->getInt('target_id', 0);
        $action = $post->getCmd('subscription', '');
        if (!in_array($action, ['follow', 'unfollow'], true)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_INVALID_MESSAGE'), 400);
        }
        $model->setSubscription($type, $id, $action === 'follow');
        $this->setRedirect(Route::_('index.php?option=com_jtforum&view=forum&' . ($type === 'topic' ? 'topicid=' : 'catid=') . $id, false), Text::_($action === 'follow' ? 'COM_JTFORUM_FOLLOW_SAVED' : 'COM_JTFORUM_UNFOLLOW_SAVED'));
    }

    public function mailPreference(): void
    {
        $model = $this->communityModel();
        $post = $this->app->getInput()->post;
        $type = $post->getCmd('target_type', '');
        $id = $post->getInt('target_id', 0);
        $action = $post->getCmd('mail_action', '');
        if (!in_array($action, ['enable', 'disable'], true)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_INVALID_MESSAGE'), 400);
        }
        $model->setMailPreference($type, $id, $action === 'enable');
        $this->setRedirect(Route::_('index.php?option=com_jtforum&view=forum&' . ($type === 'topic' ? 'topicid=' : 'catid=') . $id, false), Text::_($action === 'enable' ? 'COM_JTFORUM_MAIL_ENABLED_SAVED' : 'COM_JTFORUM_MAIL_DISABLED_SAVED'));
    }

    public function report(): void
    {
        $model = $this->communityModel();
        $post = $this->app->getInput()->post;
        $id = $post->getInt('topicid', 0);
        $postId = $post->getInt('postid', -1);
        $reason = $post->get('reason', '', 'raw');
        $model->reportMessage($id, $postId, is_string($reason) ? $reason : '');
        $return = 'index.php?option=com_jtforum&view=forum&topicid=' . $id . '&start=' . max(0, $post->getInt('start'));
        $this->setRedirect(
            Route::_($return, false) . '#jtforum-post-' . $postId,
            htmlspecialchars(ReportOptions::text('received'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')
        );
    }

    private function saveDiscussion(bool $reply): void
    {
        if ($this->app->getInput()->getMethod() !== 'POST') {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 405);
        }

        if (!$this->checkToken('post', false)) {
            throw new \RuntimeException(Text::_('JINVALID_TOKEN'), 403);
        }

        $user = $this->app->getIdentity();

        if (!$user || $user->guest || $user->block) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $this->getModel('Forum', 'Site', ['ignore_request' => true]);
        $model->setState('forum.language', Multilanguage::isEnabled() ? $this->app->getLanguage()->getTag() : null);
        $post = $this->app->getInput()->post;
        $id = $post->getInt($reply ? 'topicid' : 'catid', 0);
        $base = 'index.php?option=com_jtforum&view=forum';
        $return = $base . ($reply ? '&topicid=' : '&catid=') . $id;
        $data = $post->get('jform', [], 'raw');

        if (!is_array($data)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_INVALID_MESSAGE'), 400);
        }

        $uploads = $this->app->getInput()->files->get('attachments', [], 'raw');
        if (!is_array($uploads)) {
            throw new \RuntimeException(Text::_('COM_JTFORUM_ATTACHMENT_INVALID'), 400);
        }

        $anchor = '';
        try {
            if ($reply) {
                $saved = $model->createReply($id, $data, $uploads);
                $return .= '&start=' . $saved['offset'];
                $anchor = '#jtforum-post-' . $saved['id'];
            } else {
                $return = $base . '&topicid=' . $model->createTopic($id, $data, $uploads);
            }
        } catch (\InvalidArgumentException $error) {
            /** @var \Joomla\CMS\Application\SiteApplication $app */
            $app = $this->app;
            $key = DiscussionDraft::save(
                $app->getSession(), (int) $user->id, $reply ? $id : 0, $reply ? 0 : $id, -1, $data
            );
            $return .= '&start=' . max(0, $post->getInt('start')) . '&draft=' . $key;
            $this->setRedirect(Route::_($return, false) . '#jtforum-editor', $error->getMessage(), 'warning');

            return;
        }

        if ($model->getState('forum.pending')) {
            $this->setRedirect(Route::_($base . ($reply ? '&topicid=' : '&catid=') . $id, false), Text::_('COM_JTFORUM_PENDING_NOTICE'));
            return;
        }
        $this->setRedirect(Route::_($return, false) . $anchor, Text::_($reply ? 'COM_JTFORUM_REPLY_CREATED' : 'COM_JTFORUM_TOPIC_CREATED'));
    }
}
