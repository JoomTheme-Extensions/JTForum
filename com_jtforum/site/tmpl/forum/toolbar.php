<?php
/** @license GNU General Public License version 2 or later */
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
defined('_JEXEC') or die;
if (!$this->hub) return;
$h = fn($k)=>$this->escape(Text::_('COM_JTFORUM_HUB_'.strtoupper($k)));
$person = $this->getCurrentUser();
$profile = '&member='.(int)$person->id;
$menu = [];
$profiles = $params->get('member_pages',1);
if ($profiles) $menu[$profile]=['user',$h('forum_profile')];
$menu['&hub=settings']=['address-card',$h('center')];
$menu['&hub=favorites']=['bookmark',$h('favorites')];
if ($profiles) {
    $menu[$profile.'#edit']=['pen-to-square',$h('edit_my')];
    $menu[$profile.'#topics']=['comments',Text::_('COM_JTFORUM_MINE_TOPICS')];
    $menu[$profile.'#replies']=['reply',$h('posts')];
}
$menu['&filter=following']=['bell',$h('subscriptions')];
?>
<nav class="jt-hub" data-session-token="<?= \Joomla\CMS\Session\Session::getFormToken() ?>" data-forum-home="<?= $url('') ?>" aria-label="<?= $h('menu') ?>" data-refresh="<?= $params->get('hub_refresh',0) ? $url('') : '' ?>" data-owner="<?= (int)$person->id ?>">
    <?php if ($this->hub['pm']) : ?>
    <a class="jt-hub-icon" href="<?= $url('&hub=inbox') ?>" title="<?= $h('messages') ?>">
        <span class="fa-solid fa-envelope" aria-hidden="true"></span><span class="visually-hidden"><?= $h('messages') ?></span>
        <b data-pm><?= $this->hub['unread'] ?: '' ?></b>
    </a>
    <?php endif; if ($this->hub['bell']) : ?>
    <details>
        <summary class="jt-hub-icon" title="<?= $h('alerts') ?>">
            <span class="fa-solid fa-bell" aria-hidden="true"></span><span class="visually-hidden"><?= $h('alerts') ?></span>
            <b data-count><?= count($this->notices) ?: '' ?></b>
        </summary>
        <div class="jt-hub-panel" data-feed>
            <strong><?= $h('alerts') ?></strong>
            <small class="d-block px-2"><?= $h($this->notices?'last':'none') ?></small>
            <?php foreach ($this->notices as $tid=>$item) : ?>
            <a href="<?= $url('&topicid='.(int)$tid) ?>"><small class="d-block"><?= $h($item['kind']) ?></small><?= $this->topicLabel($item['title']) ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= $url('') ?>">
                <input type="hidden" name="task" value="discussion.readall">
                <?= HTMLHelper::_('form.token') ?><button class="btn btn-sm btn-link"><?= Text::_('COM_JTFORUM_READ_ALL') ?></button>
            </form>
        </div>
    </details>
    <?php endif; if ($params->get('hub_menu',1)) : ?>
    <details>
        <summary class="jt-hub-icon" aria-label="<?= $h('menu') ?>">
            <?php if ($params->get('hub_avatar',1) && !empty($this->hub['me']['avatar'])) : ?>
                <img class="rounded-circle" width="30" height="30" src="data:image/jpeg;base64,<?= $this->escape($this->hub['me']['avatar']) ?>" alt="">
            <?php elseif ($params->get('hub_avatar',1)) : ?>
                <span class="jt-initial"><?= $this->escape(mb_substr($person->name,0,1)) ?></span>
            <?php else : ?><span class="fa-solid fa-user" aria-hidden="true"></span><?php endif; ?>
            <?php if ($params->get('hub_username',1)) : ?><span class="text-truncate"><?= $this->escape($person->name) ?></span><?php endif; ?>
            <span class="fa-solid fa-chevron-down small" aria-hidden="true"></span>
        </summary>
        <div class="jt-hub-panel jt-profile-panel">
            <strong><?= $this->escape($person->name) ?></strong>
            <?php foreach ($menu as $path=>[$symbol,$caption]) : ?>
            <a href="<?= $url($path) ?>"><span class="fa-solid fa-<?= $symbol ?> me-2" aria-hidden="true"></span><?= $caption ?></a>
            <?php endforeach; ?>
            <form method="post" action="<?= $this->escape(Route::_('index.php',false)) ?>" class="jt-signout">
                <input type="hidden" name="option" value="com_users">
                <input type="hidden" name="task" value="user.logout">
                <input type="hidden" name="return" value="<?= base64_encode('index.php?option=com_jtforum&view=forum') ?>">
                <?= HTMLHelper::_('form.token') ?>
                <button type="submit"><span aria-hidden="true" class="fa-solid fa-arrow-right-from-bracket me-2"></span><?= $h('logout') ?></button>
            </form>
        </div>
    </details>
    <?php else : ?>
        <a class="jt-hub-icon" href="<?= $url('&hub=settings') ?>" aria-label="<?= $h('settings') ?>"><span class="fa-solid fa-gear"></span></a>
    <?php endif; ?>
</nav>
