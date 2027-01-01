<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\View\Forum;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Router\SiteRouter;
use Joomla\CMS\Factory;
use JoomlaTR\Component\JtForum\Site\Service\Router;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Component\ComponentHelper;
use JoomlaTR\Component\JtForum\Administrator\Helper\TopicPrefix;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;

\defined('_JEXEC') or die;

/**
 * Render accessible category navigation and the discussion landing area.
 */
final class HtmlView extends BaseHtmlView
{
    protected string $guestLogin = '';
    protected string $guestRegister = '';
    protected array $categories = [];
    protected ?array $selectedCategory = null;
    protected array $stats = [];
    protected array $postingCategories = [];
    protected bool $compose = false;
    protected array $children = [];
    protected ?array $topic = null;
    protected array $records = [];
    protected array $member = [];
    protected array $roles = [];
    protected array $favorites = [];
    protected array $hub = [], $notices = [], $mail = [], $online = [];
    protected array $community = [];
    protected array $cards = [];
    protected array $authors = [];
    protected string $filter = 'latest';
    protected array $reactions = [];
    protected bool $canReact = false;

	/**
	 * Technical details recovered after a validation redirect.
	 *
	 * @var    array
	 * @since  1.1.0
	 */
	protected array $supportDraft = [];

    protected array $selectedTags = [];
    protected array $availableTags = [];
    protected array $topicTags = [];
    protected int $tagId = 0;
    protected bool $canTag = false;
    protected bool $canSubscribe = false;
    protected bool $subscribed = false;
    protected bool $mailEnabled = false;
    protected bool $mailPreference = false;
    protected bool $canReport = false;
    protected array $attachments = [];
    protected bool $canUpload = false;

	/**
	 * Extensions and MIME types permitted for new uploads.
	 *
	 * @var    array
	 * @since  1.3.0
	 */
	protected array $attachmentTypes = [];

    protected int $attachmentCount = 0;
    protected int $attachmentKib = 0;
    protected int $offset = 0;
    protected int $pageSize = 30;
    protected bool $hasMore = false;
    protected ?\Joomla\CMS\Form\Form $discussionForm = null;

    protected int $editing = -1;
    protected array $editable = [];

	/**
	 * Content fingerprint of the message being edited.
	 *
	 * @var    string
	 */
	protected string $editRevision = '';

    protected string $prefix = '';

    protected function topicLabel(string $title, bool $badgeOnly = false): string
    {
        [$type, $plain] = TopicPrefix::split($title);
        $badge = '';
        if ($type && TopicPrefix::enabled()) {
            $badge = '<span class="jt-prefix jt-prefix-'.strtolower($type).'">'
                .$this->escape(Text::_('COM_JTFORUM_TYPE_'.strtoupper($type))).'</span>';
        }
        return $badgeOnly ? $badge : ($badge ? $badge.' ' : '').$this->escape($plain);
    }

