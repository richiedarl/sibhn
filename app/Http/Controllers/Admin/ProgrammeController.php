<?php

namespace App\Http\Controllers\Admin;

use App\Data\SibhnContent;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Models\Programme;
use App\Models\ProgrammeSlugRedirect;
use App\Support\MediaUploadHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgrammeController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Programme::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'active');

        $query = Programme::query()->with('media')->withCount('stories');

        if ($filter === 'archived') {
            $query->onlyTrashed();
        } elseif ($filter === 'published') {
            $query->where('is_published', true);
        } elseif ($filter === 'unpublished') {
            $query->where('is_published', false);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('short_title', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        $programmes = $query->ordered()->paginate(12)->withQueryString();

        return view('admin.programmes.index', [
            'programmes' => $programmes,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Programme::class);

        return view('admin.programmes.form', [
            'programme' => new Programme([
                'sort_order' => ((int) Programme::withTrashed()->max('sort_order')) + 1,
                'is_published' => true,
            ]),
            'mediaItems' => Media::query()->latest()->get(),
            'sdgOptions' => SibhnContent::sdgs(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Programme::class);

        $validated = $this->validateProgramme($request);
        $mediaId = $this->resolveMediaId($request, $validated);

        $programme = Programme::query()->create([
            'number' => ($validated['number'] ?? null) ?: null,
            'title' => $validated['title'],
            'short_title' => ($validated['short_title'] ?? null) ?: null,
            'slug' => $validated['slug'],
            'summary' => $validated['summary'],
            'overview' => $validated['overview'],
            'objectives' => $this->linesToArray($validated['objectives_text'] ?? ''),
            'activities' => $this->linesToArray($validated['activities_text'] ?? ''),
            'beneficiaries' => ($validated['beneficiaries'] ?? null) ?: null,
            'sdgs' => $validated['sdgs'] ?? [],
            'media_id' => $mediaId,
            'sort_order' => (int) $validated['sort_order'],
            'is_published' => $request->boolean('is_published'),
            'seo_title' => ($validated['seo_title'] ?? null) ?: null,
            'seo_description' => ($validated['seo_description'] ?? null) ?: null,
        ]);

        return redirect()
            ->route('admin.programmes.edit', $programme)
            ->with('status', "Programme \"{$programme->title}\" created.");
    }

    public function edit(Programme $programme): View
    {
        Gate::authorize('update', $programme);

        return view('admin.programmes.form', [
            'programme' => $programme->load(['media', 'slugRedirects']),
            'mediaItems' => Media::query()->latest()->get(),
            'sdgOptions' => SibhnContent::sdgs(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Programme $programme): RedirectResponse
    {
        Gate::authorize('update', $programme);

        $validated = $this->validateProgramme($request, $programme->id);
        $mediaId = $this->resolveMediaId($request, $validated);

        $oldSlug = $programme->slug;
        $newSlug = $validated['slug'];

        $programme->update([
            'number' => ($validated['number'] ?? null) ?: null,
            'title' => $validated['title'],
            'short_title' => ($validated['short_title'] ?? null) ?: null,
            'slug' => $newSlug,
            'summary' => $validated['summary'],
            'overview' => $validated['overview'],
            'objectives' => $this->linesToArray($validated['objectives_text'] ?? ''),
            'activities' => $this->linesToArray($validated['activities_text'] ?? ''),
            'beneficiaries' => ($validated['beneficiaries'] ?? null) ?: null,
            'sdgs' => $validated['sdgs'] ?? [],
            'media_id' => $mediaId,
            'sort_order' => (int) $validated['sort_order'],
            'is_published' => $request->boolean('is_published'),
            'seo_title' => ($validated['seo_title'] ?? null) ?: null,
            'seo_description' => ($validated['seo_description'] ?? null) ?: null,
        ]);

        if ($oldSlug !== $newSlug) {
            ProgrammeSlugRedirect::query()->where('old_slug', $newSlug)->delete();
            ProgrammeSlugRedirect::query()->updateOrCreate(
                ['old_slug' => $oldSlug],
                ['programme_id' => $programme->id]
            );
        }

        return redirect()
            ->route('admin.programmes.edit', $programme)
            ->with('status', "Programme \"{$programme->title}\" updated.");
    }

    public function togglePublish(Programme $programme): RedirectResponse
    {
        Gate::authorize('update', $programme);

        $programme->update(['is_published' => ! $programme->is_published]);
        $state = $programme->is_published ? 'published' : 'unpublished';

        return back()->with('status', "Programme \"{$programme->title}\" is now {$state}.");
    }

    public function destroy(Programme $programme): RedirectResponse
    {
        Gate::authorize('delete', $programme);

        $programme->delete();

        return redirect()
            ->route('admin.programmes.index')
            ->with('status', "Programme \"{$programme->title}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $programme = Programme::onlyTrashed()->findOrFail($id);
        Gate::authorize('update', $programme);

        $programme->restore();

        return redirect()
            ->route('admin.programmes.index')
            ->with('status', "Programme \"{$programme->title}\" restored.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProgramme(Request $request, ?int $ignoreId = null): array
    {
        $slugInput = trim((string) $request->input('slug', ''));
        if ($slugInput === '' && $request->filled('title')) {
            $slugInput = Str::slug((string) $request->input('title'));
        } else {
            $slugInput = Str::slug($slugInput);
        }
        $request->merge(['slug' => $slugInput]);

        return $request->validate([
            'number' => ['nullable', 'string', 'max:10'],
            'title' => ['required', 'string', 'max:255'],
            'short_title' => ['nullable', 'string', 'max:120'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('programmes', 'slug')->ignore($ignoreId),
            ],
            'summary' => ['required', 'string', 'max:1000'],
            'overview' => ['required', 'string', 'max:5000'],
            'objectives_text' => ['nullable', 'string', 'max:5000'],
            'activities_text' => ['nullable', 'string', 'max:5000'],
            'beneficiaries' => ['nullable', 'string', 'max:2000'],
            'sdgs' => ['nullable', 'array'],
            'sdgs.*' => ['string', 'max:20'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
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

    /**
     * @return list<string>
     */
    private function linesToArray(string $text): array
    {
        $lines = preg_split("/\r\n|\n|\r/", $text) ?: [];

        return array_values(array_filter(array_map('trim', $lines), static fn (string $line): bool => $line !== ''));
    }
}
