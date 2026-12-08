<?php

namespace App\Support;

use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Str;

/**
 * Validates, normalizes, and strictly sanitizes structured blog editor blocks.
 * Prevents XSS, unsafe iframe/script injections, javascript:/data: URLs, and arbitrary HTML.
 */
final class BlogBlockSanitizer
{
    public const ALLOWED_TYPES = [
        'paragraph',
        'heading',
        'list',
        'quote',
        'image',
        'gallery',
        'video',
        'cta',
        'separator',
        'table',
        'code',
    ];

    private const BLOCKED_ELEMENTS = [
        'script',
        'style',
        'iframe',
        'object',
        'embed',
        'svg',
        'math',
        'form',
        'input',
        'button',
        'textarea',
        'select',
        'meta',
        'link',
        'base',
    ];

    /**
     * Sanitize an incoming list of raw editor blocks into normalized safe structures.
     *
     * @param  array<int, mixed>  $rawBlocks
     * @return list<array<string, mixed>>
     */
    public static function sanitizeBlocks(array $rawBlocks): array
    {
        $clean = [];

        foreach ($rawBlocks as $block) {
            if (! is_array($block)) {
                continue;
            }

            $type = strtolower(trim((string) ($block['type'] ?? '')));
            if (! in_array($type, self::ALLOWED_TYPES, true)) {
                continue;
            }

            $id = trim((string) ($block['id'] ?? ''));
            if ($id === '' || preg_match('/^[A-Za-z0-9_-]{3,40}$/', $id) !== 1) {
                $id = 'blk_'.Str::lower(Str::random(10));
            }

            $data = is_array($block['data'] ?? null) ? $block['data'] : [];
            $normalized = match ($type) {
                'paragraph' => self::sanitizeParagraph($data),
                'heading' => self::sanitizeHeading($data),
                'list' => self::sanitizeList($data),
                'quote' => self::sanitizeQuote($data),
                'image' => self::sanitizeImage($data),
                'gallery' => self::sanitizeGallery($data),
                'video' => self::sanitizeVideo($data),
                'cta' => self::sanitizeCta($data),
                'separator' => self::sanitizeSeparator($data),
                'table' => self::sanitizeTable($data),
                'code' => self::sanitizeCode($data),
                default => null,
            };

            if ($normalized !== null) {
                $clean[] = [
                    'id' => $id,
                    'type' => $type,
                    'data' => $normalized,
                ];
            }
        }

        return $clean;
    }

    /**
     * Extract clean searchable plain text and estimate reading time from structured blocks.
     *
     * @param  array<int, array<string, mixed>>  $blocks
     * @return array{plain_text: string, reading_time_minutes: int}
     */
    public static function analyze(array $blocks, ?string $title = null, ?string $excerpt = null): array
    {
        $segments = array_filter([
            $title ? trim(strip_tags($title)) : null,
            $excerpt ? trim(strip_tags($excerpt)) : null,
        ]);

        foreach ($blocks as $block) {
            $type = $block['type'] ?? '';
            $data = $block['data'] ?? [];

            switch ($type) {
                case 'paragraph':
                    $segments[] = strip_tags((string) ($data['html'] ?? ''));
                    break;
                case 'heading':
                    $segments[] = (string) ($data['text'] ?? '');
                    break;
                case 'list':
                    foreach ((array) ($data['items'] ?? []) as $item) {
                        $segments[] = strip_tags((string) $item);
                    }
                    break;
                case 'quote':
                    $segments[] = strip_tags((string) ($data['text'] ?? ''));
                    if (! empty($data['citation'])) {
                        $segments[] = (string) $data['citation'];
                    }
                    break;
                case 'image':
                    if (! empty($data['caption'])) {
                        $segments[] = (string) $data['caption'];
                    }
                    break;
                case 'gallery':
                    if (! empty($data['caption'])) {
                        $segments[] = (string) $data['caption'];
                    }
                    break;
                case 'table':
                    foreach ((array) ($data['rows'] ?? []) as $row) {
                        foreach ((array) $row as $cell) {
                            $segments[] = strip_tags((string) $cell);
                        }
                    }
                    break;
                case 'cta':
                    if (! empty($data['label'])) {
                        $segments[] = (string) $data['label'];
                    }
                    break;
                case 'code':
                    if (! empty($data['code'])) {
                        $segments[] = (string) $data['code'];
                    }
                    break;
            }
        }

        $plainText = trim(preg_replace('/\s+/', ' ', implode(' ', $segments)) ?? '');
        $words = $plainText === '' ? 0 : str_word_count($plainText);
        $minutes = max(1, (int) ceil($words / 200));

        return [
            'plain_text' => $plainText,
            'reading_time_minutes' => $minutes,
        ];
    }

