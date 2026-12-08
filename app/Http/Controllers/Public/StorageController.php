<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Shared-hosting safe fallback for /storage/{path} when Apache cannot follow a
 * symlink/junction in public/storage (for example on Windows-to-Linux uploads or
 * hosts with Options +FollowSymLinks disabled).
 */
class StorageController extends Controller
{
    public function __invoke(string $path): BinaryFileResponse
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if ($normalized === ''
            || str_contains($normalized, "\0")
            || str_contains($normalized, '..')
            || preg_match('/(^|\/)\./', $normalized) === 1
        ) {
            abort(404);
        }

        $ext = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (in_array($ext, ['php', 'phtml', 'phar', 'pl', 'py', 'sh', 'cgi', 'exe'], true)) {
            abort(404);
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($normalized)) {
            abort(404);
        }

        $rootReal = realpath($disk->path(''));
        $fileReal = realpath($disk->path($normalized));

        if ($rootReal === false || $fileReal === false || ! is_file($fileReal)) {
            abort(404);
        }

        $rootPrefix = rtrim($rootReal, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
        if (! str_starts_with($fileReal, $rootPrefix)) {
            abort(404);
        }

        return response()->file($fileReal, [
            'Cache-Control' => 'public, max-age=2592000',
        ]);
    }
}
