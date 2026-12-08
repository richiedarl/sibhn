<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Support\MediaUploadHelper;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ImpactRecordController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', ImpactRecord::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');

        $query = ImpactRecord::query()->with(['programme', 'story', 'media']);

        if ($filter === 'archived') {
            $query->onlyTrashed();
        } elseif ($filter === 'timeline') {
            $query->where('record_type', ImpactRecord::TYPE_TIMELINE);
        } elseif ($filter === 'justice') {
            $query->where('record_type', ImpactRecord::TYPE_JUSTICE);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('location', 'like', "%{$search}%")
                    ->orWhere('lga_community', 'like', "%{$search}%");
            });
        }

        $records = $query
            ->orderBy('record_type')
            ->orderBy('year')
            ->orderBy('sort_order')
            ->paginate(12)
            ->withQueryString();

        return view('admin.impact.index', [
            'records' => $records,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', ImpactRecord::class);

        return view('admin.impact.form', [
            'record' => new ImpactRecord([
                'record_type' => ImpactRecord::TYPE_TIMELINE,
                'is_published' => true,
                'sort_order' => ((int) ImpactRecord::withTrashed()->max('sort_order')) + 1,
            ]),
            'programmes' => Programme::query()->ordered()->get(),
            'stories' => Story::query()->orderByDesc('published_at')->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', ImpactRecord::class);

        $validated = $this->validateImpact($request);
        $mediaId = $this->resolveMediaId($request, $validated);

        $record = ImpactRecord::query()->create([
            'programme_id' => ($validated['programme_id'] ?? null) ?: null,
            'story_id' => ($validated['story_id'] ?? null) ?: null,
            'media_id' => $mediaId,
            'record_type' => $validated['record_type'],
            'title' => $validated['title'],
            'year' => ($validated['year'] ?? null) ?: null,
            'location' => ($validated['location'] ?? null) ?: null,
            'lga_community' => ($validated['lga_community'] ?? null) ?: null,
            'description' => $validated['description'],
            'highlights' => $this->linesToArray($validated['highlights_text'] ?? ''),
            'beneficiary_figure' => ($validated['beneficiary_figure'] ?? null) ?: null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.impact.edit', $record)
            ->with('status', "Impact record \"{$record->title}\" created.");
    }

    public function edit(ImpactRecord $impact): View
    {
        Gate::authorize('update', $impact);

        return view('admin.impact.form', [
            'record' => $impact->load(['media', 'programme', 'story']),
            'programmes' => Programme::query()->ordered()->get(),
            'stories' => Story::query()->orderByDesc('published_at')->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, ImpactRecord $impact): RedirectResponse
    {
        Gate::authorize('update', $impact);

        $validated = $this->validateImpact($request);
        $mediaId = $this->resolveMediaId($request, $validated);

        $impact->update([
            'programme_id' => ($validated['programme_id'] ?? null) ?: null,
            'story_id' => ($validated['story_id'] ?? null) ?: null,
            'media_id' => $mediaId,
            'record_type' => $validated['record_type'],
            'title' => $validated['title'],
            'year' => ($validated['year'] ?? null) ?: null,
            'location' => ($validated['location'] ?? null) ?: null,
            'lga_community' => ($validated['lga_community'] ?? null) ?: null,
            'description' => $validated['description'],
            'highlights' => $this->linesToArray($validated['highlights_text'] ?? ''),
            'beneficiary_figure' => ($validated['beneficiary_figure'] ?? null) ?: null,
            'is_featured' => $request->boolean('is_featured'),
            'is_published' => $request->boolean('is_published'),
            'sort_order' => (int) $validated['sort_order'],
        ]);

        return redirect()
            ->route('admin.impact.edit', $impact)
            ->with('status', "Impact record \"{$impact->title}\" updated.");
    }

    public function destroy(ImpactRecord $impact): RedirectResponse
    {
        Gate::authorize('delete', $impact);

        $impact->delete();

        return redirect()
            ->route('admin.impact.index')
            ->with('status', "Impact record \"{$impact->title}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $record = ImpactRecord::onlyTrashed()->findOrFail($id);
        Gate::authorize('update', $record);

        $record->restore();

        return redirect()
            ->route('admin.impact.index')
            ->with('status', "Impact record \"{$record->title}\" restored.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateImpact(Request $request): array
    {
        return $request->validate([
            'record_type' => ['required', Rule::in([ImpactRecord::TYPE_TIMELINE, ImpactRecord::TYPE_JUSTICE])],
            'title' => ['required', 'string', 'max:255'],
            'year' => ['nullable', 'integer', 'min:2015', 'max:2100'],
            'location' => ['nullable', 'string', 'max:255'],
            'lga_community' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'highlights_text' => ['nullable', 'string', 'max:5000'],
            'beneficiary_figure' => ['nullable', 'string', 'max:120'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'story_id' => ['nullable', 'integer', 'exists:stories,id'],
            'media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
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
