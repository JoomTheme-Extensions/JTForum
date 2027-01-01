<?php
/** @license GNU General Public License version 2 or later */
namespace Joomla\CMS\Component {
    class ComponentHelper {
        public static array $settings = [];
        public static function getParams() { return new self(); }
        public function get($key, $default) { return self::$settings[$key] ?? $default; }
    }
}
namespace Joomla\CMS\Language {
    class Text {
        public static function _($key) { return $key; }
        public static function sprintf($key, ...$args) { return $key; }
    }
}
namespace {
    use JoomlaTR\Component\JtForum\Administrator\Helper\AttachmentPolicy;
    use Joomla\CMS\Component\ComponentHelper;
    define('_JEXEC', 1);
    require __DIR__.'/../com_jtforum/admin/src/Helper/AttachmentPolicy.php';
    require __DIR__.'/../com_jtforum/admin/src/Helper/ZipPolicy.php';
    function archiveBytes(array $files, bool $encrypted=false): string {
        $path = tempnam(sys_get_temp_dir(), 'jtzip');
        try {
            $zip = new ZipArchive();
            if ($zip->open($path, ZipArchive::OVERWRITE)!==true) throw new RuntimeException('open');
            foreach ($files as $name=>$data) {
                $zip->addFromString($name, $data);
                if ($encrypted && !$zip->setEncryptionName($name, ZipArchive::EM_AES_256, 'test')) throw new RuntimeException('AES');
            }
            $zip->close();
            return file_get_contents($path);
        } finally { unlink($path); }
    }
    function checkZip(string $case, string $data, bool $expected=false): void {
        try {
            AttachmentPolicy::validateBytes('feedback.zip', $data, 1048576);
            $ok = true;
        } catch (InvalidArgumentException $e) { $ok = false; }
        if ($ok !== $expected) throw new RuntimeException($case);
        echo "PASS $case\n";
    }
    $txt = 'This is my feedback.';
    $files = ['feedback.txt'=>$txt];
    $valid = archiveBytes($files);
    checkZip('default off', $valid);
    ComponentHelper::$settings['attachment_zip'] = 1;
    checkZip('valid', $valid, true);
    checkZip('encrypted', archiveBytes($files,true));
    checkZip('broken', substr($valid,0,-15));
    checkZip('nested', archiveBytes(['more.zip'=>$valid]));
    checkZip('directory', archiveBytes(['docs/a.txt'=>$txt]));
    checkZip('wrong mime', archiveBytes(['file.png'=>$txt]));
    checkZip('unlisted type', archiveBytes(['file.js'=>$txt]));
    checkZip('duplicate', archiveBytes($files + ['Feedback.txt'=>$txt]));
    checkZip('size', archiveBytes(['long.txt'=>str_repeat('a',1048577)]));
    $many = array_map(fn($n)=>"file$n.txt",range(1,21));
    checkZip('count', archiveBytes(array_fill_keys($many,$txt)));
    checkZip('expanded total', archiveBytes(array_fill_keys(array_slice($many,0,6),str_repeat('a',1000000))));
    ComponentHelper::$settings['attachment_txt'] = 0;
    checkZip('disabled txt', $valid);
}
