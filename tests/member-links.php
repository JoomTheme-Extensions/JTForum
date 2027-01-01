<?php
namespace Joomla\CMS\Access {
    if (PHP_SAPI !== 'cli') exit;
    define('_JEXEC', 1);
    class Access {
        static function check($id, $action, $asset = null) {
            return $id === 1 || ($id === 2 && $action === 'forum.moderate' && $asset === 'com_jtforum.category.9');
        }
    }
}
namespace Joomla\CMS\Router { class Route { static function _($url, $x) {return $url;} } }
namespace Joomla\CMS\Language { class Text { static function _($key) {return $key;} } }
namespace Joomla\CMS\HTML { class HTMLHelper { static function _(...$args) {return '2026';} } }
namespace {
    require 'com_jtforum/site/src/Model/MemberTrait.php';
    if (!function_exists('mb_strimwidth')) {
        function mb_strimwidth($value, ...$args) { return $value; }
    }
    class Links {
        use JoomlaTR\Component\JtForum\Site\Model\MemberTrait;
        public $cards, $roles, $enabled = true;
        function get($key, $default) {return $this->enabled;}
        function escape($text) {return htmlspecialchars($text, ENT_QUOTES);}
        function render($id,$cat,$post) {
            $base='index.php?view=forum';
            $params=$this;
            require 'com_jtforum/site/tmpl/forum/member_links.php';
            ob_start();
            $avatar($id, 'Author');
            $byline($id, 'Author', $cat, $post, true);
            return ob_get_clean();
        }
    }
    $links=new Links;
    $rows=[];
    foreach ([1,2,3] as $id) {
        $links->cards[$id]=['avatar'=>'jpeg','bio'=>'<test>', 'registerDate'=>'2026','verified'=>$id===3];
        foreach ([8,9] as $cat) $rows[]=['user_id'=>$id,'catid'=>$cat];
    }
    $links->roles=$links->discussionRoles($links->cards,$rows);
    foreach ([[1,8,'user-shield'],[2,8,'user'],[2,9,'shield-halved'],[3,8,'user']] as [$id,$cat,$icon]) {
        $html=$links->render($id,$cat,false);
        if (!str_contains($html,'fa-'.$icon.'"') || str_contains($html,'<test>') || substr_count($html,'member='.$id)!==2
            || str_contains($html,'fa-circle-check')!==($id===3)) throw new LogicException($html);
    }
    if (!str_contains($links->render(2,9,true),'fa-pen-to-square')) throw new LogicException('OP');
    $links->enabled=false;
    $html=$links->render(3,8,true);
    if (str_contains($html,'fa-solid') || str_contains($html,'jt-member-preview') || !str_contains($html,'<strong>Author</strong>')) throw new LogicException('Settings');
    echo "Member links OK\n";
}
