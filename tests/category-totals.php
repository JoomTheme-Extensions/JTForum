<?php
use JoomlaTR\Component\JtForum\Site\Model\CategoryTotals;
if (PHP_SAPI !== 'cli') exit;
define('_JEXEC', 1);
require 'com_jtforum/site/src/Model/CategoryTotals.php';
$categories = array_map(fn($id) => ['parent_id' => $id], [2=>1,3=>2,4=>3,5=>2,6=>6]);
$rows = [];
foreach ([3,4,5,6,7] as $id) {
    $rows[$id] = ['topics'=>1,'replies'=>1,'activity'=>'2026-01-01','id'=>$id,'title'=>'Topic','catid'=>$id];
}
foreach ([false,true] as $latest) {
    $result = CategoryTotals::collect($categories, $rows, $latest);
    if ($result[2]['topics'] !== 3 || $result[3]['replies'] !== 2 || isset($result[7])
        || $result[6]['topics'] !== 1 || ($latest && $result[2]['id'] !== 5)) {
        throw new LogicException('Category rollup failed');
    }
}
echo "Category totals OK\n";
