<?php

namespace App\Support;

/**
 * Parses public Google Drive folder sharing links and SSR HTML responses
 * to extract validated image and video file descriptors without requiring external API keys.
 */
final class GoogleDriveFolderParser
{
    private const DRIVE_HOSTS = [
        'drive.google.com',
        'docs.google.com',
    ];

    private const FOLDER_ID_PATTERN = '/^[A-Za-z0-9_-]{10,120}$/';

    private const IMAGE_EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'heic', 'heif'];

    private const VIDEO_EXTENSIONS = ['mp4', 'mov', 'm4v', 'webm', 'avi', '3gp'];

    /**
     * Validate and extract the Google Drive folder ID + canonical folder URL.
     *
     * @return array{id: string, canonical_url: string}|null
     */
    public static function parseFolderUrl(?string $url): ?array
    {
        if ($url === null) {
            return null;
        }

        $trimmed = trim($url);
        if ($trimmed === '' || str_contains($trimmed, '<') || str_contains($trimmed, '>')) {
            return null;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            return null;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if ($scheme !== 'https' || ! in_array($host, self::DRIVE_HOSTS, true) || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $id = null;
        if (preg_match('#^/(?:drive/(?:u/\d+/)?)?folders/([A-Za-z0-9_-]{10,120})(?:/.*)?$#', $path, $matches)) {
            $id = $matches[1];
        } elseif ($path === '/open' && isset($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
            $candidate = $queryParams['id'] ?? null;
            if (is_string($candidate) && preg_match(self::FOLDER_ID_PATTERN, trim($candidate)) === 1) {
                $id = trim($candidate);
            }
        }

        if ($id === null || preg_match(self::FOLDER_ID_PATTERN, $id) !== 1) {
            return null;
        }

        return [
            'id' => $id,
            'canonical_url' => "https://drive.google.com/drive/folders/{$id}",
        ];
    }

    /**
     * Extract unique media items from a public Google Drive folder HTML document.
     *
     * @return array<int, array{
     *     drive_file_id: string,
     *     original_filename: string,
     *     media_type: string,
     *     title: string,
     *     thumb_url: string,
     *     zoom_url: string,
     *     embed_url: string,
     *     external_url: string
     * }>
     */
    public static function parseFolderHtml(string $html, ?string $folderLabel = null): array
    {
        if (trim($html) === '') {
            return [];
        }

        $matches = [];
        preg_match_all('/data-id="([A-Za-z0-9_-]{15,80})"[^>]*>.*?aria-label="([^"]+)"/s', $html, $matches, PREG_SET_ORDER);

        $seenIds = [];
        $seenFilenames = [];
        $items = [];
        $counter = 1;

        foreach ($matches as $match) {
            $fileId = trim($match[1]);
            $rawLabel = html_entity_decode($match[2], ENT_QUOTES | ENT_HTML5, 'UTF-8');

            if ($fileId === '' || isset($seenIds[$fileId])) {
                continue;
            }
            $seenIds[$fileId] = true;

            $cleanedName = self::cleanAriaFilename($rawLabel);
            if ($cleanedName === '') {
                continue;
            }

            // Skip folder-uploaded duplicate filename clones if Drive lists identical filename twice
            $dedupeKey = strtolower($cleanedName);
            if (isset($seenFilenames[$dedupeKey])) {
                continue;
            }

            $mediaType = self::detectMediaType($cleanedName, $rawLabel);
            if ($mediaType === null) {
                continue;
            }

            $seenFilenames[$dedupeKey] = true;

            $items[] = [
                'drive_file_id' => $fileId,
                'original_filename' => $cleanedName,
                'media_type' => $mediaType,
                'title' => self::humanTitle($cleanedName, $mediaType, $counter++, $folderLabel),
                'thumb_url' => "https://drive.google.com/thumbnail?id={$fileId}&sz=w900",
                'zoom_url' => "https://drive.google.com/thumbnail?id={$fileId}&sz=w2000",
                'embed_url' => "https://drive.google.com/file/d/{$fileId}/preview",
                'external_url' => "https://drive.google.com/file/d/{$fileId}/view",
            ];
        }

        return $items;
    }

    private static function cleanAriaFilename(string $rawLabel): string
    {
        $label = trim($rawLabel);
        $label = preg_replace('/\s+(?:Image|Video)(?:\s+Shared)?$/i', '', $label) ?? $label;
        $label = trim(basename(str_replace('\\', '/', $label)));

        return $label;
    }

    private static function detectMediaType(string $filename, string $rawLabel): ?string
    {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (in_array($ext, self::VIDEO_EXTENSIONS, true)) {
            return 'video';
        }
        if (in_array($ext, self::IMAGE_EXTENSIONS, true)) {
            return 'image';
        }

        $lower = strtolower($rawLabel);
        if (str_contains($lower, 'video')) {
            return 'video';
        }
        if (str_contains($lower, 'image')) {
            return 'image';
        }

        return null;
    }

    private static function humanTitle(string $filename, string $mediaType, int $index, ?string $folderLabel): string
    {
        $prefix = $folderLabel ?: 'SIBHN Outreach';
        $kind = $mediaType === 'video' ? 'Field Video' : 'Field Photo';
        $stem = trim(pathinfo($filename, PATHINFO_FILENAME));

        if ($stem !== '' && preg_match('/^(IMG|VID|filtered|DCIM|[\dA-F]{8}-)/i', $stem) !== 1 && strlen($stem) > 4) {
            return ucwords(str_replace(['_', '-'], ' ', $stem));
        }

        return "{$prefix} — {$kind} ".str_pad((string) $index, 2, '0', STR_PAD_LEFT);
    }
}
