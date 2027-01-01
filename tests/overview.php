<?php
// CLI test doubles capture the model queries for the SQLite fixture.
namespace Joomla\CMS\MVC\Model { class BaseModel {}
    class ListModel {
        public $user,$db,$state=[];
        function getCurrentUser(){return $this->user;}
        function getDatabase(){return $this->db;}
        function getState($key){return $this->state[$key] ?? '';}
        function capture(){return $this->getListQuery();}
    } }
namespace Joomla\CMS\User {
    interface CurrentUserInterface {}
    trait CurrentUserTrait { public function getCurrentUser(){return $this->user;} public $user; }
}
namespace Joomla\CMS\Language { class Text { static function _($key){return $key;} } }
namespace Joomla\Database {
    interface DatabaseAwareInterface {}
    trait DatabaseAwareTrait { public function getDatabase(){return $this->db;} public $db; }
    class ParameterType { const INTEGER=1; }
}
namespace {
    if (PHP_SAPI !== 'cli') exit;
    define('_JEXEC',1);
    if (!function_exists('mb_substr')) { function mb_substr(...$args){return substr(...$args);} }
    require 'com_jtforum/admin/src/Model/ModerationScopeTrait.php';
    require 'com_jtforum/admin/src/Model/DashboardModel.php';
    class Query {
        public $joins="", $select=[], $where=[], $order='', $table;
        function join($type,$table){$this->joins.=" $type JOIN $table";return $this;}
        function select($s){$this->select[]=is_array($s)?implode(',',$s):$s;return $this;}
        function from($s){$this->table=$s;return $this;}
        function bind(...$args){return $this;}
        function where($s){$this->where[]=$s;return $this;}
        function whereIn($s,$ids,...$args){return $this->where($s.' IN ('.implode(',',$ids).')');}
        function order($s){$this->order.=($this->order?', ':' ORDER BY ').$s;return $this;}
    }
    class Database {
        public $sql=[];
        function createQuery(){return new Query;}
        function quoteName($s,$alias=null){return $alias ? "$s $alias":$s;}
        function setQuery($q,$offset=0,$limit=0){
            if ($q->table !== '#__categories') {
                $this->sql[]='SELECT '.implode(',',$q->select).' FROM '.str_replace('#__','',$q->table.$q->joins).' WHERE '.str_replace('#__','',implode(' AND ',$q->where)).$q->order.($limit?' LIMIT '.$limit:'');
            }
            return $this;
        }
        function loadAssoc(){return [];}
        function loadResult(){return 0;}
        function loadAssocList(){
            if ($this->sql) return [];
            return [['id'=>2,'parent_id'=>1,'title'=>'Allowed'],['id'=>3,'parent_id'=>1,'title'=>'Denied'],['id'=>5,'parent_id'=>4,'title'=>'Hidden parent']];
        }
    }
    $model=new JoomlaTR\Component\JtForum\Administrator\Model\DashboardModel;
    $model->db=new Database;
    $model->user=new class {
        public $guest=false,$block=false,$allow=false;
        function getAuthorisedViewLevels(){return [1];}
        function authorise($key,$asset){return $key==='core.manage'||($this->allow && $asset!=='com_jtforum.category.3');}
    };
    if ($model->getOverview()!==['counts'=>[],'recent'=>[]] || $model->db->sql) exit(1);
    $model->user->allow=true;
    $model->getOverview();
    $model->user->block=true;
    try {$model->getOverview();exit(1);} catch (RuntimeException $e){if ($e->getCode()!==403) exit(1);}
    $model->user->block=false;
    $queries=$model->db->sql;
    require 'com_jtforum/admin/src/Model/ActivityModel.php';
    foreach (['Topics','Replies','Reports'] as $name) {
        require "com_jtforum/admin/src/Model/{$name}Model.php";
        $class='JoomlaTR\\Component\\JtForum\\Administrator\\Model\\'.$name.'Model';
        $list=new $class;
        $list->db=new Database;
        $list->user=$model->user;
        $list->db->setQuery($list->capture());
        $queries[]=str_replace('#__','',$list->db->sql[0]);
    }
    echo json_encode($queries);
}
