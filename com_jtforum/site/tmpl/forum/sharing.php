<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

defined('_JEXEC') or die;
$url = Route::_($base . '&topicid=' . $topicId, false, 0, true);
$style = $params->get('share_style', 'dropdown');
$menu = $style === 'dropdown';
$icons = $params->get('share_icons', 1);
$channels = [
    'copy' => [$tr('rc_copy'), null],
    'native' => [$tr('rc_native'), null],
    'reddit' => ['Reddit', 'https://www.reddit.com/submit?url='],
    'mail' => [$tr('mail_share'), 'mailto:?body='],
    'whatsapp' => ['WhatsApp', 'https://wa.me/?text='],
    'telegram' => ['Telegram', 'https://t.me/share/url?url='],
    'facebook' => ['Facebook', 'https://www.facebook.com/sharer/sharer.php?u='],
    'x' => ['X', 'https://twitter.com/intent/tweet?url='],
    'linkedin' => ['LinkedIn', 'https://www.linkedin.com/sharing/share-offsite/?url='],
];
$channels = array_filter($channels, fn($key) => $params->get('share_' . $key, $key !== 'reddit'), ARRAY_FILTER_USE_KEY);
if (!$channels) {
    return;
}
?>
<div class="jt-share" data-url="<?php echo $this->escape($url); ?>" data-success="<?php echo $tr('rc_copied'); ?>" data-error="<?php echo $tr('rc_failed'); ?>">
<?php if ($menu) : ?>
    <details>
        <summary class="btn btn-sm btn-outline-secondary"><?php if ($icons) : ?><span class="icon-share me-1" aria-hidden="true"></span><?php endif; ?><?php echo $tr('rc_share'); ?> ▾</summary>
<?php endif; ?>
    <div class="jt-channels <?php echo $menu ? 'jt-share-popup' : ''; ?>">
        <?php foreach ($channels as $key => [$caption, $prefix]) :
            $button = $prefix === null;
            $tag = $button ? 'button' : 'a';
        ?>
        <<?php echo $tag; ?> class="btn btn-sm <?php echo $menu ? '' : 'btn-outline-secondary'; ?>" title="<?php echo $caption; ?>"
            <?php if ($button) : ?>type="button" hidden data-share="<?php echo $key; ?>"
            <?php else : ?>href="<?php echo $this->escape($prefix . rawurlencode($url)); ?>"<?php if ($key !== 'mail') : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>
            <?php endif; ?>>
            <?php if ($icons) : ?><svg aria-hidden="true" width="16" height="16" fill="currentColor"><use href="<?php echo $this->escape(Uri::root(true)); ?>/media/com_jtforum/css/share.svg#<?php echo $key; ?>"/></svg><?php endif; ?>
            <span class="<?php echo $icons && $style === 'icons' ? 'visually-hidden' : ''; ?>"><?php echo $caption; ?></span>
        </<?php echo $tag; ?>>
        <?php endforeach; ?>
        <span role="status"></span>
    </div>
<?php if ($menu) : ?></details><?php endif; ?>
</div>
