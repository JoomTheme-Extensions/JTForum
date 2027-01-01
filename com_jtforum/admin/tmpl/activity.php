<?php
/** @license GNU General Public License version 2 or later */
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

$kind = strtolower($this->getName());
$reports = $kind === 'reports';
$topics = $kind === 'topics';
$base = 'index.php?option=com_jtforum&view=';
$order = $this->state->get('list.ordering');
$dir = $this->state->get('list.direction');
$headers = ['t.title' => 'JGLOBAL_TITLE', 'c.title' => 'JCATEGORY', 'u.name' => $reports ? 'COM_JTFORUM_REPORTER' : 'JAUTHOR', 'a.created' => 'JDATE'];
?>
<a class="btn btn-outline-primary mb-3" href="<?php echo Route::_($base . 'dashboard'); ?>"><?php echo Text::_('COM_JTFORUM_MENU_DASHBOARD'); ?></a>
<form action="<?php echo Route::_($base . $kind); ?>" method="post" name="adminForm" id="adminForm">
    <div id="j-main-container">
        <?php echo LayoutHelper::render('joomla.searchtools.default', ['view' => $this]); ?>
        <?php if (!$this->items) : ?>
            <p class="alert alert-info"><?php echo Text::_('JGLOBAL_NO_MATCHING_RESULTS'); ?></p>
        <?php else : ?>
            <div class="table-responsive">
                <table id="jtforum-activity" class="table align-middle">
                    <thead><tr>
                        <?php if ($topics) : ?><td class="w-1"><?php echo HTMLHelper::_('grid.checkall'); ?></td><?php endif; ?>
                        <th scope="col"><?php echo Text::_('JSTATUS'); ?></th>
                        <?php foreach ($headers as $field => $label) : ?>
                            <th scope="col"><?php echo HTMLHelper::_('searchtools.sort', $label, $field, $dir, $order); ?></th>
                        <?php endforeach; ?>
                    </tr></thead>
                    <tbody>
                    <?php foreach ($this->items as $i => $item) :
                        $target = $base . 'moderation&topicid=' . (int) $item->topic_id;
                        if (!$topics) {
                            $target .= '&start=' . (30 * intdiv((int) $item->preceding_count, 30));
                            $target .= $reports ? '&panel=reports' : '&panel=replies#jt-reply-' . (int) $item->post_id;
                        }
                        $status = $reports ? ($item->state ? 'COM_JTFORUM_RESOLVED' : 'COM_JTFORUM_OPEN')
                            : ($item->state ? 'JPUBLISHED' : 'JUNPUBLISHED');
                    ?>
                        <tr>
                            <?php if ($topics) : ?><td><?php echo HTMLHelper::_('grid.id', $i, (int) $item->topic_id, false, 'cid', 'cb', $item->title); ?></td><?php endif; ?>
                            <td><span class="badge bg-<?php echo $item->state ? 'success' : 'warning text-dark'; ?>"><?php echo Text::_($status); ?></span></td>
                            <th scope="row" class="text-break">
                                <a href="<?php echo $this->escape(Route::_($target, false)); ?>"><?php echo $this->escape($item->title); ?></a>
                                <div class="small fw-normal">
                                    <?php if ($topics) : ?>
                                        #<?php echo (int) $item->topic_id; ?> · <?php echo Text::_('COM_JTFORUM_MENU_REPLIES') . ' ' . (int) $item->replies; ?>
                                        · <?php echo Text::_('COM_JTFORUM_HITS') . ' ' . (int) $item->view_count; ?>
                                        <?php foreach (['locked','pinned','accepted_post_id'] as $flag) : ?>
                                            <?php if ($item->{$flag}) : ?><span class="badge bg-secondary"><?php echo Text::_('COM_JTFORUM_MARK_' . strtoupper($flag)); ?></span><?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php elseif ($reports) : ?>
                                        <?php echo $item->post_id ? '#' . (int) $item->post_id : Text::_('COM_JTFORUM_MOD_OPENING'); ?>
                                        · <?php echo $this->escape($item->reason); ?>
                                    <?php else : ?>
                                        #<?php echo (int) $item->post_id; ?> · <?php echo $this->escape(mb_strimwidth(strip_tags($item->body), 0, 120, '…')); ?>
                                    <?php endif; ?>
                                </div>
                            </th>
                            <td class="text-break"><?php echo $this->escape($item->category_title); ?></td>
                            <td class="text-break"><?php echo $this->escape($item->actor ?? '—'); ?></td>
                            <td><?php echo HTMLHelper::_('date', $item->created, Text::_('DATE_FORMAT_LC2')); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php echo $this->pagination->getPaginationLinks(); ?>
        <?php endif; ?>
        <?php if ($topics) : ?><input type="hidden" name="from_topics" value="1"><?php endif; ?>
        <input type="hidden" name="task" value="">
        <input type="hidden" name="boxchecked" value="0">
        <?php echo HTMLHelper::_('form.token'); ?>
    </div>
</form>
