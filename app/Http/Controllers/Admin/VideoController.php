<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Story;
use App\Models\Video;
use App\Rules\ValidVideoUrl;
use App\Support\MediaUploadHelper;
use App\Support\VideoPlatform;
use App\Support\VideoUploadHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VideoController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Video::class);

        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'all');
        $location = (string) $request->query('location', 'all');
        $provider = (string) $request->query('provider', 'all');
        $year = trim((string) $request->query('year', 'all'));
        $featured = (string) $request->query('featured', 'all');

        $query = Video::query()->with(['thumbnail', 'programme', 'impactRecord', 'story']);

        if ($filter === 'archived') {
            $query->onlyTrashed();
        } elseif ($filter === 'published') {
            $query->where('status', Video::STATUS_PUBLISHED);
        } elseif ($filter === 'draft') {
            $query->where('status', Video::STATUS_DRAFT);
        } elseif ($filter === 'featured') {
            $query->where('is_featured', true);
        }

        if (in_array($provider, [Video::PROVIDER_YOUTUBE, Video::PROVIDER_GOOGLE_DRIVE, Video::PROVIDER_UPLOAD], true)) {
            $query->where('provider', $provider);
        }

        if ($featured === 'featured') {
            $query->where('is_featured', true);
        } elseif ($featured === 'standard') {
            $query->where('is_featured', false);
        }

        if ($year !== 'all' && ctype_digit($year)) {
            $targetYear = (int) $year;
            $query->where(function ($q) use ($targetYear): void {
                $q->where('intervention_year', $targetYear)
                    ->orWhereBetween('intervention_date', ["{$targetYear}-01-01", "{$targetYear}-12-31"]);
            });
        }

        if (array_key_exists($location, Video::DISPLAY_LOCATIONS)) {
            $query->where($location, true);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhere('external_video_id', 'like', "%{$search}%")
                    ->orWhere('google_drive_file_id', 'like', "%{$search}%")
                    ->orWhere('uploaded_original_filename', 'like', "%{$search}%");
            });
        }

        $videos = $query->ordered()->paginate(12)->withQueryString();

        $availableYears = Video::withTrashed()
            ->get(['intervention_year', 'intervention_date'])
            ->map(static fn (Video $item): ?int => $item->resolvedYear())
            ->filter()
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        return view('admin.videos.index', [
            'videos' => $videos,
            'search' => $search,
            'filter' => $filter,
            'location' => $location,
            'provider' => $provider,
            'year' => $year,
            'featured' => $featured,
            'years' => $availableYears,
            'locations' => Video::DISPLAY_LOCATIONS,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Video::class);

        return view('admin.videos.form', [
            'video' => new Video([
                'status' => Video::STATUS_DRAFT,
                'sort_order' => ((int) Video::withTrashed()->max('sort_order')) + 1,
                'show_on_impact' => true,
            ]),
            'programmes' => Programme::query()->ordered()->get(),
            'impactRecords' => ImpactRecord::query()->orderByDesc('year')->orderBy('sort_order')->get(),
            'stories' => Story::query()->orderByDesc('published_at')->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'locations' => Video::DISPLAY_LOCATIONS,
            'uploadLimits' => VideoUploadHelper::limitSummary(),
            'isEdit' => false,
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        Gate::authorize('create', Video::class);

        $sourceType = $this->resolveSourceType($request);
        $validated = $this->validateVideo($request, $sourceType);
        $thumbnailId = $this->resolveThumbnailId($request, $validated);
        [$interventionDate, $interventionYear] = $this->resolveInterventionDateAndYear($validated);

        $attributes = [
            'title' => $validated['title'],
            'description' => ($validated['description'] ?? null) ?: null,
            'thumbnail_media_id' => $thumbnailId,
            'intervention_date' => $interventionDate,
            'intervention_year' => $interventionYear,
            'programme_id' => ($validated['programme_id'] ?? null) ?: null,
            'impact_record_id' => ($validated['impact_record_id'] ?? null) ?: null,
            'story_id' => ($validated['story_id'] ?? null) ?: null,
            'show_on_home' => $request->boolean('show_on_home'),
            'show_on_impact' => $request->boolean('show_on_impact'),
            'show_on_programmes_index' => $request->boolean('show_on_programmes_index'),
            'show_on_programme_detail' => $request->boolean('show_on_programme_detail'),
            'show_on_stories_index' => $request->boolean('show_on_stories_index'),
            'show_on_story_detail' => $request->boolean('show_on_story_detail'),
            'is_featured' => $request->boolean('is_featured'),
            'status' => $validated['status'],
            'sort_order' => (int) $validated['sort_order'],
        ];

        if ($sourceType === Video::PROVIDER_UPLOAD) {
            $stored = VideoUploadHelper::storeVideo($request->file('video_upload'));
            $attributes = array_merge($attributes, [
                'provider' => Video::PROVIDER_UPLOAD,
                'video_url' => null,
                'external_video_id' => null,
                'google_drive_url' => null,
                'google_drive_file_id' => null,
                'uploaded_video_disk' => $stored['disk'],
                'uploaded_video_path' => $stored['path'],
                'uploaded_original_filename' => $stored['original_filename'],
                'uploaded_mime_type' => $stored['mime_type'],
                'uploaded_file_size' => $stored['file_size'],
            ]);
        } else {
            $parsed = VideoPlatform::parse($validated['video_url']);
            $isDrive = $parsed['provider'] === Video::PROVIDER_GOOGLE_DRIVE;

            $attributes = array_merge($attributes, [
                'provider' => $parsed['provider'],
                'video_url' => $parsed['source_url'],
                'external_video_id' => $parsed['id'],
                'google_drive_url' => $isDrive ? $parsed['source_url'] : null,
                'google_drive_file_id' => $isDrive ? $parsed['id'] : null,
                'uploaded_video_disk' => null,
                'uploaded_video_path' => null,
                'uploaded_original_filename' => null,
                'uploaded_mime_type' => null,
                'uploaded_file_size' => null,
            ]);
        }

        $video = Video::query()->create($attributes);
        $message = "{$video->providerLabel()} video \"{$video->title}\" added. Preview playback below before publishing.";
        $redirectUrl = route('admin.videos.edit', $video);

        if ($request->expectsJson()) {
            session()->flash('status', $message);

            return response()->json([
                'message' => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()
            ->to($redirectUrl)
            ->with('status', $message);
    }

    public function edit(Video $video): View
    {
        Gate::authorize('update', $video);

        return view('admin.videos.form', [
            'video' => $video->load(['thumbnail', 'programme', 'impactRecord', 'story']),
            'programmes' => Programme::query()->ordered()->get(),
            'impactRecords' => ImpactRecord::query()->orderByDesc('year')->orderBy('sort_order')->get(),
            'stories' => Story::query()->orderByDesc('published_at')->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'locations' => Video::DISPLAY_LOCATIONS,
            'uploadLimits' => VideoUploadHelper::limitSummary(),
            'isEdit' => true,
        ]);
    }

    public function update(Request $request, Video $video): RedirectResponse|JsonResponse
    {
        Gate::authorize('update', $video);

        $sourceType = $this->resolveSourceType($request, $video);
        $validated = $this->validateVideo($request, $sourceType, $video);
        $thumbnailId = $this->resolveThumbnailId($request, $validated);
        [$interventionDate, $interventionYear] = $this->resolveInterventionDateAndYear($validated, $video);

        $oldDisk = $video->uploaded_video_disk;
        $oldPath = $video->uploaded_video_path;

        $attributes = [
            'title' => $validated['title'],
            'description' => ($validated['description'] ?? null) ?: null,
            'thumbnail_media_id' => $thumbnailId,
            'intervention_date' => $interventionDate,
            'intervention_year' => $interventionYear,
            'programme_id' => ($validated['programme_id'] ?? null) ?: null,
            'impact_record_id' => ($validated['impact_record_id'] ?? null) ?: null,
            'story_id' => ($validated['story_id'] ?? null) ?: null,
            'show_on_home' => $request->boolean('show_on_home'),
            'show_on_impact' => $request->boolean('show_on_impact'),
            'show_on_programmes_index' => $request->boolean('show_on_programmes_index'),
            'show_on_programme_detail' => $request->boolean('show_on_programme_detail'),
            'show_on_stories_index' => $request->boolean('show_on_stories_index'),
            'show_on_story_detail' => $request->boolean('show_on_story_detail'),
            'is_featured' => $request->boolean('is_featured'),
            'status' => $validated['status'],
            'sort_order' => (int) $validated['sort_order'],
        ];

        $shouldDeleteOldUpload = false;

        if ($sourceType === Video::PROVIDER_UPLOAD) {
            if ($request->hasFile('video_upload') || $request->file('video_upload') instanceof UploadedFile) {
                $stored = VideoUploadHelper::storeVideo($request->file('video_upload'));
                $shouldDeleteOldUpload = filled($oldPath);

                $attributes = array_merge($attributes, [
                    'provider' => Video::PROVIDER_UPLOAD,
                    'video_url' => null,
                    'external_video_id' => null,
                    'google_drive_url' => null,
                    'google_drive_file_id' => null,
                    'uploaded_video_disk' => $stored['disk'],
                    'uploaded_video_path' => $stored['path'],
                    'uploaded_original_filename' => $stored['original_filename'],
                    'uploaded_mime_type' => $stored['mime_type'],
                    'uploaded_file_size' => $stored['file_size'],
                ]);
            } else {
                $attributes['provider'] = Video::PROVIDER_UPLOAD;
                $attributes['video_url'] = null;
                $attributes['external_video_id'] = null;
                $attributes['google_drive_url'] = null;
                $attributes['google_drive_file_id'] = null;
            }
        } else {
            $parsed = VideoPlatform::parse($validated['video_url']);
            $isDrive = $parsed['provider'] === Video::PROVIDER_GOOGLE_DRIVE;
            $shouldDeleteOldUpload = filled($oldPath);

            $attributes = array_merge($attributes, [
                'provider' => $parsed['provider'],
                'video_url' => $parsed['source_url'],
                'external_video_id' => $parsed['id'],
                'google_drive_url' => $isDrive ? $parsed['source_url'] : null,
                'google_drive_file_id' => $isDrive ? $parsed['id'] : null,
                'uploaded_video_disk' => null,
                'uploaded_video_path' => null,
                'uploaded_original_filename' => null,
                'uploaded_mime_type' => null,
                'uploaded_file_size' => null,
            ]);
        }

        $video->update($attributes);

        if ($shouldDeleteOldUpload) {
            VideoUploadHelper::deleteFileIfUnreferenced($oldDisk, $oldPath, $video->id);
        }

        $message = "{$video->providerLabel()} video \"{$video->title}\" updated.";
        $redirectUrl = route('admin.videos.edit', $video);

        if ($request->expectsJson()) {
            session()->flash('status', $message);

            return response()->json([
                'message' => $message,
                'redirect' => $redirectUrl,
            ]);
        }

        return redirect()
            ->to($redirectUrl)
            ->with('status', $message);
    }

    public function togglePublish(Video $video): RedirectResponse
    {
        Gate::authorize('update', $video);

        $nextStatus = $video->status === Video::STATUS_PUBLISHED
            ? Video::STATUS_DRAFT
            : Video::STATUS_PUBLISHED;

        $video->update(['status' => $nextStatus]);

        return back()->with('status', "Video \"{$video->title}\" is now {$nextStatus}.");
    }

    public function toggleFeature(Video $video): RedirectResponse
    {
        Gate::authorize('update', $video);

        $video->update(['is_featured' => ! $video->is_featured]);
        $label = $video->is_featured ? 'featured' : 'unfeatured';

        return back()->with('status', "Video \"{$video->title}\" marked as {$label}.");
    }

    public function destroy(Video $video): RedirectResponse
    {
        Gate::authorize('delete', $video);

        $title = $video->title;
        $video->delete();

        return redirect()
            ->route('admin.videos.index')
            ->with('status', "Video \"{$title}\" archived.");
    }

    public function restore(int $id): RedirectResponse
    {
        $video = Video::onlyTrashed()->findOrFail($id);
        Gate::authorize('update', $video);

        $video->restore();

        return redirect()
            ->route('admin.videos.index')
            ->with('status', "Video \"{$video->title}\" restored.");
    }

    public function forceDestroy(int $id): RedirectResponse
    {
        $video = Video::onlyTrashed()->findOrFail($id);
        Gate::authorize('delete', $video);

        $title = $video->title;
        $isUpload = $video->isUploaded();
        $disk = $video->uploaded_video_disk;
        $path = $video->uploaded_video_path;

        $video->forceDelete();

        if ($isUpload) {
            VideoUploadHelper::deleteFileIfUnreferenced($disk, $path);
        }

        return redirect()
            ->route('admin.videos.index', ['filter' => 'archived'])
            ->with('status', "Video \"{$title}\" permanently deleted.");
    }

    private function resolveSourceType(Request $request, ?Video $video = null): string
    {
        $requested = strtolower(trim((string) $request->input('source_type', '')));

        if ($requested === Video::PROVIDER_UPLOAD) {
            return Video::PROVIDER_UPLOAD;
        }

        if (in_array($requested, ['external', Video::PROVIDER_YOUTUBE, Video::PROVIDER_GOOGLE_DRIVE], true)) {
            return 'external';
        }

        if ($request->hasFile('video_upload') || $request->file('video_upload') instanceof UploadedFile) {
            return Video::PROVIDER_UPLOAD;
        }

        if ($video !== null && $video->isUploaded() && ! $request->filled('video_url') && ! $request->filled('google_drive_url')) {
            return Video::PROVIDER_UPLOAD;
        }

        return 'external';
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVideo(Request $request, string $sourceType, ?Video $video = null): array
    {
        if (! $request->filled('video_url') && $request->filled('google_drive_url')) {
            $request->merge(['video_url' => $request->input('google_drive_url')]);
        }

        $rules = [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:3000'],
            'thumbnail_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'intervention_date' => ['nullable', 'date'],
            'intervention_year' => ['nullable', 'integer', 'min:1900', 'max:2200'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'impact_record_id' => ['nullable', 'integer', 'exists:impact_records,id'],
            'story_id' => ['nullable', 'integer', 'exists:stories,id'],
            'status' => ['required', Rule::in([Video::STATUS_DRAFT, Video::STATUS_PUBLISHED])],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];

        if ($sourceType === Video::PROVIDER_UPLOAD) {
            $hasExistingFile = $video !== null && $video->isUploaded() && filled($video->uploaded_video_path);
            if (! $hasExistingFile && ! $request->file('video_upload') instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'video_upload' => 'Please choose an MP4, WebM, or MOV video file to upload.',
                ]);
            }
            $rules['video_url'] = ['nullable', 'string', 'max:500'];
        } else {
            $rules['video_url'] = ['required', 'string', 'max:500', new ValidVideoUrl];
        }

        return $request->validate($rules);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: ?string, 1: ?int}
     */
    private function resolveInterventionDateAndYear(array $validated, ?Video $existing = null): array
    {
        $rawDate = $validated['intervention_date'] ?? null;
        $dateString = is_string($rawDate) && trim($rawDate) !== ''
            ? Carbon::parse($rawDate)->toDateString()
            : null;

        $rawYear = $validated['intervention_year'] ?? null;
        $explicitYear = ($rawYear !== null && $rawYear !== '') ? (int) $rawYear : null;

        if ($dateString !== null) {
            $dateYear = (int) Carbon::parse($dateString)->year;
            // If user changed the date while leaving the old auto-filled year untouched, update the derived year naturally.
            if ($explicitYear === null || ($existing !== null && $existing->intervention_year === $explicitYear && $existing->intervention_date?->toDateString() !== $dateString)) {
                return [$dateString, $dateYear];
            }

            return [$dateString, $explicitYear];
        }

        return [null, $explicitYear];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function resolveThumbnailId(Request $request, array $validated): ?int
    {
        if ($request->hasFile('image_upload')) {
            $media = MediaUploadHelper::storeImage(
                $request->file('image_upload'),
                ($validated['image_alt_text'] ?? null) ?: ($validated['title'].' video thumbnail'),
                $validated['title'].' Thumbnail',
                null,
                $request->user()?->id
            );

            return $media->id;
        }

        return ! empty($validated['thumbnail_media_id']) ? (int) $validated['thumbnail_media_id'] : null;
    }
}
