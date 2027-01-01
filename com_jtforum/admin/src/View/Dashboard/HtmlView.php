<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\View\Dashboard;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;

\defined('_JEXEC') or die;

/**
 * Render the dashboard foundation screen.
 */
final class HtmlView extends BaseHtmlView
{
    protected array $members = [];
    protected array $overview;
    protected bool $firstRun = false;
    protected bool $stats;
    protected bool $recent;
    protected bool $reports;
    protected bool $shortcuts;
    protected bool $earlyOutput = false;
    protected ?int $legacyCount = null;

    public function display($tpl = null): void
    {
        $this->getDocument()->getWebAssetManager()->useStyle('com_jtforum.foundation');
        /** @var \Joomla\CMS\Document\HtmlDocument $document */
        $document = $this->getDocument();
        $params = \Joomla\CMS\Component\ComponentHelper::getParams('com_jtforum');
        foreach (['stats', 'recent', 'reports', 'shortcuts'] as $setting) {
            $this->{$setting} = (bool) $params->get('dash_' . $setting, 1);
        }
        $limit = (int) $params->get('dash_limit', 5);
        $this->overview = $this->getModel()->getOverview($this->recent ? max(1, $limit) : 0);

        $toolbar = $document->getToolbar();
        ToolbarHelper::title(Text::_('COM_JTFORUM_DASHBOARD'), 'home');
        if ($this->getCurrentUser()->authorise('core.admin', 'com_jtforum')
            || $this->getCurrentUser()->authorise('core.options', 'com_jtforum')) {
            $toolbar->preferences('com_jtforum');
        }

        if ($this->getCurrentUser()->authorise('core.admin', 'com_jtforum')) {
            /** @var \JoomlaTR\Component\JtForum\Administrator\Model\DashboardModel $model */
            $model = $this->getModel();
            $this->firstRun = !$this->overview['counts'] && !$model->hasCategories();
            $this->members = $model->memberData(\Joomla\CMS\Factory::getApplication()->getInput()->getInt('member_id',0));
            $this->legacyCount = $model->getLegacyCount();
            $language = JPATH_SITE . '/language/tr-TR/localise.php';
            $this->earlyOutput = is_readable($language)
                && !is_file(JPATH_SITE . '/language/overrides/tr-TR.localise.php')
                && file_get_contents($language, false, null, 0, 5) !== '<?php';
        }

        parent::display($tpl);
    }
}
