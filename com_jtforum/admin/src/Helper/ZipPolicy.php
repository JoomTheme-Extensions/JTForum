<?php
/** @license GNU General Public License version 2 or later */
namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Language\Text;
use ZipArchive;

defined('_JEXEC') or die;

final class ZipPolicy
{
    /** Inspect bounded streams without extracting entries into the filesystem. */
    public static function check(string $bytes, int $limit): void
    {
        $invalid = new \InvalidArgumentException(Text::_('COM_JTFORUM_ZIP_INVALID'));
        $tmp = tmpfile();
        if (!$tmp) {
            throw $invalid;
        }
        $archive = new ZipArchive();
        $opened = false;
        try {
            if (!str_starts_with($bytes, "PK".chr(3).chr(4))
                || fwrite($tmp, $bytes) !== strlen($bytes) || !fflush($tmp)) {
                throw $invalid;
            }
            $opened = $archive->open(stream_get_meta_data($tmp)['uri'], ZipArchive::RDONLY | ZipArchive::CHECKCONS) === true;
            if (!$opened || $archive->numFiles < 1 || $archive->numFiles > 20) {
                throw $invalid;
            }
            $names = [];
            $total = 0;
            for ($i=0; $i<$archive->numFiles; ++$i) {
                $entry = $archive->statIndex($i);
                $name = $entry['name'] ?? '';
                $key = mb_strtolower($name, 'UTF-8');
                if (!$entry || isset($names[$key]) || !preg_match('/^[\pL\pN_-][\pL\pN _()-]*\.[a-zA-Z0-9]+$/uD', $name)
                    || strtolower(pathinfo($name, PATHINFO_EXTENSION)) === 'zip'
                    || ($entry['encryption_method'] ?? -1) !== ZipArchive::EM_NONE
                    || !in_array($entry['comp_method'], [ZipArchive::CM_STORE, ZipArchive::CM_DEFLATE], true)
                    || $entry['size'] < 1 || $entry['size'] > min($limit,1048576)
                    || ($total += $entry['size']) > 5242880
                    || !$archive->getExternalAttributesIndex($i, $os, $attributes)
                    || ($os === ZipArchive::OPSYS_UNIX && !in_array(($attributes >> 16) & 0170000, [0,0100000], true))) {
                    throw $invalid;
                }
                $names[$key] = true;
                $stream = $archive->getStreamIndex($i);
                if (!$stream) {
                    throw $invalid;
                }
                try {
                    $body = stream_get_contents($stream, $entry['size'] + 1);
                } finally {
                    fclose($stream);
                }
                if ($body === false || strlen($body) !== $entry['size'] || crc32($body) !== $entry['crc']) {
                    throw $invalid;
                }
                AttachmentPolicy::validateBytes($name, $body, $limit);
            }
        } catch (\Throwable $error) {
            throw $invalid;
        } finally {
            if ($opened) $archive->close();
            fclose($tmp);
        }
    }
}
