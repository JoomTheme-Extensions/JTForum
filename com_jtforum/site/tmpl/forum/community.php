<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
defined('_JEXEC') or die;
$news = $this->community;
$tr = fn($key) => $this->escape(Text::_('COM_JTFORUM_'.strtoupper($key)));
$linkTo = fn($id) => $this->escape(Route::_($base.'&topicid='.(int)$id,false));
$uid = (int)$viewer->id;
$read = fn($id) => max($news['seen'][0]??0,$news['seen'][$id]??0);
?>
<?php if ($topicId) : ?>
<?php if ($uid && $viewer->authorise('core.manage','com_jtforum') && $viewer->authorise('forum.moderate','com_jtforum.category.'.$categoryId)) : ?>
<form method="post" class="d-flex flex-wrap gap-2" action="<?php echo $this->escape(Route::_($base,false)); ?>">
<input type="hidden" name="task" value="discussion.manage">
<input type="hidden" name="topicid" value="<?php echo $topicId; ?>">
<?php echo HTMLHelper::_('form.token'); ?>
<?php foreach ([$this->topic['locked']?'unlock':'lock',$this->topic['pinned']?'unpin':'pin'] as $op) : ?>
<button class="btn btn-sm btn-outline-primary" name="op" value="<?php echo $op; ?>"><?php echo $tr('do_'.$op); ?></button>
<?php endforeach; ?>
<select class="form-select form-select-sm w-auto mw-100" name="destination" aria-label="<?php echo $tr('do_move'); ?>">
<option value="0"><?php echo $tr('categories'); ?></option>
<?php foreach ($this->categories as $key=>$dest) : if ($key==$categoryId || !$viewer->authorise('forum.moderate','com_jtforum.category.'.$key)) continue; ?>
<option value="<?php echo (int)$key; ?>"><?php echo $this->escape($dest['path']); ?></option>
<?php endforeach; ?></select>
<button class="btn btn-sm btn-outline-primary" name="op" value="move"><?php echo $tr('do_move'); ?></button>
</form>
<?php endif; ?>
<?php endif; ?>
