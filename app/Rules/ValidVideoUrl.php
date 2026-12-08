<?php

namespace App\Rules;

use App\Support\VideoPlatform;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidVideoUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Please enter a valid video URL.');

            return;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            $fail('Please enter a valid video URL.');

            return;
        }

        $parts = parse_url($trimmed);
        if (! is_array($parts)) {
            $fail('Please enter a valid HTTPS YouTube or Google Drive video URL.');

            return;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = (string) ($parts['path'] ?? '');

        if ($scheme !== 'https') {
            $fail('Video links must use HTTPS (for example https://www.youtube.com/watch?v=... or https://drive.google.com/file/d/.../view).');

            return;
        }

        if (str_contains($path, '/folders/')) {
            $fail('Google Drive folder links are not supported. Please provide a link to a specific video file.');

            return;
        }

        if (VideoPlatform::isSupportedUrl($trimmed)) {
            return;
        }

        if (in_array($host, ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be', 'www.youtu.be', 'youtube-nocookie.com', 'www.youtube-nocookie.com'], true)) {
            $fail('This YouTube URL format is not supported or is missing a valid video ID. Supported formats: watch?v=..., youtu.be/..., /embed/..., and /shorts/...');

            return;
        }

        if (in_array($host, ['drive.google.com', 'docs.google.com'], true)) {
            $fail('This Google Drive URL format is not supported or is missing a file ID. Use https://drive.google.com/file/d/FILE_ID/view or https://drive.google.com/open?id=FILE_ID.');

            return;
        }

        $fail('This link is not from a supported video platform. Use a YouTube or Google Drive file link, or switch to Upload Video From Device.');
    }
}
