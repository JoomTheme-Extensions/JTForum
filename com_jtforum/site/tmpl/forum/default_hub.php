<?php
/** @license GNU General Public License version 2 or later */
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
defined('_JEXEC') or die;
$params = ComponentHelper::getParams('com_jtforum');
$url = fn($query='')=>$this->escape(Route::_('index.php?option=com_jtforum&view=forum'.$query,false));
$mail = $this->mail;
$peer = (int)($mail['peer']??0);
$inbox = '&hub=inbox';
$hidden = HTMLHelper::_('form.token').'<input type="hidden" name="task" value="discussion.hub"><input type="hidden" name="peer" value="'.$peer.'">';
?>
<div class="jtforum-frontend jt-mail">
    <div class="d-flex flex-wrap align-items-center mb-4 gap-2">
        <a href="<?= $url() ?>"><?= Text::_('COM_JTFORUM_BACK_TO_TOPICS') ?></a>
        <?php require __DIR__.'/toolbar.php'; ?>
    </div>
    <?php if ($this->favorites) : ?>
        <h1 class="h3"><?= $h('favorites') ?></h1>
        <?php if (!$this->favorites['rows']) : ?><p><?= $h('no_favorites') ?></p><?php endif; ?>
        <?php foreach ($this->favorites['rows'] as $fav) :
            $before = (int)$fav['preceding_count'];
            $offset = intdiv($before,$this->pageSize)*$this->pageSize;
            $number = $fav['post_id'] ? $before+2 : 1; ?>
            <a class="d-block py-3 border-bottom text-break" href="<?= $url('&topicid='.(int)$fav['topic_id'].'&start='.$offset) ?>#jtforum-post-<?= (int)$fav['post_id'] ?>">
                <span class="fa-solid fa-bookmark me-2" aria-hidden="true"></span><?= $this->topicLabel($fav['title']).' #'.$number ?>
            </a>
        <?php endforeach; ?>
        <?php foreach (['newer'=>-30,'older'=>30] as $direction=>$step) :
            if ($step>0 ? !$this->favorites['more'] : !$this->favorites['start']) continue; ?>
            <a class="btn btn-link" href="<?= $url('&hub=favorites&pageStart='.max(0,$this->favorites['start']+$step)) ?>"><?= $h($direction) ?></a>
        <?php endforeach; ?>
    <?php elseif (!$mail) : ?>
        <h1 class="h3"><?= $h('center') ?></h1>
        <div class="d-flex flex-wrap gap-2 mb-4">
            <?php if ($this->hub['pm']) : ?><a class="btn btn-outline-primary" href="<?= $url($inbox) ?>"><?= $h('inbox') ?></a><?php endif; ?>
            <a class="btn btn-outline-primary" href="<?= $url('&hub=favorites') ?>"><?= $h('favorites') ?></a>
            <?php foreach (['followedtopics','followedcategories'] as $filter) : ?>
                <a class="btn btn-outline-primary" href="<?= $url('&filter='.$filter) ?>"><?= Text::_('COM_JTFORUM_'.strtoupper($filter)) ?></a>
            <?php endforeach; ?>
        </div>
        <h2 class="h5"><?= $h('settings') ?></h2>
        <form method="post" action="<?= $url() ?>" class="card p-4 align-items-start gap-3">
            <?= $hidden ?>
            <?php foreach (['visible'=>['visible',$params->get('hub_online',1)],'accept_pm'=>['accept',$this->hub['pm']],'bell'=>['notify',$params->get('hub_bell',1)]] as $key=>[$caption,$enabled]) :
                if (!$enabled) continue; ?>
                <label><input class="form-check-input me-2" type="checkbox" name="<?= $key ?>" value="1" <?= $this->hub['prefs'][$key]?'checked':'' ?>><?= $h($caption) ?>
                    <?php if ($key === 'visible') : ?><small class="d-block mt-1"><?= $h('policy') ?></small><?php endif; ?>
                </label>
            <?php endforeach; ?>
            <button class="btn btn-primary" name="op" value="settings"><?= Text::_('JSAVE') ?></button>
        </form>
    <?php else : ?>
        <h1 class="h3 text-break"><a href="<?= $url($inbox) ?>"><?= $h('inbox') ?></a><?= $peer?' / '.$this->escape($mail['name']):'' ?></h1>
        <?php if (!$peer) : ?>
            <?php if (!$mail['rows']) : ?><p><?= $h('empty') ?></p><?php endif; ?>
            <?php foreach ($mail['rows'] as $row) : ?>
                <a class="d-block border-bottom py-3 text-break" href="<?= $url($inbox.'&peer='.(int)$row['peer']) ?>"><?= $this->escape($row['name']) ?>
                    <?php if ($row['unread']) : ?><span class="badge bg-primary"><?= $h('new').' · '.(int)$row['unread'] ?></span><?php endif; ?>
                </a>
            <?php endforeach; ?>
        <?php else :
            $block = $mail['blocked']?'unblock':'block'; ?>
            <p class="small"><?= $h('private') ?></p>
            <form method="post" action="<?= $url() ?>" class="d-flex flex-wrap gap-2 mb-3">
                <?= $hidden ?>
                <button class="btn btn-sm btn-outline-secondary" name="op" value="<?= $block ?>"><?= $h($block) ?></button>
                <?php if ($mail['rows']) : ?>
                    <input type="hidden" name="last" value="<?= (int)$mail['rows'][0]['id'] ?>">
                    <button class="btn btn-sm btn-outline-primary" name="op" value="read"><?= $h('read') ?></button>
                <?php endif; ?>
            </form>
            <?php foreach (array_reverse($mail['rows']) as $row) :
                $own = $row['user_id']==$this->getCurrentUser()->id; ?>
                <article class="border rounded p-3 mb-2 text-break <?= $own?'ms-auto bg-body-tertiary':'' ?>">
                    <small class="d-block mb-1"><?= $this->escape($own?$this->getCurrentUser()->name:$mail['name']) ?> · <?= HTMLHelper::_('date',gmdate('Y-m-d H:i:s',$row['sent_at']),Text::_('DATE_FORMAT_LC2')) ?> <?= !$own && !$row['opened']?$h('new'):'' ?></small>
                    <?= nl2br($this->escape($row['body'])) ?>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
        <div class="d-flex gap-3 my-3">
            <?php foreach (['newer'=>-30,'older'=>30] as $direction=>$step) :
                if ($step>0 ? !$mail['more'] : !$mail['start']) continue; ?>
                <a href="<?= $url($inbox.'&peer='.$peer.'&pageStart='.max(0,$mail['start']+$step)) ?>"><?= $h($direction) ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($peer && !$mail['allowed']) : ?><p><?= $h('blocked') ?></p>
        <?php elseif ($peer && !$mail['start']) : ?>
            <form method="post" action="<?= $url() ?>">
                <?= $hidden ?>
                <label for="jt-message"><?= $h('body') ?></label>
                <textarea class="form-control my-2" id="jt-message" name="message" rows="3" maxlength="2000" required></textarea>
                <button class="btn btn-primary" name="op" value="send"><?= $h('send') ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>
