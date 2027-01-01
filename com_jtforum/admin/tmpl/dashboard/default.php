<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$base = 'index.php?option=com_jtforum&view=moderation';
$cards = [
    ['total', 'MOD_ALL', 'reports', ''],
    ['reported', 'REPORTED', 'reports', '1'],
    ['hidden_count', 'HIDDEN', 'state', '0'],
    ['locked_count', 'LOCKED', 'flag', 'locked'],
    ['pinned_count', 'PINNED', 'flag', 'pinned'],
];
$counts = $this->overview['counts'];
?>
<div class="jtforum">
<?php if ($this->members) :
$person = $this->members['user'] ?? null; ?>
<details class="card p-3 mb-3" <?php echo $person?'open':''; ?>>
<summary><?php echo Text::_('COM_JTFORUM_USERS_PANEL').' · '.(int)$this->members['profiles'].' / '.Text::_('COM_JTFORUM_MUTED_COUNT').' · '.$this->members['muted']; ?></summary>
<form method="get" action="index.php" class="my-2">
<input type="hidden" name="option" value="com_jtforum"><input type="hidden" name="view" value="dashboard">
<label><?php echo Text::_('COM_JTFORUM_USER_NUMBER'); ?><input type="number" name="member_id" min="1" required class="form-control"></label>
<button class="btn btn-secondary"><?php echo Text::_('JSEARCH_FILTER_SUBMIT'); ?></button></form>
<?php if ($person) : ?>
<form method="post" action="index.php?option=com_jtforum">
<input type="hidden" name="task" value="member.save"><input type="hidden" name="member_id" value="<?php echo (int)$person['id']; ?>">
<?php echo HTMLHelper::_('form.token'); ?>
<h3><?php echo $this->escape($person['name']); ?></h3>
<?php if ((int)$person['muted_until']>time()) echo gmdate('Y-m-d H:i',(int)$person['muted_until']).' UTC'; ?>
<label class="d-block"><?php echo Text::_('COM_JTFORUM_HOURS'); ?><input class="form-control" name="hours" type="number" min="-1" max="8760" value="-1"></label>
<label class="d-block"><?php echo Text::_('COM_JTFORUM_EDIT_BIO'); ?><textarea class="form-control" maxlength="600" name="member_bio"><?php echo $this->escape($person['bio']??''); ?></textarea></label>
<label class="d-block"><?php echo Text::_('COM_JTFORUM_EDIT_SIG'); ?><input class="form-control" maxlength="160" name="member_signature" value="<?php echo $this->escape($person['signature']??''); ?>"></label>
<button class="btn btn-primary" name="clearfield" value="profile"><?php echo Text::_('JSAVE'); ?></button>
<button class="btn btn-outline-danger" name="clearfield" value="avatar"><?php echo Text::_('COM_JTFORUM_REMOVE_IMAGE'); ?></button>
</form><?php endif; ?></details><?php endif; ?>
    <?php if ($this->firstRun) : ?>
        <section class="card mb-3 p-4">
            <h2 class="h4"><span class="icon-folder me-2" aria-hidden="true"></span><?php echo Text::_('COM_JTFORUM_START'); ?></h2>
            <p><?php echo Text::_('COM_JTFORUM_STEPS'); ?></p>
            <?php if ($this->getCurrentUser()->authorise('core.create', 'com_jtforum')) : ?>
                <div><a class="btn btn-primary" href="<?php echo $this->escape(Route::_('index.php?option=com_categories&task=category.add&extension=com_jtforum', false)); ?>"><?php echo Text::_('COM_JTFORUM_ADD_FIRST'); ?></a></div>
            <?php endif; ?>
        </section>
    <?php endif; ?>
    <?php if ($this->shortcuts || ($this->reports && $counts)) : ?>
    <div class="d-flex flex-wrap gap-2 mb-3">
        <?php if ($this->reports && $counts) : ?>
            <a class="btn btn-outline-primary" href="<?php echo $this->escape(Route::_('index.php?option=com_jtforum&view=reports&filter[state]=0', false)); ?>"><?php echo Text::_('COM_JTFORUM_REVIEW_REPORTS'); ?></a>
        <?php endif; ?>
        <?php if ($this->shortcuts) : ?>
        <a class="btn btn-primary" href="<?php echo $this->escape(Route::_('index.php?option=com_jtforum&view=topics', false)); ?>">
            <?php echo Text::_('COM_JTFORUM_MANAGE_TOPICS'); ?>
        </a>
        <a class="btn btn-outline-primary" href="<?php echo Route::_('index.php?option=com_jtforum&view=replies'); ?>"><?php echo Text::_('COM_JTFORUM_MENU_REPLIES'); ?></a>
        <a class="btn btn-outline-primary" href="<?php echo $this->escape(Route::_('index.php?option=com_categories&view=categories&extension=com_jtforum', false)); ?>">
            <?php echo Text::_('COM_JTFORUM_MANAGE_CATEGORIES'); ?>
        </a>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php if ($counts && !$this->stats && !$this->recent && !$this->reports && !$this->shortcuts) : ?>
        <p class="alert alert-info"><?php echo Text::_('COM_JTFORUM_DISABLED_PANEL'); ?></p>
    <?php endif; ?>
    <?php if ($counts) : ?>
        <?php if ($this->stats) : ?>
        <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-4 g-3 mb-4">
            <?php foreach ($cards as [$key, $label, $filter, $value]) : ?>
                <div class="col">
                    <a class="card h-100 p-3 text-decoration-none" href="<?php echo $this->escape(Route::_($base . '&filter[' . $filter . ']=' . $value, false)); ?>">
                        <span><?php echo Text::_('COM_JTFORUM_' . $label); ?></span>
                        <strong class="fs-3"><?php echo (int) $counts[$key]; ?></strong>
                    </a>
                </div>
            <?php endforeach; ?>
            <?php foreach ([
                ['categories', 'MENU_CATEGORIES', 'index.php?option=com_categories&view=categories&extension=com_jtforum'],
                ['replies', 'MENU_REPLIES', 'index.php?option=com_jtforum&view=replies&filter[state]='],
                ['open_reports', 'MOD_REPORTS', 'index.php?option=com_jtforum&view=reports&filter[state]=0'],
            ] as [$key, $label, $url]) : ?>
                <div class="col">
                    <a class="card h-100 p-3 text-decoration-none" href="<?php echo $this->escape(Route::_($url, false)); ?>">
                        <span><?php echo Text::_('COM_JTFORUM_' . $label); ?></span>
                        <strong class="fs-3"><?php echo (int) $counts[$key]; ?></strong>
                    </a>
                </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($this->recent) : ?>
        <section class="card mb-4 jt-dashboard-recent">
            <details open>
                <summary class="card-header fw-bold"><?= Text::_('COM_JTFORUM_NEWEST') ?></summary>
                <ul class="list-group list-group-flush" tabindex="0" aria-label="<?= $this->escape(Text::_('COM_JTFORUM_NEWEST')) ?>">
                <?php foreach ($this->overview['recent'] as $row) : ?>
                    <li class="list-group-item d-flex flex-wrap gap-2 align-items-center">
                        <a class="me-auto text-break" href="<?php echo $this->escape(Route::_($base . '&topicid=' . (int) $row['id'], false)); ?>">
                            <?php echo $this->escape($row['title']); ?>
                        </a>
                        <span class="text-break"><?php echo $this->escape($row['category']); ?></span>
                        <?php if (!(int) $row['state']) : ?>
                            <span class="badge bg-secondary"><?php echo Text::_('JUNPUBLISHED'); ?></span>
                        <?php endif; ?>
                        <small><?php echo HTMLHelper::_('date', $row['created'], Text::_('DATE_FORMAT_LC4')); ?></small>
                    </li>
                <?php endforeach; ?>
                <?php if (!$this->overview['recent']) : ?>
                    <li class="list-group-item"><?php echo Text::_('COM_JTFORUM_NO_TOPICS'); ?></li>
                <?php endif; ?>
                </ul>
            </details>
            <a class="jt-dashboard-all" href="<?= $this->escape(Route::_('index.php?option=com_jtforum&view=topics', false)) ?>">
                <?= Text::_('COM_JTFORUM_DASH_ALL_TOPICS') ?>
            </a>
        </section>
        <?php endif; ?>
    <?php elseif (!$this->firstRun) : ?>
        <p class="alert alert-info"><?php echo Text::_('COM_JTFORUM_NO_SCOPE'); ?></p>
    <?php endif; ?>
    <?php if ($this->earlyOutput) : ?>
        <div class="alert alert-warning" role="alert"><?php echo $this->escape(Text::_('COM_JTFORUM_EARLY_OUTPUT')); ?></div>
    <?php endif; ?>
    <?php if ($this->legacyCount !== null && $this->legacyCount > 0) : ?>
        <section class="card mb-3">
            <div class="card-body">
                <h3 class="h5"><?php echo $this->escape(Text::_('COM_JTFORUM_STORAGE_MIGRATION')); ?></h3>
                <p><?php echo $this->escape(Text::sprintf('COM_JTFORUM_STORAGE_LEGACY', $this->legacyCount)); ?></p>
                <p><?php echo $this->escape(Text::_('COM_JTFORUM_STORAGE_MIGRATION_HELP')); ?></p>
                <form method="post" action="<?php echo $this->escape(Route::_('index.php?option=com_jtforum', false)); ?>">
                    <input type="hidden" name="task" value="storage.migrate">
                    <?php echo HTMLHelper::_('form.token'); ?>
                    <button type="submit" class="btn btn-primary"><?php echo $this->escape(Text::_('COM_JTFORUM_STORAGE_MIGRATE')); ?></button>
                </form>
            </div>
        </section>
    <?php endif; ?>
</div>
