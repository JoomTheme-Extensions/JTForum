<?php
/** @license GNU General Public License version 2 or later */
namespace JoomlaTR\Component\JtForum\Administrator\Helper;

use Joomla\CMS\Component\ComponentHelper;

defined('_JEXEC') or die;

final class TopicPrefix
{
    public const TYPES = ['Bug', 'Question', 'Suggestion'];

    public static function enabled(): bool
    {
        return (bool) ComponentHelper::getParams('com_jtforum')->get('topic_prefixes', 1);
    }

    public static function split(string $title): array
    {
        if (preg_match('/^\[(Bug|Question|Suggestion)\]\s+(.+)$/us', $title, $match)) {
            return [$match[1], $match[2]];
        }
        return ['', $title];
    }

    // Retain the existing storage format so previous installations keep their URLs.
    public static function compose(array $data, string $title, string $previous = ''): string
    {
        [$original] = self::split($previous);
        [$typed, $plain] = self::split($title);
        $type = self::enabled() ? ($data['prefix'] ?? ($typed ?: $original)) : $original;
        if ($type !== '' && !in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }
        $value = ($type ? '['.$type.'] ' : '').$plain;
        if (trim($plain) === '' || mb_strlen($value) > 180) {
            throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_JTFORUM_INVALID_MESSAGE'));
        }
        return $value;
    }
}
