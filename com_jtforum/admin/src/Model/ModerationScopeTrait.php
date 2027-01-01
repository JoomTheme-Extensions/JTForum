<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Administrator\Model;

use Joomla\CMS\Language\Text;
use Joomla\Database\ParameterType;

\defined('_JEXEC') or die;

trait ModerationScopeTrait
{
    private function categories(): array
    {
        $user = $this->getCurrentUser();

        if ($user->guest || $user->block || !$user->authorise('core.manage', 'com_jtforum')) {
            throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'), 403);
        }

        $levels = $user->getAuthorisedViewLevels();

        if (!$levels) {
            return [];
        }

        $db = $this->getDatabase();
        $extension = 'com_jtforum';
        $query = $db->createQuery()
            ->select($db->quoteName(['id', 'parent_id', 'title']))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = :extension')
            ->bind(':extension', $extension)
            ->whereIn($db->quoteName('access'), array_map('intval', $levels), ParameterType::INTEGER)
            ->order($db->quoteName('lft') . ' ASC');
        $visible = [];
        $allowed = [];

        foreach ($db->setQuery($query)->loadAssocList() as $row) {
            $id = (int) $row['id'];
            $parent = (int) $row['parent_id'];

            if ($id <= 1 || ($parent !== 1 && !isset($visible[$parent]))) {
                continue;
            }

            $visible[$id] = true;

            if ($user->authorise('forum.moderate', 'com_jtforum.category.' . $id)) {
                $allowed[$id] = $row['title'];
            }
        }

        return $allowed;
    }
}
