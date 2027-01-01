<?php
namespace Joomla\CMS\Component {
    if (PHP_SAPI!=='cli') exit;
    define('_JEXEC',1);
    class ComponentHelper {
        static function getParams($key){return new self;}
        function get($key,$default){return 1;}
    }
}
namespace Joomla\CMS\Language {
    class Text {static function _($key){return $key;}}
}
namespace {
    if (!function_exists('mb_strtolower')) {function mb_strtolower($v){return strtolower($v);}}
    require 'com_jtforum/site/src/Model/CommunityTrait.php';
    class Fixture {
        use JoomlaTR\Component\JtForum\Site\Model\CommunityTrait;
        public $queries=[], $mod=false,$until=0;
        function getDatabase(){return $this;}
        function getCurrentUser(){return (object)['id'=>1,'username'=>'Alice'];}
        function canPost(...$args){return $this->mod;}
        function setState(...$args){}
        function getServerType(){return 'postgresql';}
        function quoteName($key){return $key;}
        function quote($v){return "'".str_replace("'","''",$v)."'";}
        function setQuery($sql,...$args){$this->queries[]=str_replace('#__','',$sql);return $this;}
        function loadResult(){return $this->until;}
        function loadAssocList(...$args){return [];}
        function loadAssoc(){return [];}
        function execute(){}
        function check(){
            $this->community([5=>[]],null,[['id'=>4]]);
            $this->notices([5=>[]]);
            $this->markSeen(0);
            if ($this->publication(5)!==0) throw new LogicException;
            $this->mod=true;
            if ($this->publication(5)!==1) throw new LogicException;
            $this->until=time()+300;
            try {$this->publication(5);} catch (InvalidArgumentException $e) {return;}
            throw new LogicException;
        }
    }
    $f=new Fixture;
    $f->check();
    echo json_encode($f->queries);
}