    public function display($tpl = null): void
    {
        /** @var \JoomlaTR\Component\JtForum\Site\Model\ForumModel $model */
        $model = $this->getModel();
        $this->categories = $model->getCategories();
        $params = ComponentHelper::getParams('com_jtforum');
        $app = Factory::getApplication();
        $input = $app->getInput();
        $mode = $input->getCmd('hub');
        if (!$this->getCurrentUser()->guest) {
            $app->setHeader('Cache-Control', 'private, no-store', true);
            $this->hub = $model->hub();
            if ($this->hub['bell']) $this->notices = $model->notices($this->categories);
        }
        if (in_array($mode, ['settings','inbox','favorites'], true)) {
            $app->setHeader('Cache-Control', 'private, no-store', true);
            if (!$this->hub) {
                // Joomla's login module can return to the current private page after logout.
                if ($this->getCurrentUser()->guest && $input->getMethod() === 'GET') {
                    $app->redirect(Route::_('index.php?option=com_jtforum&view=forum', false));
                    return;
                }

                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            $doc = $this->getDocument();
            $doc->setMetaData('robots','noindex,nofollow');
            $doc->setTitle(Text::_('COM_JTFORUM_HUB_'.strtoupper($mode)));
            $doc->getWebAssetManager()->useStyle('com_jtforum.frontend')->useScript('com_jtforum.navigation');
            if ($mode === 'favorites') {
                $this->pageSize = $model->pageLength(true);
                $this->favorites = $model->favoritePosts($this->categories,max(0,$input->getInt('pageStart')));
            }
            if ($mode === 'inbox') {
                $this->mail = $model->mailbox(max(0,$input->getInt('peer')),max(0,$input->getInt('pageStart')),$this->categories);
            }
            parent::display('hub');
            return;
        }
        $memberId = (int) $model->getState('forum.member', 0);
        if ($memberId) {
            $this->member = $model->member($memberId, $this->categories);
            $this->pageSize = $model->pageLength(true);
            $this->getDocument()->getWebAssetManager()->useStyle('com_jtforum.frontend')->useScript('com_jtforum.navigation');
            $this->getDocument()->setTitle($this->member['name']);
            parent::display('member');
            return;
        }
        $this->pageSize = $model->pageLength(false);
        $this->filter = $model->getState('forum.filter', 'latest');
        $topicId = (int) $model->getState('forum.topic', 0);
        $this->offset = (int) $model->getState('forum.offset', 0);

        if ($topicId !== 0) {
            $this->topic = $model->getDiscussion($topicId, $this->categories);
            if (!$params->get('member_solutions', 1)) {
                $this->topic['accepted_post_id'] = 0;
                $this->topic['solution_index'] = null;
            }
            $this->selectedCategory = $this->categories[(int) $this->topic['catid']];
            $this->pageSize = $model->pageLength(true);
            $this->offset = min(
                intdiv($this->offset, $this->pageSize),
                intdiv(max(0, $this->topic['total'] - 2), $this->pageSize)
            ) * $this->pageSize;
            $this->records = $model->getReplies($topicId, $this->categories, $this->offset);
            $this->trimPage();
            $this->authors = $model->getAuthors(array_merge([$this->topic], $this->records));
            if ($this->hub) $this->favorites = $model->favoriteIds($topicId);
            $this->reactions = $model->getReactions($topicId, array_column($this->records, 'id'));
            $this->canReact = $model->canPost((int) $this->topic['catid'], 'forum.react');

            if (!(int) $this->topic['locked'] && $model->canPost((int) $this->topic['catid'], 'forum.reply.create')) {
                $this->discussionForm = $model->getForm('reply');
            }
        } else {
            $this->selectedCategory = $model->getSelectedCategory($this->categories);
            $this->records = $this->filter === 'categories' ? [] : $model->getTopics($this->categories, $this->selectedCategory, $this->offset);
            $this->trimPage();
            $this->authors = $model->getAuthors($this->records);

            if ($this->selectedCategory !== null && $model->canPost($this->selectedCategory['id'], 'forum.topic.create')) {
                $this->discussionForm = $model->getForm('topic');
                $this->compose = (bool) $model->getState('forum.compose');
            }
        }

        if ($this->selectedCategory !== null) {
            $this->canSubscribe = $model->canPost($this->selectedCategory['id'], 'forum.subscribe');
            $this->subscribed = $model->isSubscribed($this->topic === null ? 'category' : 'topic', $this->topic === null ? $this->selectedCategory['id'] : (int) $this->topic['id']);
            $this->mailEnabled = (bool) ComponentHelper::getParams('com_jtforum')->get('mail_notifications', 0);
            $this->mailPreference = $this->subscribed && $model->getMailPreference($this->topic === null ? 'category' : 'topic', $this->topic === null ? $this->selectedCategory['id'] : (int) $this->topic['id']);
            $this->canReport = $this->topic !== null && $model->canPost($this->selectedCategory['id'], 'forum.report');
        }

        $this->availableTags = $model->getAvailableTags();
        $this->tagId = (int) $model->getState('forum.tag', 0);
        $this->topicTags = $model->getTopicTags($this->topic === null ? array_column($this->records, 'id') : [(int) $this->topic['id']], $this->availableTags);
        $this->canTag = $this->topic === null && $this->selectedCategory !== null
            && $model->canPost($this->selectedCategory['id'], 'forum.tag');

        if ($this->topic !== null) {
            $this->editing = (int) $model->getState('forum.edit', -1);
            foreach (array_merge([$this->topic], $this->records) as $index => $message) {
                $post = $index ? (int) $message['id'] : 0;
                if ($model->canEdit($this->topic, $message)) {
                    $this->editable[$post] = true;
                    if ($this->editing === $post) {
                        $this->discussionForm = $model->getForm($post ? 'reply' : 'topic');
						$this->editRevision = $model->editRevision($message);
                        [$this->prefix, $plainTitle] = TopicPrefix::split($this->topic['title']);
                        $this->discussionForm->bind([
                            'title' => $plainTitle,
                            'alias' => $this->topic['alias'],
                            'body' => \JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml::render(
                                $message['body'],
                                (int) $message['body_format']
                            ),
                        ]);
                    }
                }
            }
            if ($this->editing >= 0 && !isset($this->editable[$this->editing])) {
                throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
            }
            $this->attachments = $model->getAttachments((int) $this->topic['id'], array_column($this->records, 'id'));
        }
        if ($this->discussionForm !== null && ($draft = $model->getState('forum.draft'))) {
            $this->prefix = $draft['prefix'] ?? $this->prefix;
            $this->discussionForm->bind($draft);
            $this->selectedTags = $draft['tags'];
			$this->supportDraft = $draft['support'] ?? [];
            $this->compose = true;
        }
        $this->canUpload = $this->editing < 0 && $this->discussionForm !== null && $this->selectedCategory !== null
            && AttachmentPolicy::enabled() && $model->canPost($this->selectedCategory['id'], 'forum.attachment.upload');

		if ($this->canUpload)
		{
			$this->attachmentTypes = AttachmentPolicy::allowedTypes();
			$this->canUpload = (bool) $this->attachmentTypes;
		}

        $this->attachmentCount = AttachmentPolicy::maxCount();
        $this->attachmentKib = intdiv(AttachmentPolicy::maxBytes(), 1024);
        $directory = $this->topic === null && $this->filter === 'categories';
        $parent = $directory ? 1 : ($this->selectedCategory['id'] ?? 1);
        $this->children = array_filter(
            $this->categories,
            static fn (array $category): bool => $category['parent_id'] === $parent
        );

        if ($this->topic === null) {
            if (!$directory && ($this->filter !== 'home' || $this->tagId || $this->offset)) {
                $this->children = [];
            }
            if (!$this->selectedCategory && !$this->tagId && !$this->offset && $this->filter === 'home') {
                $featured = (array) ComponentHelper::getParams('com_jtforum')->get('featured', []);
                if ($featured) {
                    $this->children = array_intersect_key($this->children, array_flip(array_map('intval', $featured)));
                }
            }
            if (!$this->selectedCategory && $this->filter === 'home'
                && !ComponentHelper::getParams('com_jtforum')->get('show_categories', 1)) {
                $this->children = [];
            }
            $this->stats = $model->getCategoryStats($this->children ? $this->categories : [], $directory);
        }

        if (!$this->getCurrentUser()->guest) {
            $this->postingCategories = array_filter(
                $this->categories,
                static fn (array $item): bool => $model->canPost($item['id'], 'forum.topic.create')
            );
        }

        if ($this->getCurrentUser()->guest) {
            $this->prepareInvitation();
        }

        if (!$this->topic && !$this->selectedCategory && $this->filter==='home' && $params->get('hub_online',1)) {
            $this->online = $model->activeMembers();
        }
        $this->community = $model->community($this->categories, $this->topic, $this->records);
        $this->cards = $model->memberCards(array_keys($this->authors));
        $roleRows = $this->records;
        if ($this->topic) {
            $roleRows = [$this->topic];
            foreach ($this->records as $reply) {
                $roleRows[] = ['user_id' => $reply['user_id'], 'catid' => $this->topic['catid']];
            }
        }
        $this->roles = $model->discussionRoles($this->cards, $roleRows);
        $document = $this->getDocument();
		if ($document instanceof \Joomla\CMS\Document\HtmlDocument)
		{
			$router = Factory::getContainer()->get(SiteRouter::class)->getComponentRouter('com_jtforum');

			if (Factory::getApplication()->get('sef') && $router instanceof Router)
			{
				$router->prime($topicId ? [$topicId] : array_merge(array_column($this->records, 'id'), array_column($this->stats, 'id')));
			}

			if ($params->get('canonical_enabled', 1) && !empty($this->selectedCategory['public']) && !$this->compose && $this->editing < 0)
			{
				$url = 'index.php?option=com_jtforum&view=forum';
				$url .= $topicId ? '&topicid=' . $topicId : '&catid=' . $this->selectedCategory['id'];

				if (!$topicId && $this->filter !== 'home')
				{
					$url .= '&filter=' . $this->filter;
				}

				if (!$topicId && $this->tagId)
				{
					$url .= '&tagid=' . $this->tagId;
				}

				if ($this->offset)
				{
					$url .= '&start=' . $this->offset;
				}

				$document->addHeadLink(Route::_($url, true, 0, true), 'canonical');
			}
		}

        if ($this->topic && !$this->offset && !$this->compose && $this->editing < 0) {
            $metadataTopic = $this->topic;
            $metadataTopic['title'] = TopicPrefix::split($this->topic['title'])[1];
            TopicMetadata::apply($document, $params, $metadataTopic, $this->selectedCategory, $this->authors, $this->records, $this->categories);
        }
        $document->getWebAssetManager()->useStyle('com_jtforum.frontend')->useScript('com_jtforum.navigation');
        if ($this->discussionForm !== null) {
            // Keep root-relative links intact and omit TinyMCE's inaccessible resize separator.
            $document->addScriptOptions('plg_editor_tinymce', ['tinyMCE' => ['body' => ['resize' => false, 'convert_urls' => false]]]);
        }

		if ($this->discussionForm !== null && $this->topic !== null && $this->editing < 0)
		{
			$document->getWebAssetManager()->useScript('com_jtforum.quotes');
		}

        if ($this->discussionForm !== null && $this->canTag && $this->availableTags) {
            Text::script('JGLOBAL_SELECT_NO_RESULTS_MATCH');
            Text::script('JGLOBAL_SELECT_PRESS_TO_SELECT');
            $document->getWebAssetManager()
                ->usePreset('choicesjs')
                ->useScript('webcomponent.field-fancy-select');
        }
        if ($this->attachments) {
            $document->getWebAssetManager()->useStyle('com_jtforum.gallery')->useScript('com_jtforum.gallery');
        }
        if ($this->canUpload) {
            $document->getWebAssetManager()->useScript('com_jtforum.attachments');
        }
        $title = $this->topic ? TopicPrefix::split($this->topic['title'])[1] : ($this->selectedCategory['title'] ?? Text::_('COM_JTFORUM'));
        if ($this->offset > 0) {
            $title .= ' – ' . Text::sprintf('COM_JTFORUM_PAGE_NUMBER', 1 + intdiv($this->offset, $this->pageSize));
        }
        $document->setTitle($title);
        if ($this->editing >= 0 || $this->compose) {
            $document->setMetadata('robots', 'noindex, nofollow');
        }

        parent::display($tpl);
    }

    /** Predict participation for the default member group. Writes still use the actual identity. */
    private function prepareInvitation(): void
    {
        $reply = $this->topic !== null;
        $params = ComponentHelper::getParams('com_jtforum');
        if (!$params->get($reply ? 'guest_discussion' : 'guest_login', 1) || !empty($this->topic['locked'])) {
            return;
        }

        $users = ComponentHelper::getParams('com_users');
        $group = (int) $users->get('new_usertype', 2);
        $action = $reply ? 'forum.reply.create' : 'forum.topic.create';
        $categories = $this->selectedCategory ? [$this->selectedCategory] : $this->categories;

        foreach ($categories as $category) {
            if (!Access::checkGroup($group, $action, 'com_jtforum.category.' . $category['id'])) {
                continue;
            }

            $return = Uri::getInstance()->toString(['scheme', 'host', 'port', 'path', 'query']);
            // Joomla com_users expects a Base64 return URL after login.
            $this->guestLogin = Route::_('index.php?option=com_users&view=login&return=' . rawurlencode(base64_encode($return)), false);
            if ($reply && $params->get('guest_register', 1) && $users->get('allowUserRegistration', 0)) {
                $this->guestRegister = Route::_('index.php?option=com_users&view=registration', false);
            }

            break;
        }
    }

    /** Exclude the pagination lookahead row before loading related records. */
    private function trimPage(): void
    {
        $this->hasMore = count($this->records) > $this->pageSize;
        $this->records = array_slice($this->records, 0, $this->pageSize);
    }
}
