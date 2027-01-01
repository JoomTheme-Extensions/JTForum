<?php

/**
 * @package     JTForum
 * @copyright   (C) 2026 Joomla! Türkiye
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace JoomlaTR\Component\JtForum\Site\View\Forum;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;

defined('_JEXEC') or die;

final class TopicMetadata
{
    private static function plain(array $row): string
    {
        $text = $row['body'];
        if ((int) $row['body_format'] === 1) {
            $text = html_entity_decode(strip_tags(str_replace('<', ' <', $text)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
    }

    private static function image($params, array $category): string
    {
        $images = [$params->get('social_image', '')];
        if ($params->get('category_image', 1)) {
            array_unshift($images, $category['social_image'] ?? '');
        }
        foreach ($images as $raw) {
            $path = ltrim(explode('#', (string) $raw)[0], '/');
            if (!preg_match('~^images/[^?#]+\.(?:png|jpe?g|webp)$~iD', $path)) {
                continue;
            }
            $real = realpath(JPATH_ROOT . '/' . $path);
            if ($real && str_starts_with($real, JPATH_ROOT . '/images/') && is_file($real)) {
                return Uri::root() . implode('/', array_map('rawurlencode', explode('/', $path)));
            }
        }
        return '';
    }

    public static function apply($doc, $params, array $topic, array $category, array $authors, array $replies, array $categories): void
    {
        if (empty($category['public'])) {
            return;
        }
        $app = Factory::getApplication();
        $base = 'index.php?option=com_jtforum&view=forum';
        $url = Route::_($base . '&topicid=' . (int) $topic['id'], false, 0, true);
        $site = $app->get('sitename');
        $title = $topic['title'] . ($site && $params->get('social_brand', 1) ? ' | ' . $site : '');
        $body = self::plain($topic);
        $limit = min(320, max(50, (int) $params->get('meta_length', 160)));
        $description = mb_strlen($body) > $limit ? rtrim(mb_substr($body, 0, $limit - 1)) . '…' : $body;
        if ($params->get('meta_description', 1) && $description !== '') {
            $doc->setDescription($description);
        }
        $image = self::image($params, $category);
        $meta = static function ($attribute, $prefix, $values) use ($doc) {
            foreach ($values as $key => $value) {
                if ($value && !$doc->getMetaData($prefix . $key, $attribute)) {
                    $doc->setMetaData($prefix . $key, $value, $attribute);
                }
            }
        };
        $common = ['title' => $title, 'description' => $description, 'image' => $image];
        if ($params->get('og_enabled', 1)) {
            $meta('property', 'og:', $common + ['type' => 'article', 'url' => $url, 'site_name' => $site,
                'locale' => str_replace('-', '_', $app->getLanguage()->getTag())]);
        }
        if ($params->get('x_enabled', 1)) {
            $handle = ltrim(trim((string) $params->get('x_site')), '@');
            $meta('name', 'twitter:', $common + [
                'card' => $image && $params->get('x_card', 'summary_large_image') === 'summary_large_image' ? 'summary_large_image' : 'summary',
                'site' => preg_match('/^[a-zA-Z0-9_]{1,15}$/D', $handle) ? '@' . $handle : '',
            ]);
        }
        if (!$params->get('structured_data', 1)) {
            return;
        }
        $person = static fn($row) => ['@type' => 'Person', 'name' => $authors[$row['user_id']] ?? Text::_('COM_JTFORUM_UNKNOWN_USER')];
        $date = static function (array $row): ?string {
            $raw = (string) ($row['created'] ?? '');
            $time = \DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $raw, new \DateTimeZone('UTC'));
            return $time && $time->format('Y-m-d H:i:s') === $raw && !str_starts_with($raw, '0000')
                ? $time->format('c') : null;
        };
        if ($date($topic) === null) {
            return;
        }
        $count = max(0, $topic['total'] - 1);
        $post = ['text' => $body, 'author' => $person($topic), 'datePublished' => $date($topic), 'url' => $url];
        $schema = ['@type' => 'DiscussionForumPosting', 'headline' => $topic['title'], 'commentCount' => $count] + $post;
        if ($params->get('qa_schema', 0) && $topic['accepted_post_id'] && preg_match('/[?？]$/u', trim($topic['title']))) {
            foreach ($replies as $reply) {
                if ((int) $reply['id'] === (int) $topic['accepted_post_id'] && $date($reply) !== null) {
                    $answer = ['@type' => 'Answer', 'text' => self::plain($reply), 'author' => $person($reply),
                        'datePublished' => $date($reply), 'url' => $url . '#jtforum-post-' . (int) $reply['id']];
                    $schema = ['@type' => 'QAPage', 'mainEntity' => ['@type' => 'Question', 'name' => $topic['title'],
                        'answerCount' => $count, 'acceptedAnswer' => $answer] + $post];
                    break;
                }
            }
        }
        $trail = [];
        while ($category && !isset($trail[$category['id']]) && $category['public']) {
            $id = (int) $category['id'];
            $trail[$id] = ['name' => $category['title'], 'item' => Route::_($base . '&catid=' . $id, false, 0, true)];
            $category = $categories[$category['parent_id']] ?? null;
        }
        $crumbs = array_reverse($trail);
        $crumbs[] = ['name' => $topic['title'], 'item' => $url];
        foreach ($crumbs as $i => $item) {
            $crumbs[$i] = ['@type' => 'ListItem', 'position' => $i + 1] + $item;
        }
        $items = [$schema];
        if ($params->get('breadcrumb_schema', 1)) {
            $items[] = ['@type' => 'BreadcrumbList', 'itemListElement' => $crumbs];
        }
        foreach ($items as $data) {
            $json = json_encode(['@context' => 'https://schema.org'] + $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
            $doc->addCustomTag('<script type="application/ld+json">' . $json . '</script>');
        }
    }
}
