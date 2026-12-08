<?php

namespace App\Services;

use App\Models\GalleryFolder;
use App\Models\GalleryItem;
use App\Support\GoogleDriveFolderParser;
use Illuminate\Support\Facades\Http;

class GallerySyncService
{
    /**
     * Fetch a public Google Drive folder URL and upsert its image/video entries.
     *
     * @return array{ok: bool, message: string, added: int, total: int}
     */
    public function syncFolder(GalleryFolder $folder): array
    {
        if (empty($folder->google_drive_folder_url)) {
            return [
                'ok' => false,
                'message' => 'No Google Drive folder URL configured for this gallery.',
                'added' => 0,
                'total' => $folder->items()->count(),
            ];
        }

        $parsed = GoogleDriveFolderParser::parseFolderUrl($folder->google_drive_folder_url);
        if ($parsed === null) {
            $folder->forceFill([
                'last_synced_at' => now(),
                'last_sync_status' => 'Invalid Google Drive folder URL.',
            ])->save();

            return [
                'ok' => false,
                'message' => 'The supplied Google Drive folder link is not valid.',
                'added' => 0,
                'total' => $folder->items()->count(),
            ];
        }

        $folder->google_drive_folder_id = $parsed['id'];

        try {
            $response = Http::timeout(20)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
                    'Accept-Language' => 'en-US,en;q=0.9',
                ])
                ->get($parsed['canonical_url']);

            if (! $response->successful()) {
                $statusMsg = "Google Drive returned HTTP {$response->status()}. Make sure the folder link is set to 'Anyone with the link can view'.";
                $folder->forceFill([
                    'last_synced_at' => now(),
                    'last_sync_status' => $statusMsg,
                ])->save();

                return [
                    'ok' => false,
                    'message' => $statusMsg,
                    'added' => 0,
                    'total' => $folder->items()->count(),
                ];
            }

            $items = GoogleDriveFolderParser::parseFolderHtml($response->body(), $folder->name);
            if ($items === []) {
                $emptyMsg = 'Connected to folder URL, but no publicly visible images or videos were detected. Confirm Drive sharing permissions allow public viewing.';
                $folder->forceFill([
                    'last_synced_at' => now(),
                    'last_sync_status' => $emptyMsg,
                ])->save();

                return [
                    'ok' => false,
                    'message' => $emptyMsg,
                    'added' => 0,
                    'total' => $folder->items()->count(),
                ];
            }

            return $this->upsertParsedItems($folder, $items);
        } catch (\Throwable $e) {
            $errMsg = 'Could not reach Google Drive right now: '.$e->getMessage();
            $folder->forceFill([
                'last_synced_at' => now(),
                'last_sync_status' => mb_strimwidth($errMsg, 0, 240, '...'),
            ])->save();

            return [
                'ok' => false,
                'message' => $errMsg,
                'added' => 0,
                'total' => $folder->items()->count(),
            ];
        }
    }

    /**
     * Upsert pre-parsed items cleanly without overwriting existing local cached paths or curation flags.
     *
     * @param  array<int, array<string, mixed>>  $items
     * @return array{ok: bool, message: string, added: int, total: int}
     */
    public function upsertParsedItems(GalleryFolder $folder, array $items): array
    {
        $added = 0;
        $maxSort = (int) $folder->items()->max('sort_order');

        foreach ($items as $index => $entry) {
            $driveId = (string) ($entry['drive_file_id'] ?? '');
            if ($driveId === '') {
                continue;
            }

            $existing = $folder->items()
                ->where(function ($query) use ($driveId, $entry): void {
                    $query->where('drive_file_id', $driveId);
                    if (! empty($entry['original_filename'])) {
                        $query->orWhere('original_filename', $entry['original_filename']);
                    }
                })
                ->first();

            if ($existing !== null) {
                $existing->fill([
                    'drive_file_id' => $existing->drive_file_id ?: $driveId,
                    'thumb_url' => $existing->thumb_url ?: ($entry['thumb_url'] ?? null),
                    'zoom_url' => $existing->zoom_url ?: ($entry['zoom_url'] ?? null),
                    'embed_url' => $existing->embed_url ?: ($entry['embed_url'] ?? null),
                    'external_url' => $existing->external_url ?: ($entry['external_url'] ?? null),
                ])->save();

                continue;
            }

            GalleryItem::query()->create([
                'gallery_folder_id' => $folder->id,
                'title' => (string) $entry['title'],
                'original_filename' => $entry['original_filename'] ?? null,
                'caption' => $folder->location ? "{$entry['title']} · {$folder->location}" : null,
                'media_type' => $entry['media_type'],
                'source_type' => GalleryItem::SOURCE_GOOGLE_DRIVE,
                'drive_file_id' => $driveId,
                'thumb_url' => $entry['thumb_url'] ?? null,
                'zoom_url' => $entry['zoom_url'] ?? null,
                'embed_url' => $entry['embed_url'] ?? null,
                'external_url' => $entry['external_url'] ?? null,
                'is_visible' => true,
                'is_featured' => false,
                'sort_order' => $maxSort + $index + 1,
            ]);
            $added++;
        }

        $total = $folder->items()->count();
        $message = "Synced {$total} items from Google Drive ({$added} new added).";

        $folder->forceFill([
            'last_synced_at' => now(),
            'last_sync_status' => $message,
        ])->save();

        return [
            'ok' => true,
            'message' => $message,
            'added' => $added,
            'total' => $total,
        ];
    }
}
