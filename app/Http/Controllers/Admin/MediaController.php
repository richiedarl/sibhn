<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\MediaUploadHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MediaController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Media::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = Media::query()->with('uploader');

        if ($filter === 'uploaded') {
            $query->where('is_placeholder', false);
        } elseif ($filter === 'placeholders') {
            $query->where('is_placeholder', true);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('alt_text', 'like', "%{$search}%")
                    ->orWhere('filename', 'like', "%{$search}%");
            });
        }

        $mediaItems = $query->latest()->paginate(16)->withQueryString();

        return view('admin.media.index', [
            'mediaItems' => $mediaItems,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Media::class);

        $validated = $request->validate([
            'image_upload' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'title' => ['nullable', 'string', 'max:120'],
            'alt_text' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ], [
            'image_upload.required' => 'Please select a JPG, PNG, or WebP image file to upload.',
            'image_upload.max' => 'Uploaded images must not exceed 4 MB.',
            'alt_text.required' => 'Please provide descriptive alt text for accessibility.',
        ]);

        $media = MediaUploadHelper::storeImage(
            $request->file('image_upload'),
            $validated['alt_text'],
            ($validated['title'] ?? null) ?: null,
            ($validated['caption'] ?? null) ?: null,
            $request->user()?->id
        );

        return redirect()
            ->route('admin.media.index')
            ->with('status', "Image \"{$media->title}\" uploaded to the Media Library.");
    }

    public function update(Request $request, Media $medium): RedirectResponse
    {
        Gate::authorize('update', $medium);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'alt_text' => ['required', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $medium->update([
            'title' => $validated['title'],
            'alt_text' => $validated['alt_text'],
            'caption' => ($validated['caption'] ?? null) ?: null,
        ]);

        return back()->with('status', "Metadata updated for \"{$medium->title}\".");
    }

    public function destroy(Media $medium): RedirectResponse
    {
        Gate::authorize('delete', $medium);

        if ($medium->is_placeholder) {
            return back()->withErrors([
                'media' => 'Representative placeholder visuals cannot be deleted while seeded in the library. Upload authentic photographs and reassign content first.',
            ]);
        }

        $usageCount = $medium->usageCount();
        if ($usageCount > 0) {
            return back()->withErrors([
                'media' => "Cannot delete \"{$medium->title}\" because it is currently assigned to {$usageCount} CMS item(s).",
            ]);
        }

        if ($medium->disk === 'public' && Storage::disk('public')->exists($medium->path)) {
            Storage::disk('public')->delete($medium->path);
        }

        $title = $medium->title;
        $medium->delete();

        return redirect()
            ->route('admin.media.index')
            ->with('status', "Image \"{$title}\" removed from the Media Library.");
    }
}
