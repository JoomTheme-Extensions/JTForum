<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Controller;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Language\Text;
defined('_JEXEC') or die;
final class MemberController extends BaseController
{
    public function save(): void
    {
        $input = $this->app->getInput();
        if ($input->getMethod() !== 'POST' || !$this->checkToken('post',false)
            || !$this->app->getIdentity()->authorise('core.admin','com_jtforum')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        }
        $post = $input->post;
        $this->getModel('Dashboard','Administrator')->saveMemberSettings(
            $post->getInt('member_id'), $post->getInt('hours',-1),
            $post->getCmd('clearfield',''),$post->getString('member_bio',''),$post->getString('member_signature','')
        );
        $this->setRedirect('index.php?option=com_jtforum&view=dashboard',Text::_('JLIB_APPLICATION_SAVE_SUCCESS'));
    }
}
