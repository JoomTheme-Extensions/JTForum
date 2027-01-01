<?php
namespace Joomla\CMS\Component {
    if (PHP_SAPI !== 'cli') exit;
    define('_JEXEC', 1);
    class ComponentHelper {
        public static function getParams($extension) { return new self; }
        public function get($name, $default) { return $default; }
    }
}
namespace {
    require 'com_jtforum/site/src/Model/MemberTrait.php';
    class ProfileFixture {
        use JoomlaTR\Component\JtForum\Site\Model\MemberTrait;
        public array $queries = [];
        public function memberCards(array $ids): array { return [5=>['name'=>'Member']]; }
        function getState($key,$default){return $default;}
        function getDatabase() {return $this;}
        function getCurrentUser() {return (object)['id'=>5];}
        function setQuery($sql, ...$args) {$this->queries[] = str_replace('#__','',$sql);return $this;}
        function loadResult() {return 1;}
        function loadAssocList() {return [];}
        function getUserFactory() {return $this;}
        function loadUserById($id) {return $this;}
        function authorise(...$args) {return false;}
    }
    $test = new ProfileFixture();
    $test->member(5,[2=>[]]);
    echo json_encode($test->queries);
}
