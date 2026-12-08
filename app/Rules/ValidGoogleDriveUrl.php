<?php

namespace App\Rules;

use App\Support\GoogleDriveVideo;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidGoogleDriveUrl implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Please enter a valid Google Drive video link.');

            return;
        }

        $trimmed = trim($value);
        $parts = parse_url($trimmed);

        if (is_array($parts) && isset($parts['path']) && str_contains((string) $parts['path'], '/folders/')) {
            $fail('Please provide a direct Google Drive video file link rather than a folder link.');

            return;
        }

        if (! GoogleDriveVideo::isValidUrl($trimmed)) {
            $fail('Please enter a valid HTTPS Google Drive file sharing link (for example: https://drive.google.com/file/d/FILE_ID/view?usp=sharing).');
        }
    }
}
