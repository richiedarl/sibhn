<?php

namespace App\Support;

/**
 * Google Drive specific wrapper backed by VideoPlatform for backward compatibility.
 */
final class GoogleDriveVideo
{
    public static function extractFileId(?string $url): ?string
    {
        $parsed = VideoPlatform::parse($url);

        if ($parsed === null || $parsed['provider'] !== VideoPlatform::PROVIDER_GOOGLE_DRIVE) {
            return null;
        }

        return $parsed['id'];
    }

    public static function isValidUrl(?string $url): bool
    {
        return self::extractFileId($url) !== null;
    }

    public static function embedUrl(string $fileId): string
    {
        return VideoPlatform::embedUrl(VideoPlatform::PROVIDER_GOOGLE_DRIVE, $fileId);
    }

    public static function watchUrl(string $fileId): string
    {
        return VideoPlatform::watchUrl(VideoPlatform::PROVIDER_GOOGLE_DRIVE, $fileId);
    }
}
