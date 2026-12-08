<?php

namespace App\Support;

/**
 * Unified, server-authoritative parser and URL builder for supported video platforms
 * (YouTube and Google Drive). Rejects unapproved hosts, non-HTTPS URLs, and raw HTML.
 */
final class VideoPlatform
{
    public const PROVIDER_YOUTUBE = 'youtube';

    public const PROVIDER_GOOGLE_DRIVE = 'google_drive';

    public const PROVIDER_UPLOAD = 'upload';

    private const YOUTUBE_HOSTS = [
        'youtube.com',
        'www.youtube.com',
        'm.youtube.com',
        'youtu.be',
        'www.youtu.be',
        'youtube-nocookie.com',
        'www.youtube-nocookie.com',
    ];

    private const GOOGLE_DRIVE_HOSTS = [
        'drive.google.com',
        'docs.google.com',
    ];

    private const YOUTUBE_ID_PATTERN = '/^[A-Za-z0-9_-]{11}$/';

    private const DRIVE_ID_PATTERN = '/^[A-Za-z0-9_-]{10,120}$/';

    /**
     * Parse an HTTPS video sharing URL and detect its platform + validated video ID.
     *
     * @return array{provider: string, id: string, source_url: string}|null
     */
    public static function parse(?string $url): ?array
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

        if ($scheme !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        if (in_array($host, self::YOUTUBE_HOSTS, true)) {
            $id = self::extractYouTubeId($host, $parts);

            return $id !== null ? [
                'provider' => self::PROVIDER_YOUTUBE,
                'id' => $id,
                'source_url' => $trimmed,
            ] : null;
        }

        if (in_array($host, self::GOOGLE_DRIVE_HOSTS, true)) {
            $id = self::extractGoogleDriveId($parts);

            return $id !== null ? [
                'provider' => self::PROVIDER_GOOGLE_DRIVE,
                'id' => $id,
                'source_url' => $trimmed,
            ] : null;
        }

        return null;
    }

    public static function isSupportedUrl(?string $url): bool
    {
        return self::parse($url) !== null;
    }

    public static function embedUrl(string $provider, string $id): string
    {
        $cleanId = trim($id);

        if ($provider === self::PROVIDER_YOUTUBE) {
            if (preg_match(self::YOUTUBE_ID_PATTERN, $cleanId) !== 1) {
                throw new \InvalidArgumentException('Invalid YouTube video ID.');
            }

            return "https://www.youtube.com/embed/{$cleanId}?rel=0";
        }

        if ($provider === self::PROVIDER_GOOGLE_DRIVE) {
            if (preg_match(self::DRIVE_ID_PATTERN, $cleanId) !== 1) {
                throw new \InvalidArgumentException('Invalid Google Drive file ID.');
            }

            return "https://drive.google.com/file/d/{$cleanId}/preview";
        }

        throw new \InvalidArgumentException('Unsupported video provider.');
    }

    public static function watchUrl(string $provider, string $id): string
    {
        $cleanId = trim($id);

        if ($provider === self::PROVIDER_YOUTUBE) {
            if (preg_match(self::YOUTUBE_ID_PATTERN, $cleanId) !== 1) {
                throw new \InvalidArgumentException('Invalid YouTube video ID.');
            }

            return "https://www.youtube.com/watch?v={$cleanId}";
        }

        if ($provider === self::PROVIDER_GOOGLE_DRIVE) {
            if (preg_match(self::DRIVE_ID_PATTERN, $cleanId) !== 1) {
                throw new \InvalidArgumentException('Invalid Google Drive file ID.');
            }

            return "https://drive.google.com/file/d/{$cleanId}/view";
        }

        throw new \InvalidArgumentException('Unsupported video provider.');
    }

    public static function defaultThumbnailUrl(string $provider, string $id): ?string
    {
        if ($provider === self::PROVIDER_YOUTUBE && preg_match(self::YOUTUBE_ID_PATTERN, trim($id)) === 1) {
            return 'https://i.ytimg.com/vi/'.trim($id).'/hqdefault.jpg';
        }

        return null;
    }

    public static function providerLabel(string $provider): string
    {
        return match ($provider) {
            self::PROVIDER_YOUTUBE => 'YouTube',
            self::PROVIDER_GOOGLE_DRIVE => 'Google Drive',
            self::PROVIDER_UPLOAD => 'Uploaded Video',
            default => ucfirst(str_replace('_', ' ', $provider)),
        };
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private static function extractYouTubeId(string $host, array $parts): ?string
    {
        $path = trim((string) ($parts['path'] ?? ''), '/');

        // youtu.be/{VIDEO_ID}
        if (in_array($host, ['youtu.be', 'www.youtu.be'], true)) {
            $segment = explode('/', $path)[0] ?? '';

            return preg_match(self::YOUTUBE_ID_PATTERN, $segment) === 1 ? $segment : null;
        }

        // /watch?v={VIDEO_ID}
        if ($path === 'watch' && isset($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
            $v = $queryParams['v'] ?? null;

            return is_string($v) && preg_match(self::YOUTUBE_ID_PATTERN, trim($v)) === 1 ? trim($v) : null;
        }

        // /embed/{VIDEO_ID} or /shorts/{VIDEO_ID}
        if (preg_match('#^(?:embed|shorts)/([A-Za-z0-9_-]{11})(?:/.*)?$#', $path, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * @param  array<string, mixed>  $parts
     */
    private static function extractGoogleDriveId(array $parts): ?string
    {
        $path = (string) ($parts['path'] ?? '');

        if (str_contains($path, '/folders/')) {
            return null;
        }

        if (preg_match('#^/(?:u/\d+/)?file/d/([A-Za-z0-9_-]{10,120})(?:/(?:view|preview|edit)?)?$#', $path, $matches)) {
            return preg_match(self::DRIVE_ID_PATTERN, $matches[1]) === 1 ? $matches[1] : null;
        }

        if (in_array($path, ['/open', '/uc'], true) && isset($parts['query'])) {
            parse_str((string) $parts['query'], $queryParams);
            $id = $queryParams['id'] ?? null;

            return is_string($id) && preg_match(self::DRIVE_ID_PATTERN, trim($id)) === 1 ? trim($id) : null;
        }

        return null;
    }
}