    /**
     * Sanitize inline rich formatting HTML down to safe tags:
     * <strong>, <em>, <u>, <a> (validated href), <br>, <code>.
     */
    public static function sanitizeInlineHtml(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        if (! class_exists(DOMDocument::class)) {
            return e(strip_tags($raw));
        }

        $previousErrors = libxml_use_internal_errors(true);
        $dom = new DOMDocument('1.0', 'UTF-8');
        $wrapped = '<!DOCTYPE html><html><body><div id="sibhn-root">'.$raw.'</div></body></html>';
        $dom->loadHTML(mb_convert_encoding($wrapped, 'HTML-ENTITIES', 'UTF-8'), LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        $root = $dom->getElementById('sibhn-root');
        if ($root === null) {
            return e(strip_tags($raw));
        }

        return trim(self::renderSafeChildren($root));
    }

    public static function isSafeUrl(?string $url): bool
    {
        if (! is_string($url)) {
            return false;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || preg_match('/[\x00-\x1F\x7F]/', $trimmed) === 1) {
            return false;
        }

        if (str_starts_with($trimmed, '/') && ! str_starts_with($trimmed, '//')) {
            return true;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));

        return in_array($scheme, ['https', 'http', 'mailto'], true);
    }

    private static function renderSafeChildren(DOMNode $parent): string
    {
        $output = '';

        foreach ($parent->childNodes as $child) {
            if ($child->nodeType === XML_TEXT_NODE) {
                $output .= e($child->nodeValue ?? '');

                continue;
            }

            if (! $child instanceof DOMElement) {
                continue;
            }

            $tag = strtolower($child->tagName);

            if (in_array($tag, self::BLOCKED_ELEMENTS, true)) {
                continue;
            }

            if ($tag === 'br') {
                $output .= '<br>';

                continue;
            }

            $normalizedTag = match ($tag) {
                'b' => 'strong',
                'i' => 'em',
                'strong', 'em', 'u', 'code' => $tag,
                'a' => 'a',
                default => null,
            };

            $inner = self::renderSafeChildren($child);

            if ($normalizedTag === null) {
                $output .= $inner;

                continue;
            }

            if ($normalizedTag === 'a') {
                $href = trim($child->getAttribute('href'));
                if (! self::isSafeUrl($href)) {
                    $output .= $inner;

                    continue;
                }

                $isExternal = preg_match('#^https?://#i', $href) === 1;
                $attrs = 'href="'.e($href).'"';
                if ($isExternal) {
                    $attrs .= ' target="_blank" rel="noopener noreferrer"';
                }

                $output .= "<a {$attrs}>{$inner}</a>";

                continue;
            }

            $output .= "<{$normalizedTag}>{$inner}</{$normalizedTag}>";
        }

        return $output;
    }

