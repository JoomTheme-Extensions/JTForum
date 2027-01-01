<?php
// CLI regression test. Pass the Joomla 6.2.2 StateBehaviorTrait.php path.
namespace Joomla\CMS\MVC\Model {
    if (PHP_SAPI !== 'cli') exit;
    define('_JEXEC', 1);
    require $argv[1];
    class State {
        private array $values = [];
        function get($key, $fallback = null) {return $this->values[$key] ?? $fallback;}
        function set($key, $value) {$this->values[$key] = $value;}
    }
    class ListModel {
        use StateBehaviorTrait;
        public int $calls = 0;
        protected function populateState($ordering = null, $direction = null) {
            if (++$this->calls > 1) throw new \LogicException('Recursive populateState');
            $this->setState('filter.search', '  test  ');
            $this->setState('filter.category', []);
            $this->setState('filter.state', '0');
            $this->setState('list.limit', 0);
        }
    }
}
namespace {
    $dir = 'com_jtforum/admin/src/Model/';
    require $dir . 'ModerationScopeTrait.php';
    require $dir . 'ActivityModel.php';
    foreach (['Topics', 'Replies', 'Reports'] as $name) {
        require $dir . $name . 'Model.php';
        $class = 'JoomlaTR\\Component\\JtForum\\Administrator\\Model\\' . $name . 'Model';
        $model = new $class;
        foreach (['filter.search'=>'test', 'filter.category'=>'', 'filter.state'=>'0', 'list.limit'=>20] as $field=>$expected) {
            if ($model->getState($field) !== $expected || $model->calls !== 1) throw new LogicException($field);
        }
        echo "$name OK\n";
    }
}
