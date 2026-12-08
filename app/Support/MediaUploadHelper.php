<?php

namespace App\Support;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MediaUploadHelper
{
    /**
     * Validate an uploaded raster image file beyond extension checks and store it safely.
     */
    public static function storeImage(
        UploadedFile $file,
        string $altText,
        ?string $title = null,
        ?string $caption = null,
        ?int $uploadedBy = null
    ): Media {
        $realPath = $file->getRealPath();
        $dimensions = $realPath !== false ? @getimagesize($realPath) : false;

        if ($dimensions === false) {
            throw ValidationException::withMessages([
                'image_upload' => 'The uploaded file could not be verified as a valid image.',
            ]);
        }

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $extension = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension());
        if (! in_array($extension, $allowedExtensions, true)) {
            throw ValidationException::withMessages([
                'image_upload' => 'Only JPG, PNG, and WebP images are permitted.',
            ]);
        }

        $safeFilename = Str::uuid()->toString().'.'.$extension;
        $storedPath = $file->storeAs('media', $safeFilename, 'public');

        if ($storedPath === false) {
            throw ValidationException::withMessages([
                'image_upload' => 'Unable to store the uploaded image.',
            ]);
        }

        $cleanTitle = trim((string) ($title ?: pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME)));

        return Media::query()->create([
            'title' => $cleanTitle !== '' ? Str::limit($cleanTitle, 120, '') : 'Uploaded Image',
            'disk' => 'public',
            'path' => $storedPath,
            'filename' => $safeFilename,
            'mime_type' => $file->getMimeType() ?: ($dimensions['mime'] ?? 'image/jpeg'),
            'size_bytes' => (int) $file->getSize(),
            'width' => (int) $dimensions[0],
            'height' => (int) $dimensions[1],
            'alt_text' => trim($altText),
            'caption' => $caption !== null && trim($caption) !== '' ? trim($caption) : null,
            'is_placeholder' => false,
            'uploaded_by' => $uploadedBy,
        ]);
    }
}
