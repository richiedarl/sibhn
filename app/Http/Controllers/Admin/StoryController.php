<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Support\MediaUploadHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StoryController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Story::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = Story::query()->with(['programme', 'media']);

        if ($filter === 'archived') {
            $query->onlyTrashed();
        } elseif ($filter === 'published') {
            $query->where('status', Story::STATUS_PUBLISHED);
        } elseif ($filter === 'draft') {
            $query->where('status', Story::STATUS_DRAFT);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('category', 'like', "%{$search}%");
            });
        }

        $stories = $query
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.stories.index', [
            'stories' => $stories,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Story::class);

        return view('admin.stories.form', [
            'story' => new Story([
                'status' => Story::STATUS_DRAFT,
                'published_at' => now()->toDateString(),
            ]),
            'programmes' => Programme::query()->ordered()->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Story::class);

        $validated = $this->validateStory($request);
        $mediaId = $this->resolveMediaId($request, $validated);

        if ($request->boolean('is_featured')) {
            Story::query()->update(['is_featured' => false]);
        }

        $story = Story::query()->create([
            'programme_id' => ($validated['programme_id'] ?? null) ?: null,
            'media_id' => $mediaId,
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => ($validated['category'] ?? null) ?: null,
            'location' => ($validated['location'] ?? null) ?: null,
            'excerpt' => $validated['excerpt'],
            'content' => $validated['content'],
            'published_label' => ($validated['published_label'] ?? null) ?: null,
            'published_at' => ($validated['published_at'] ?? null) ?: null,
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
            'seo_title' => ($validated['seo_title'] ?? null) ?: null,
            'seo_description' => ($validated['seo_description'] ?? null) ?: null,
        ]);

        return redirect()
            ->route('admin.stories.edit', $story)
            ->with('status', "Story \"{$story->title}\" saved.");
    }

    public function edit(Story $story): View
    {
        Gate::authorize('update', $story);

        return view('admin.stories.form', [
            'story' => $story->load(['media', 'programme']),
            'programmes' => Programme::query()->ordered()->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Story $story): RedirectResponse
    {
        Gate::authorize('update', $story);

        $validated = $this->validateStory($request, $story->id);
        $mediaId = $this->resolveMediaId($request, $validated);

        if ($request->boolean('is_featured')) {
            Story::query()->where('id', '!=', $story->id)->update(['is_featured' => false]);
        }

        $story->update([
            'programme_id' => ($validated['programme_id'] ?? null) ?: null,
            'media_id' => $mediaId,
            'title' => $validated['title'],
            'slug' => $validated['slug'],
            'category' => ($validated['category'] ?? null) ?: null,
            'location' => ($validated['location'] ?? null) ?: null,
            'excerpt' => $validated['excerpt'],
            'content' => $validated['content'],
            'published_label' => ($validated['published_label'] ?? null) ?: null,
            'published_at' => ($validated['published_at'] ?? null) ?: null,
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
            'seo_title' => ($validated['seo_title'] ?? null) ?: null,
            'seo_description' => ($validated['seo_description'] ?? null) ?: null,
        ]);

        return redirect()
            ->route('admin.stories.edit', $story)
            ->with('status', "Story \"{$story->title}\" updated.");
    }

    public function togglePublish(Story $story): RedirectResponse
    {
        Gate::authorize('update', $story);

        $nextStatus = $story->status === Story::STATUS_PUBLISHED
            ? Story::STATUS_DRAFT
            : Story::STATUS_PUBLISHED;

        $story->update([
            'status' => $nextStatus,
            'published_at' => $story->published_at ?? now()->toDateString(),
        ]);

        return back()->with('status', "Story \"{$story->title}\" marked as {$nextStatus}.");
    }

    public function destroy(Story $story): RedirectResponse
    {
        Gate::authorize('delete', $story);

        $story->delete();

        return redirect()
            ->route('admin.stories.index')
            ->with('status', "Story \"{$story->title}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $story = Story::onlyTrashed()->findOrFail($id);
        Gate::authorize('update', $story);

        $story->restore();

        return redirect()
            ->route('admin.stories.index')
            ->with('status', "Story \"{$story->title}\" restored.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateStory(Request $request, ?int $ignoreId = null): array
    {
        $slugInput = trim((string) $request->input('slug', ''));
        if ($slugInput === '' && $request->filled('title')) {
            $slugInput = Str::slug((string) $request->input('title'));
        } else {
            $slugInput = Str::slug($slugInput);
        }
        $request->merge(['slug' => $slugInput]);

        return $request->validate([
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('stories', 'slug')->ignore($ignoreId),
            ],
            'category' => ['nullable', 'string', 'max:120'],
            'location' => ['nullable', 'string', 'max:180'],
            'excerpt' => ['required', 'string', 'max:1000'],
            'content' => ['required', 'string', 'max:25000'],
            'published_label' => ['nullable', 'string', 'max:120'],
            'published_at' => ['nullable', 'date'],
            'status' => ['required', Rule::in([Story::STATUS_DRAFT, Story::STATUS_PUBLISHED])],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveMediaId(Request $request, array $validated): ?int
    {
        if ($request->hasFile('image_upload')) {
            $media = MediaUploadHelper::storeImage(
                $request->file('image_upload'),
                ($validated['image_alt_text'] ?? null) ?: $validated['title'],
                $validated['title'],
                null,
                $request->user()?->id
            );

            return $media->id;
        }

        return ! empty($validated['media_id']) ? (int) $validated['media_id'] : null;
    }
}
