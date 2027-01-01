<?php
/** @license GNU General Public License version 2 or later */
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$member = $this->member;
$params = ComponentHelper::getParams('com_jtforum');
$base = 'index.php?option=com_jtforum&view=forum';
$url = fn(string $query = '') => $this->escape(Route::_($base . $query, false));
$label = fn(string $key) => $this->escape(Text::_('COM_JTFORUM_MEMBER_' . strtoupper($key)));
?>
<div class="jtforum-frontend">
    <div class="d-flex flex-wrap gap-2 mb-3">
    <a class="btn btn-sm btn-outline-secondary mb-3" href="<?php echo $url(); ?>"><?php echo Text::_('COM_JTFORUM_BACK_TO_TOPICS'); ?></a>
    <?php if (!$member['own'] && !empty($this->hub['pm'])) : ?>
    <a class="btn btn-sm btn-primary mb-3" href="<?= $url('&hub=inbox&peer='.(int)$member['id']) ?>"><?= Text::_('COM_JTFORUM_HUB_SEND') ?></a>
    <?php endif; require __DIR__.'/toolbar.php'; ?>
    </div>
    <article class="card p-4 mb-3">
        <header class="d-flex flex-wrap align-items-center gap-3">
            <?php if (!empty($member['avatar'])) : ?>
                <img width="96" height="96" class="rounded-circle" alt="" src="data:image/jpeg;base64,<?php echo $this->escape($member['avatar']); ?>">
            <?php endif; ?>
            <div class="text-break">
                <h1 class="h2"><?php echo $this->escape($member['name']); ?></h1>
                <?php if ($member['role']) : ?><span class="badge bg-primary"><?php if ($params->get('member_icons', 1)) : ?><span aria-hidden="true" class="fa-solid <?php echo $member['role'] === 'ADMIN' ? 'fa-user-shield' : 'fa-shield-halved'; ?>"></span> <?php endif; ?><?php echo $label($member['role']); ?></span><?php endif; ?>
                <?php if (!empty($member['verified'])) : ?><span class="badge bg-success"><?php if ($params->get('member_icons', 1)) : ?><span class="fa-solid fa-circle-check" aria-hidden="true"></span> <?php endif; ?><?php echo $label('verified'); ?></span><?php endif; ?>
                <?php echo $label('joined') . ' ' . HTMLHelper::_('date', $member['registerDate'], Text::_('DATE_FORMAT_LC3')); ?>
            </div>
        </header>
        <p class="mt-3 text-break"><?php echo nl2br($this->escape($member['bio'])); ?></p>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach (['topics','replies','likes'] as $key) : ?>
                <?php if (isset($member[$key])) : ?><span class="badge text-bg-primary"><?php echo Text::_('COM_JTFORUM_' . strtoupper($key)) . ' · ' . $member[$key]; ?></span><?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php if (!empty($member['signature'])) : ?><p class="text-break mt-3 mb-0"><?php echo nl2br($this->escape($member['signature'])); ?></p><?php endif; ?>
    </article>
    <?php if ($member['own']) : ?>
        <div class="d-flex flex-wrap gap-2 mb-3">
            <?php foreach (['followedtopics','followedcategories'] as $filter) : ?>
                <a class="btn btn-outline-primary btn-sm" href="<?php echo $url('&filter='.$filter); ?>"><?php echo Text::_('COM_JTFORUM_'.strtoupper($filter)); ?></a>
            <?php endforeach; ?>
        </div>
        <details id="edit" class="card p-3 mb-4">
            <summary class="fw-bold"><?php echo $label('edit'); ?></summary>
            <form action="<?php echo $url(); ?>" method="post" enctype="multipart/form-data">
                <p class="mt-3"><?php echo $label('public'); ?></p>
                <?php if ($params->get('member_avatars', 1)) : ?>
                    <?php if (function_exists('imagecreatefromstring') && function_exists('imagejpeg')) : ?>
                        <label for="member-avatar"><?php echo $label('avatar'); ?></label>
                        <input class="form-control mb-2" type="file" id="member-avatar" name="avatar" accept="image/jpeg,image/png,image/webp">
                    <?php else : ?><p><?php echo $label('gd'); ?></p><?php endif; ?>
                    <?php if (!empty($member['avatar'])) : ?><label><input type="checkbox" name="remove_avatar" value="1"> <?php echo $label('remove'); ?></label><?php endif; ?>
                <?php endif; ?>
                <label class="d-block mt-2" for="member-bio"><?php echo $label('bio'); ?></label>
                <textarea class="form-control" id="member-bio" name="bio" maxlength="600" rows="4"><?php echo $this->escape($member['bio']); ?></textarea>
                <?php if ($params->get('member_signatures', 1)) : ?>
                    <label class="mt-2" for="member-signature"><?php echo $label('signature'); ?></label>
                    <textarea class="form-control" id="member-signature" name="signature" maxlength="160" rows="3"><?php echo $this->escape($member['signature'] ?? ''); ?></textarea>
                <?php endif; ?>
                <input type="hidden" name="task" value="discussion.profile">
                <?php echo HTMLHelper::_('form.token'); ?>
                <button class="btn btn-primary mt-3" type="submit"><?php echo Text::_('JSAVE'); ?></button>
            </form>
        </details>
    <?php endif; ?>
    <div class="row g-3">
        <?php foreach (['topics', 'replies'] as $key) : ?>
            <section class="col-md-6" id="<?php echo $key; ?>">
                <h2 class="h4"><?php echo $label($key); ?></h2>
                <?php if (!$member[$key]) : ?><p><?php echo $label('empty'); ?></p><?php endif; ?>
                <?php foreach ($member[$key . '_list'] as $item) :
                    $query = '&topicid=' . (int) $item['id'];
                    if (isset($item['post_id'])) {
                        $query .= '&start=' . (intdiv((int) $item['preceding'], $this->pageSize) * $this->pageSize);
                    }
                    ?>
                    <div class="border-bottom py-2 text-break">
                        <a href="<?php echo $url($query) . '#jtforum-post-' . (int) ($item['post_id'] ?? 0); ?>"><?php echo $this->topicLabel($item['title']); ?></a>
                        <small class="d-block"><?php echo HTMLHelper::_('date', $item['created'], Text::_('DATE_FORMAT_LC2')); ?></small>
                    </div>
                <?php endforeach; ?>
                <?php foreach ([-10,10] as $step) :
                    $next=$member[$key.'_start']+$step;
                    if ($next<0 || $next>=$member[$key]) continue; ?>
                    <a class="btn btn-sm btn-outline-primary mt-2" href="<?php echo $url('&member='.(int)$member['id'].'&member_'.$key.'='.$next).'#'.$key; ?>"><?php echo Text::_($step<0?'JPREV':'JNEXT'); ?></a>
                <?php endforeach; ?>
            </section>
        <?php endforeach; ?>
    </div>
</div>
