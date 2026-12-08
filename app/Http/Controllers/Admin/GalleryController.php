<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryFolder;
use App\Models\GalleryItem;
use App\Models\Programme;
use App\Models\Story;
use App\Services\GallerySyncService;
use App\Support\GoogleDriveFolderParser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', GalleryFolder::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = GalleryFolder::query()
            ->with(['programme', 'story'])
            ->withCount([
                'items as total_items_count',
                'items as photos_count' => static fn ($q) => $q->where('media_type', GalleryItem::TYPE_IMAGE)->where('is_visible', true),
                'items as videos_count' => static fn ($q) => $q->where('media_type', GalleryItem::TYPE_VIDEO)->where('is_visible', true),
            ]);

        if ($filter === 'archived') {
            $query->onlyTrashed();
        } elseif ($filter === 'published') {
            $query->where('is_published', true);
        } elseif ($filter === 'draft') {
            $query->where('is_published', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('google_drive_folder_id', 'like', "%{$search}%");
            });
        }

        return view('admin.galleries.index', [
            'folders' => $query->ordered()->paginate(15)->withQueryString(),
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', GalleryFolder::class);

        return view('admin.galleries.form', [
            'folder' => new GalleryFolder([
                'source_type' => GalleryFolder::SOURCE_GOOGLE_DRIVE,
                'is_published' => true,
                'show_on_impact' => true,
                'show_on_stories' => true,
            ]),
            'programmes' => Programme::query()->ordered()->get(),
            'stories' => Story::query()->orderByDesc('published_at')->get(),
        ]);
    }

    public function store(Request $request, GallerySyncService $syncService): RedirectResponse
    {
        Gate::authorize('create', GalleryFolder::class);

        $data = $this->validateFolder($request);
        $folder = GalleryFolder::query()->create($data);

        $statusMessage = "Gallery folder \"{$folder->name}\" created.";
        $redirect = redirect()->route('admin.galleries.edit', $folder);

        if ($request->boolean('sync_now', true) && ! empty($folder->google_drive_folder_url)) {
            $syncResult = $syncService->syncFolder($folder);
            if ($syncResult['ok']) {
                $statusMessage .= ' '.$syncResult['message'];
            } else {
                $redirect->with('error', $syncResult['message']);
            }
        }

        return $redirect->with('status', $statusMessage);
    }

    public function edit(GalleryFolder $gallery): View
    {
        Gate::authorize('update', $gallery);

        $gallery->load(['items' => static fn ($q) => $q->orderBy('sort_order')->orderBy('id')]);

        return view('admin.galleries.form', [
            'folder' => $gallery,
            'programmes' => Programme::query()->ordered()->get(),
            'stories' => Story::query()->orderByDesc('published_at')->get(),
        ]);
    }

    public function update(Request $request, GalleryFolder $gallery, GallerySyncService $syncService): RedirectResponse
    {
        Gate::authorize('update', $gallery);

        $data = $this->validateFolder($request, $gallery);
        $gallery->update($data);

        $statusMessage = "Gallery folder \"{$gallery->name}\" updated.";
        $redirect = redirect()->route('admin.galleries.edit', $gallery);

        if ($request->boolean('sync_now') && ! empty($gallery->google_drive_folder_url)) {
            $syncResult = $syncService->syncFolder($gallery);
            if ($syncResult['ok']) {
                $statusMessage .= ' '.$syncResult['message'];
            } else {
                $redirect->with('error', $syncResult['message']);
            }
        }

        return $redirect->with('status', $statusMessage);
    }

    public function sync(GalleryFolder $gallery, GallerySyncService $syncService): RedirectResponse
    {
        Gate::authorize('update', $gallery);

        $result = $syncService->syncFolder($gallery);

        return back()->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function togglePublish(GalleryFolder $gallery): RedirectResponse
    {
        Gate::authorize('update', $gallery);

        $gallery->update(['is_published' => ! $gallery->is_published]);

        return back()->with(
            'status',
            $gallery->is_published ? "Gallery \"{$gallery->name}\" published." : "Gallery \"{$gallery->name}\" hidden from public views."
        );
    }

    public function toggleItemVisibility(GalleryFolder $gallery, GalleryItem $item): RedirectResponse
    {
        Gate::authorize('update', $gallery);
        abort_unless($item->gallery_folder_id === $gallery->id, 404);

        $item->update(['is_visible' => ! $item->is_visible]);

        return back()->with('status', "Updated visibility for \"{$item->title}\".");
    }

    public function destroy(GalleryFolder $gallery): RedirectResponse
    {
        Gate::authorize('delete', $gallery);

        $name = $gallery->name;
        $gallery->delete();

        return redirect()
            ->route('admin.galleries.index')
            ->with('status', "Gallery folder \"{$name}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $folder = GalleryFolder::withTrashed()->findOrFail($id);
        Gate::authorize('update', $folder);

        $folder->restore();

        return redirect()
            ->route('admin.galleries.index')
            ->with('status', "Gallery folder \"{$folder->name}\" restored.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateFolder(Request $request, ?GalleryFolder $existing = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'slug' => [
                'nullable',
                'string',
                'max:200',
                'alpha_dash',
                Rule::unique('gallery_folders', 'slug')->ignore($existing?->id),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'location' => ['nullable', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2010', 'max:2100'],
            'google_drive_folder_url' => ['nullable', 'url', 'max:600'],
            'programme_id' => ['nullable', 'exists:programmes,id'],
            'story_id' => ['nullable', 'exists:stories,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $driveUrl = trim((string) ($validated['google_drive_folder_url'] ?? ''));
        $driveId = null;

        if ($driveUrl !== '') {
            $parsed = GoogleDriveFolderParser::parseFolderUrl($driveUrl);
            if ($parsed === null) {
                throw ValidationException::withMessages([
                    'google_drive_folder_url' => 'Enter a valid public HTTPS Google Drive folder link (e.g. https://drive.google.com/drive/folders/...).',
                ]);
            }
            $driveId = $parsed['id'];
            $driveUrl = $parsed['canonical_url'];
        }

        $slug = trim((string) ($validated['slug'] ?? ''));
        if ($slug === '') {
            $base = Str::slug($validated['name']);
            $slug = $base !== '' ? $base : 'gallery-folder';
            $suffix = 2;
            while (GalleryFolder::withTrashed()->where('slug', $slug)->when($existing, fn ($q) => $q->where('id', '!=', $existing->id))->exists()) {
                $slug = "{$base}-{$suffix}";
                $suffix++;
            }
        }

        return [
            'name' => trim($validated['name']),
            'slug' => $slug,
            'description' => $validated['description'] ?? null,
            'location' => $validated['location'] ?? null,
            'year' => ! empty($validated['year']) ? (int) $validated['year'] : null,
            'source_type' => $driveId ? GalleryFolder::SOURCE_GOOGLE_DRIVE : ($existing?->source_type ?? GalleryFolder::SOURCE_LOCAL),
            'google_drive_folder_url' => $driveUrl !== '' ? $driveUrl : null,
            'google_drive_folder_id' => $driveId,
            'programme_id' => $validated['programme_id'] ?? null,
            'story_id' => $validated['story_id'] ?? null,
            'show_on_home' => $request->boolean('show_on_home'),
            'show_on_impact' => $request->boolean('show_on_impact'),
            'show_on_programmes' => $request->boolean('show_on_programmes'),
            'show_on_stories' => $request->boolean('show_on_stories'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ];
    }
}
