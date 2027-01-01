<?php
// SPDX-License-Identifier: GPL-2.0-or-later
if (PHP_SAPI !== 'cli') exit;
define('_JEXEC', 1);
require __DIR__ . '/../com_jtforum/admin/src/Helper/MessageHtml.php';
use JoomlaTR\Component\JtForum\Administrator\Helper\MessageHtml;
foreach (['Çığ Şişli İı ÖÜ çğşöü 😊', 'Türkçe &amp; 中文', 'İstanbul — 日本語', '😀 Öğrenci'] as $case) {
    $body = '<p><strong>' . $case . '</strong></p>';
    if (MessageHtml::sanitize($body) !== $body) {
        throw new RuntimeException('UTF-8 round trip failed');
    }
}
echo 'UTF-8 OK ' . PHP_VERSION . ' / ' . LIBXML_DOTTED_VERSION . PHP_EOL;
