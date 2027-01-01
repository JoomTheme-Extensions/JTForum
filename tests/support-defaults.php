<?php
use JoomlaTR\Component\JtForum\Administrator\Helper\SupportFields;
if (PHP_SAPI !== 'cli') exit;
define('_JEXEC', 1);
require 'com_jtforum/admin/src/Helper/SupportFields.php';
$config = SupportFields::configuration(['support_joomla'=>'required','support_php'=>'optional','support_website'=>'required']);
if (!$config['joomla']['required'] || !in_array('6.2.2',$config['joomla']['options'],true)
    || $config['php']['required'] || !in_array('8.3',$config['php']['options'],true)
    || $config['website']['required'] || isset($config['hosting'])) throw new LogicException('Defaults');
$custom = SupportFields::configuration(['support_php'=>'optional','support_php_options'=>"8.2\n8.3\n8.2"]);
if ($custom['php']['options'] !== ['8.2','8.3']) throw new LogicException('Custom options');
echo "Support options OK\n";
