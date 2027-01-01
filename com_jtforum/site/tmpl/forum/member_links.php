<?php
/** @license GNU General Public License version 2 or later */
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

\defined('_JEXEC') or die;

$memberUrl = fn(int $id) => $this->escape(Route::_($base . '&member=' . $id, false));
$avatar = function (int $id, string $name) use ($memberUrl): void {
    $card = $this->cards[$id] ?? null;
    if (!$card) {
        echo '<span class="jtforum-avatar" title="' . $this->escape($name) . '">' . $this->escape(mb_strtoupper(mb_substr($name, 0, 1))) . '</span>';
        return;
    }
    ?>
    <a class="jtforum-avatar jt-member-avatar" href="<?php echo $memberUrl($id); ?>" aria-label="<?php echo $this->escape($name); ?>" title="<?php echo $this->escape($name); ?>">
        <?php if (!empty($card['avatar'])) : ?>
            <img alt="" src="data:image/jpeg;base64,<?php echo $this->escape($card['avatar']); ?>">
        <?php else : ?>
            <?php echo $this->escape(mb_strtoupper(mb_substr($name, 0, 1))); ?>
        <?php endif; ?>
    </a>
    <?php
};
$icons = (bool) $params->get('member_icons', 1);
$preview = (bool) $params->get('member_preview', 1);
$byline = function (int $id, string $name, int $cat, bool $detail, bool $owner) use ($memberUrl, $icons, $preview): void {
    $card = $this->cards[$id] ?? null;
    $role = $this->roles[$cat][$id] ?? '';
    $symbol = ['ADMIN' => 'user-shield', 'MOD' => 'shield-halved', '' => 'user'][$role];
    $label = fn(string $key) => $this->escape(Text::_('COM_JTFORUM_MEMBER_' . $key));
    $name = $this->escape($name);
    $verified = !empty($card['verified']);
    ?>
    <span class="jt-byline">
        <?php if ($card) : ?>
            <a class="jt-member-name" href="<?php echo $memberUrl($id); ?>">
                <?php if ($icons && !$detail) : ?>
                    <span class="fa-solid fa-<?php echo $symbol; ?>" aria-hidden="true"></span>
                    <span class="visually-hidden"><?php echo $label($role ?: 'USER'); ?></span>
                <?php endif; ?>
                <?php if ($detail) : ?><strong><?php echo $name; ?></strong><?php else : ?><?php echo $name; ?><?php endif; ?>
                <?php if ($verified) : ?>
                    <?php if ($icons) : ?><span aria-hidden="true" class="fa-solid fa-circle-check" title="<?php echo $label('VERIFIED'); ?>"></span><?php endif; ?>
                    <span class="<?php echo $icons ? 'visually-hidden' : 'badge text-bg-success'; ?>"><?php echo $label('VERIFIED'); ?></span>
                <?php endif; ?>
            </a>
            <?php if ($preview) : ?>
                <span class="jt-member-preview" hidden>
                    <b><?php echo $name; ?></b>
                    <?php if ($role) : ?><span><?php echo $label($role); ?></span><?php endif; ?>
                    <small><?php echo $label('JOINED') . ' ' . HTMLHelper::_('date', $card['registerDate'], Text::_('DATE_FORMAT_LC3')); ?></small>
                    <?php if (!empty($card['bio'])) : ?><span><?php echo $this->escape(mb_strimwidth($card['bio'], 0, 150, '…')); ?></span><?php endif; ?>
                </span>
            <?php endif; ?>
        <?php elseif ($detail) : ?><strong><?php echo $name; ?></strong>
        <?php else : ?><?php echo $name; ?><?php endif; ?>
        <?php if ($detail && $card && $role) : ?>
            <span class="badge text-bg-primary"><?php if ($icons) : ?><span aria-hidden="true" class="fa-solid fa-<?php echo $symbol; ?>"></span> <?php endif; ?><?php echo $label($role); ?></span>
        <?php endif; ?>
        <?php if ($detail && $owner && $id > 0) : ?>
            <span class="badge text-bg-secondary"><?php if ($icons) : ?><span aria-hidden="true" class="fa-solid fa-pen-to-square"></span> <?php endif; ?><?php echo $label('OP'); ?></span>
        <?php endif; ?>
    </span>
    <?php
};
