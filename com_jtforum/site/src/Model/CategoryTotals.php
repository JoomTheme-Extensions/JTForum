<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\Model;

defined('_JEXEC') or die;

final class CategoryTotals
{
    /** Roll each direct count up through visible ancestors only. */
    public static function collect(array $categories, array $rows, bool $includeLatest): array
    {
        $totals = [];
        foreach ($rows as $id => $row) {
            $seen = [];
            while (isset($categories[$id]) && !isset($seen[$id])) {
                $seen[$id] = true;
                $sum = $totals[$id] ?? ['topics' => 0, 'replies' => 0];
                $sum['topics'] += (int) $row['topics'];
                $sum['replies'] += (int) $row['replies'];
                if ($includeLatest && (!isset($sum['activity'])
                    || [$row['activity'], (int) $row['id']] > [$sum['activity'], (int) $sum['id']])) {
                    foreach (['activity', 'id', 'title', 'catid'] as $key) {
                        $sum[$key] = $row[$key];
                    }
                }
                $totals[$id] = $sum;
                $id = (int) $categories[$id]['parent_id'];
            }
        }

        return $totals;
    }
}
