<?php
/** @license GNU General Public License version 2 or later */
namespace JoomlaTR\Component\JtForum\Administrator\View;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\MVC\View\HtmlView;

defined('_JEXEC') or die;

abstract class ActivityView extends HtmlView
{
    public $filterForm;
    public $activeFilters;
    public $pagination;
    public $state;
    protected array $items;

    public function display($tpl = null): void
    {
        $model = $this->getModel();
        $this->state = $model->getState();
        $this->items = $model->getItems();
        $this->pagination = $model->getPagination();
        $this->filterForm = $model->getFilterForm();
        $this->activeFilters = $model->getActiveFilters();
        ToolbarHelper::title('JT Forum: ' . Text::_('COM_JTFORUM_MENU_' . strtoupper($this->getName())), 'comments');
        if (strtolower($this->getName()) === 'topics' && $this->items) {
            $toolbar = $this->getDocument()->getToolbar();
            $this->getDocument()->getWebAssetManager()->useScript('table.columns')->useScript('multiselect');
            $group = $toolbar->dropdownButton('status-group');
            $group->toggleSplit(false);
            $group->text('JTOOLBAR_CHANGE_STATUS')->icon('icon-ellipsis-h')
                ->buttonClass('btn btn-action')->listCheck(true);
            $actions = $group->getChildToolbar();
            $actions->publish('moderation.publish')->listCheck(true);
            $actions->unpublish('moderation.unpublish')->listCheck(true);
            foreach (['pin' => 'pin', 'unpin' => 'unpin', 'lock' => 'lock', 'unlock' => 'unlock'] as $task => $icon) {
                $actions->standardButton($task, 'COM_JTFORUM_MOD_' . strtoupper($task), 'moderation.' . $task)
                    ->icon('icon-' . $icon)->listCheck(true);
            }
        }
        $user = $this->getCurrentUser();
        if ($user->authorise('core.admin', 'com_jtforum') || $user->authorise('core.options', 'com_jtforum')) {
            $this->getDocument()->getToolbar()->preferences('com_jtforum');
        }
        parent::display($tpl);
    }
}
