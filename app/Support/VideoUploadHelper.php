<?php

namespace App\Support;

use App\Models\Video;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class VideoUploadHelper
{
    private const MIME_TO_EXTENSIONS = [
        'video/mp4' => ['mp4'],
        'video/webm' => ['webm'],
        'video/quicktime' => ['mov'],
    ];

    /**
     * Validate and store an uploaded video file safely on the configured public disk.
     *
     * @return array{disk: string, path: string, original_filename: string, mime_type: string, file_size: int}
     */
    public static function storeVideo(UploadedFile $file): array
    {
        $limits = self::limitSummary();

        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'video_upload' => self::uploadErrorMessage($file->getError(), $limits),
            ]);
        }

        $fileSize = (int) $file->getSize();
        if ($fileSize <= 0) {
            throw ValidationException::withMessages([
                'video_upload' => 'The selected video file is empty or unreadable.',
            ]);
        }

        if ($fileSize > $limits['max_bytes']) {
            throw ValidationException::withMessages([
                'video_upload' => sprintf(
                    'This video (%s) exceeds the maximum allowed upload size of %s (server PHP upload limit: %s).',
                    self::formatBytes($fileSize),
                    $limits['formatted_limit'],
                    $limits['php_upload_raw'] ?: 'unknown'
                ),
            ]);
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_readable($realPath)) {
            throw ValidationException::withMessages([
                'video_upload' => 'The uploaded video temporary file could not be read.',
            ]);
        }

        $clientExtension = strtolower($file->getClientOriginalExtension());
        $allowedExtensions = config('sibhn.video_upload.allowed_extensions', ['mp4', 'webm', 'mov']);

        if (! in_array($clientExtension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'video_upload' => 'Unsupported video format. Please upload an MP4, WebM, or MOV video file.',
            ]);
        }

        $detectedMime = self::detectMimeType($realPath, $file);
        $allowedMimes = config('sibhn.video_upload.allowed_mime_types', array_keys(self::MIME_TO_EXTENSIONS));

        if (! in_array($detectedMime, $allowedMimes, true) || ! self::hasValidVideoHeader($realPath, $file, $detectedMime)) {
            throw ValidationException::withMessages([
                'video_upload' => 'The selected file failed security and format verification. Please upload a valid MP4, WebM, or MOV video.',
            ]);
        }

        $matchingExtensions = self::MIME_TO_EXTENSIONS[$detectedMime] ?? [$clientExtension];
        $safeExtension = in_array($clientExtension, $matchingExtensions, true)
            ? $clientExtension
            : $matchingExtensions[0];

        $disk = (string) config('sibhn.video_upload.disk', 'public');
        $directory = trim((string) config('sibhn.video_upload.directory', 'videos'), '/');
        $safeFilename = Str::uuid()->toString().'.'.$safeExtension;
        $storedPath = $file->storeAs($directory, $safeFilename, $disk);

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'video_upload' => 'Unable to store the uploaded video on the server. Please try again.',
            ]);
        }

        $cleanOriginal = self::sanitizeOriginalFilename($file->getClientOriginalName(), $safeExtension);

        return [
            'disk' => $disk,
            'path' => $storedPath,
            'original_filename' => $cleanOriginal,
            'mime_type' => $detectedMime,
            'file_size' => $fileSize,
        ];
    }

    /**
     * Safely remove an owned video file from storage only if no other video record references it.
     */
    public static function deleteFileIfUnreferenced(?string $disk, ?string $path, ?int $ignoreVideoId = null): bool
    {
        if (! is_string($path) || trim($path) === '') {
            return false;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');
        $directory = trim((string) config('sibhn.video_upload.directory', 'videos'), '/');

        if (! str_starts_with($normalized, $directory.'/') || str_contains($normalized, '..')) {
            return false;
        }

        $stillReferenced = Video::withTrashed()
            ->where('uploaded_video_path', $path)
            ->when($ignoreVideoId !== null, fn ($q) => $q->where('id', '!=', $ignoreVideoId))
            ->exists();

        if ($stillReferenced) {
            return false;
        }

        $targetDisk = $disk ?: (string) config('sibhn.video_upload.disk', 'public');

        if (! Storage::disk($targetDisk)->exists($path)) {
            return false;
        }

        return Storage::disk($targetDisk)->delete($path);
    }

    /**
     * Compute effective upload limits combining SIBHN configuration and PHP runtime settings.
     *
     * @return array{
     *     max_mb: int,
     *     max_bytes: int,
     *     max_kb: int,
     *     config_max_mb: int,
     *     php_upload_max_bytes: int,
     *     php_post_max_bytes: int,
     *     php_upload_raw: string,
     *     php_post_raw: string,
     *     php_is_restrictive: bool,
     *     formatted_limit: string,
     * }
     */
    public static function limitSummary(): array
    {
        $configMaxMb = max(1, (int) config('sibhn.video_upload.max_mb', 50));
        $configMaxBytes = $configMaxMb * 1024 * 1024;

        $phpUploadRaw = (string) ini_get('upload_max_filesize');
        $phpPostRaw = (string) ini_get('post_max_size');
        $phpUploadBytes = self::parseIniSize($phpUploadRaw);
        $phpPostBytes = self::parseIniSize($phpPostRaw);

        $candidates = [$configMaxBytes];
        if ($phpUploadBytes > 0) {
            $candidates[] = $phpUploadBytes;
        }
        if ($phpPostBytes > 0) {
            $candidates[] = $phpPostBytes;
        }

        $effectiveBytes = min($candidates);
        $effectiveMb = max(1, (int) floor($effectiveBytes / (1024 * 1024)));

        return [
            'max_mb' => $effectiveMb,
            'max_bytes' => $effectiveBytes,
            'max_kb' => (int) floor($effectiveBytes / 1024),
            'config_max_mb' => $configMaxMb,
            'php_upload_max_bytes' => $phpUploadBytes,
            'php_post_max_bytes' => $phpPostBytes,
            'php_upload_raw' => $phpUploadRaw,
            'php_post_raw' => $phpPostRaw,
            'php_is_restrictive' => $effectiveBytes < $configMaxBytes,
            'formatted_limit' => self::formatBytes($effectiveBytes),
        ];
    }

    public static function formatBytes(?int $bytes): string
    {
        if ($bytes === null || $bytes <= 0) {
            return '0 B';
        }

        if ($bytes >= 1048576) {
            $mb = $bytes / 1048576;

            return ($mb >= 10 ? number_format($mb, 0) : number_format($mb, 1)).' MB';
        }

        if ($bytes >= 1024) {
            return round($bytes / 1024).' KB';
        }

        return $bytes.' B';
    }

    private static function detectMimeType(string $realPath, UploadedFile $file): string
    {
        if (class_exists(\finfo::class)) {
            $finfo = new \finfo(FILEINFO_MIME_TYPE);
            $detected = @$finfo->file($realPath);
            if (is_string($detected) && $detected !== '') {
                return strtolower(trim($detected));
            }

            $sample = self::readHeaderSample($realPath, $file, 4096);
            if ($sample !== '') {
                $fromBuffer = @$finfo->buffer($sample);
                if (is_string($fromBuffer) && $fromBuffer !== '') {
                    return strtolower(trim($fromBuffer));
                }
            }
        }

        return strtolower((string) $file->getMimeType());
    }

    /**
     * Verify binary container signatures (ISO BMFF `ftyp` for MP4/MOV, EBML for WebM)
     * and reject executable or script payloads disguised with video extensions.
     */
    private static function hasValidVideoHeader(string $realPath, UploadedFile $file, string $mime): bool
    {
        $header = self::readHeaderSample($realPath, $file, 64);

        if (strlen($header) < 12) {
            return false;
        }

        $trimmedStart = ltrim($header);
        $blockedPrefixes = ['<?php', '<?=', '<script', '<html', '<!doctype', 'MZ', "\x7FELF", '#!', "PK\x03\x04"];
        foreach ($blockedPrefixes as $prefix) {
            if (stripos($trimmedStart, $prefix) === 0 || str_starts_with($header, $prefix)) {
                return false;
            }
        }

        if (in_array($mime, ['video/mp4', 'video/quicktime'], true)) {
            // ISO Base Media File Format starts with 4-byte box size followed by 'ftyp'.
            return substr($header, 4, 4) === 'ftyp';
        }

        if ($mime === 'video/webm') {
            // Matroska / WebM EBML header magic bytes.
            return str_starts_with($header, "\x1A\x45\xDF\xA3");
        }

        return false;
    }

    private static function readHeaderSample(string $realPath, UploadedFile $file, int $bytes): string
    {
        $handle = @fopen($realPath, 'rb');
        if ($handle !== false) {
            $chunk = fread($handle, $bytes);
            fclose($handle);
            if (is_string($chunk) && $chunk !== '') {
                return $chunk;
            }
        }

        try {
            return substr($file->getContent(), 0, $bytes);
        } catch (\Throwable) {
            return '';
        }
    }

    private static function sanitizeOriginalFilename(string $originalName, string $fallbackExtension): string
    {
        $base = pathinfo(basename(str_replace('\\', '/', $originalName)), PATHINFO_FILENAME);
        $clean = preg_replace('/[^A-Za-z0-9._ -]+/', '-', $base) ?? 'video';
        $clean = trim($clean, ' .-');
        if ($clean === '') {
            $clean = 'sibhn-video';
        }

        return Str::limit($clean, 180, '').'.'.$fallbackExtension;
    }

    private static function parseIniSize(string $value): int
    {
        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-1' || $trimmed === '0') {
            return 0;
        }

        $unit = strtolower(substr($trimmed, -1));
        $number = (float) $trimmed;

        return match ($unit) {
            'g' => (int) ($number * 1024 * 1024 * 1024),
            'm' => (int) ($number * 1024 * 1024),
            'k' => (int) ($number * 1024),
            default => (int) $number,
        };
    }

    /**
     * @param  array<string, mixed>  $limits
     */
    private static function uploadErrorMessage(int $errorCode, array $limits): string
    {
        return match ($errorCode) {
            UPLOAD_ERR_INI_SIZE => sprintf(
                'The video exceeds the PHP server upload_max_filesize limit (%s). Please compress the file or use a YouTube/Google Drive link.',
                $limits['php_upload_raw'] ?: 'configured limit'
            ),
            UPLOAD_ERR_FORM_SIZE => sprintf(
                'The video exceeds the maximum allowed upload size of %s.',
                $limits['formatted_limit']
            ),
            UPLOAD_ERR_PARTIAL => 'The video upload was interrupted before completing. Please try again.',
            UPLOAD_ERR_NO_FILE => 'Please choose a video file to upload.',
            default => 'The video could not be uploaded due to a server transfer error.',
        };
    }
}