    private static function cleanPlainText(?string $value): string
    {
        return trim(strip_tags((string) $value));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeParagraph(array $data): ?array
    {
        $html = self::sanitizeInlineHtml((string) ($data['html'] ?? $data['text'] ?? ''));

        return trim(strip_tags($html)) !== '' ? ['html' => $html] : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeHeading(array $data): ?array
    {
        $level = (int) ($data['level'] ?? 2);
        if (! in_array($level, [2, 3, 4], true)) {
            $level = 2;
        }
        $text = self::cleanPlainText($data['text'] ?? '');

        return $text !== '' ? ['level' => $level, 'text' => $text] : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeList(array $data): ?array
    {
        $style = ($data['style'] ?? 'unordered') === 'ordered' ? 'ordered' : 'unordered';
        $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
        $items = [];

        foreach ($rawItems as $item) {
            $clean = self::sanitizeInlineHtml(is_string($item) ? $item : '');
            if (trim(strip_tags($clean)) !== '') {
                $items[] = $clean;
            }
        }

        return $items !== [] ? ['style' => $style, 'items' => $items] : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeQuote(array $data): ?array
    {
        $text = self::sanitizeInlineHtml((string) ($data['text'] ?? ''));
        $citation = self::cleanPlainText($data['citation'] ?? '');

        if (trim(strip_tags($text)) === '') {
            return null;
        }

        return [
            'text' => $text,
            'citation' => $citation !== '' ? $citation : null,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeImage(array $data): ?array
    {
        $mediaId = ! empty($data['media_id']) ? (int) $data['media_id'] : null;
        if ($mediaId === null || $mediaId <= 0) {
            return null;
        }

        $alignment = (string) ($data['alignment'] ?? 'wide');
        if (! in_array($alignment, ['full', 'wide', 'inset'], true)) {
            $alignment = 'wide';
        }

        return [
            'media_id' => $mediaId,
            'alt' => self::cleanPlainText($data['alt'] ?? ''),
            'caption' => self::cleanPlainText($data['caption'] ?? ''),
            'alignment' => $alignment,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeGallery(array $data): ?array
    {
        $columns = (int) ($data['columns'] ?? 2) === 3 ? 3 : 2;
        $rawItems = is_array($data['items'] ?? null) ? $data['items'] : [];
        $items = [];

        foreach ($rawItems as $item) {
            if (! is_array($item) || empty($item['media_id'])) {
                continue;
            }
            $mediaId = (int) $item['media_id'];
            if ($mediaId <= 0) {
                continue;
            }
            $items[] = [
                'media_id' => $mediaId,
                'alt' => self::cleanPlainText($item['alt'] ?? ''),
                'caption' => self::cleanPlainText($item['caption'] ?? ''),
            ];
        }

        if ($items === []) {
            return null;
        }

        return [
            'columns' => $columns,
            'caption' => self::cleanPlainText($data['caption'] ?? ''),
            'items' => $items,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeVideo(array $data): ?array
    {
        $videoId = ! empty($data['video_id']) ? (int) $data['video_id'] : null;
        $rawUrl = trim((string) ($data['video_url'] ?? ''));
        $parsedUrl = $rawUrl !== '' ? VideoPlatform::parse($rawUrl) : null;

        if (($videoId === null || $videoId <= 0) && $parsedUrl === null) {
            return null;
        }

        return [
            'video_id' => $videoId && $videoId > 0 ? $videoId : null,
            'video_url' => $parsedUrl ? $parsedUrl['source_url'] : '',
            'caption' => self::cleanPlainText($data['caption'] ?? ''),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeCta(array $data): ?array
    {
        $label = self::cleanPlainText($data['label'] ?? '');
        $url = trim((string) ($data['url'] ?? ''));

        if ($label === '' || ! self::isSafeUrl($url)) {
            return null;
        }

        $style = (string) ($data['style'] ?? 'forest');
        if (! in_array($style, ['forest', 'teal', 'gold', 'outline', 'plum'], true)) {
            $style = 'forest';
        }

        return [
            'label' => $label,
            'url' => $url,
            'style' => $style,
            'open_in_new_tab' => (bool) ($data['open_in_new_tab'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function sanitizeSeparator(array $data): array
    {
        $style = ($data['style'] ?? 'rule') === 'gold' ? 'gold' : 'rule';

        return ['style' => $style];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeTable(array $data): ?array
    {
        $rawRows = is_array($data['rows'] ?? null) ? $data['rows'] : [];
        $rows = [];

        foreach ($rawRows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $cells = array_map(
                static fn ($cell): string => self::sanitizeInlineHtml(is_string($cell) ? $cell : ''),
                array_values($row)
            );
            if ($cells !== []) {
                $rows[] = $cells;
            }
        }

        if ($rows === []) {
            return null;
        }

        return [
            'caption' => self::cleanPlainText($data['caption'] ?? ''),
            'has_header' => (bool) ($data['has_header'] ?? true),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>|null
     */
    private static function sanitizeCode(array $data): ?array
    {
        $code = rtrim((string) ($data['code'] ?? ''));
        if ($code === '') {
            return null;
        }

        $lang = preg_replace('/[^a-z0-9_-]/i', '', (string) ($data['language'] ?? 'text')) ?: 'text';

        return [
            'language' => strtolower($lang),
            'code' => $code,
        ];
    }
}
