<?php

namespace App\Services;

use App\Data\SibhnContent;
use App\Models\GalleryFolder;
use App\Models\ImpactRecord;
use App\Models\Media;
use App\Models\Programme;
use App\Models\ProgrammeSlugRedirect;
use App\Models\Setting;
use App\Models\Story;
use App\Models\Video;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

/**
 * Serves public website data from MySQL/SQLite via Eloquent models,
 * falling back cleanly to SibhnContent defaults if tables are not yet seeded.
 */
final class PublicContentService
{
    /** @var array<string, bool> */
    private static array $connectionFailed = [];

    /**
     * @return array<string, mixed>
     */
    public static function organisation(): array
    {
        $fallback = SibhnContent::organisation();
        $fallbackLogo = [
            'src' => 'images/logo.png',
            'alt' => ($fallback['name'] ?? 'SIBHN').' Official Logo',
            'caption' => null,
            'width' => 500,
            'height' => 500,
        ];
        $fallback['logo'] = $fallbackLogo;

        if (! self::tableReady('settings')) {
            return $fallback;
        }

        $map = Setting::allMap();
        if ($map === []) {
            return $fallback;
        }

        $phonePrimary = $map['phone_primary'] ?? $fallback['phones'][0]['raw'];
        $phoneSecondary = $map['phone_secondary'] ?? $fallback['phones'][1]['raw'];

        $logoMedia = $fallbackLogo;
        if (! empty($map['logo_media_id']) && self::tableReady('media')) {
            $logoRecord = Media::query()->find((int) $map['logo_media_id']);
            if ($logoRecord !== null) {
                $logoMedia = $logoRecord->toPublicMediaArray();
            }
        }

        $socialLinks = array_filter([
            'Facebook' => $map['social_facebook'] ?? null,
            'Instagram' => $map['social_instagram'] ?? null,
            'LinkedIn' => $map['social_linkedin'] ?? null,
            'X' => $map['social_x'] ?? null,
        ], static fn (?string $url): bool => is_string($url) && trim($url) !== '');

        return [
            'name' => $map['organisation_name'] ?: $fallback['name'],
            'acronym' => $map['organisation_acronym'] ?: $fallback['acronym'],
            'motto' => $map['motto'] ?: $fallback['motto'],
            'established' => $map['established_year'] ?: $fallback['established'],
            'registration_number' => $map['registration_number'] ?: $fallback['registration_number'],
            'country' => $map['country'] ?: $fallback['country'],
            'footer_description' => $map['footer_description'] ?? 'A Nigerian non-governmental organisation advancing humanitarian service, social justice, education, healthcare, women’s empowerment, and sustainable community development.',
            'seo_default_title' => $map['seo_default_title'] ?? 'Social Impact for Better Humanity Network (SIBHN)',
            'seo_default_description' => $map['seo_default_description'] ?? 'Social Impact for Better Humanity Network (SIBHN) is a Nigerian non-governmental organisation committed to humanitarian service, social justice, education, healthcare, women’s empowerment, and community development.',
            'logo' => $logoMedia,
            'social_links' => $socialLinks,
            'offices' => array_values(array_filter([
                [
                    'label' => $map['office_1_label'] ?: $fallback['offices'][0]['label'],
                    'address' => $map['office_1_address'] ?: $fallback['offices'][0]['address'],
                ],
                ! empty($map['office_2_address']) ? [
                    'label' => $map['office_2_label'] ?: $fallback['offices'][1]['label'],
                    'address' => $map['office_2_address'],
                ] : null,
            ])),
            'phones' => array_values(array_filter([
                self::formatPhoneEntry($phonePrimary),
                self::formatPhoneEntry($phoneSecondary),
            ])),
        ];
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function mediaDefaults(): array
    {
        $defaults = SibhnContent::media();

        if (! self::tableReady('settings') || ! self::tableReady('media')) {
            return $defaults;
        }

        $map = Setting::allMap();
        $slotMap = [
            'hero' => 'media_hero_id',
            'community_health' => 'media_community_health_id',
            'girl_child_education' => 'media_girl_child_education_id',
            'community_development' => 'media_community_development_id',
        ];

        $ids = array_values(array_filter(array_map(
            static fn (string $settingKey): int => (int) ($map[$settingKey] ?? 0),
            $slotMap
        )));

        if ($ids === []) {
            return $defaults;
        }

        $records = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        foreach ($slotMap as $slot => $settingKey) {
            $id = (int) ($map[$settingKey] ?? 0);
            if ($id > 0 && isset($records[$id])) {
                $defaults[$slot] = $records[$id]->toPublicMediaArray();
            }
        }

        return $defaults;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function programmes(): array
    {
        if (! self::tableReady('programmes') || Programme::withTrashed()->count() === 0) {
            return SibhnContent::programmes();
        }

        $fallbackMedia = SibhnContent::media()['community_development'];

        return Programme::query()
            ->published()
            ->ordered()
            ->with('media')
            ->get()
            ->map(static function (Programme $programme) use ($fallbackMedia): array {
                return [
                    'id' => $programme->id,
                    'number' => $programme->number ?: str_pad((string) $programme->sort_order, 2, '0', STR_PAD_LEFT),
                    'title' => $programme->title,
                    'short_title' => $programme->short_title ?: $programme->title,
                    'slug' => $programme->slug,
                    'summary' => $programme->summary,
                    'overview' => $programme->overview,
                    'objectives' => $programme->objectives ?? [],
                    'activities' => $programme->activities ?? [],
                    'beneficiaries' => $programme->beneficiaries ?? '',
                    'sdgs' => $programme->sdgs ?? [],
                    'image' => $programme->media?->toPublicMediaArray() ?? $fallbackMedia,
                    'seo_title' => $programme->seo_title,
                    'seo_description' => $programme->seo_description,
                ];
            })
            ->all();
    }

    /**
     * Resolve a published programme by slug, or return a redirect target slug if the slug changed.
     *
     * @return array{programme: array<string, mixed>|null, redirect_slug: string|null}
     */
    public static function findProgramme(string $slug): array
    {
        if (! self::tableReady('programmes') || Programme::withTrashed()->count() === 0) {
            return [
                'programme' => SibhnContent::findProgramme($slug),
                'redirect_slug' => null,
            ];
        }

        $programme = Programme::query()
            ->published()
            ->with('media')
            ->where('slug', $slug)
            ->first();

        if ($programme === null && self::tableReady('programme_slug_redirects')) {
            $redirect = ProgrammeSlugRedirect::query()
                ->where('old_slug', $slug)
                ->with('programme')
                ->first();

            if ($redirect !== null && $redirect->programme !== null && $redirect->programme->is_published) {
                return [
                    'programme' => null,
                    'redirect_slug' => $redirect->programme->slug,
                ];
            }

            return ['programme' => null, 'redirect_slug' => null];
        }

        if ($programme === null) {
            return ['programme' => null, 'redirect_slug' => null];
        }

        $fallbackMedia = SibhnContent::media()['community_development'];

        return [
            'programme' => [
                'id' => $programme->id,
                'number' => $programme->number ?: str_pad((string) $programme->sort_order, 2, '0', STR_PAD_LEFT),
                'title' => $programme->title,
                'short_title' => $programme->short_title ?: $programme->title,
                'slug' => $programme->slug,
                'summary' => $programme->summary,
                'overview' => $programme->overview,
                'objectives' => $programme->objectives ?? [],
                'activities' => $programme->activities ?? [],
                'beneficiaries' => $programme->beneficiaries ?? '',
                'sdgs' => $programme->sdgs ?? [],
                'image' => $programme->media?->toPublicMediaArray() ?? $fallbackMedia,
                'seo_title' => $programme->seo_title,
                'seo_description' => $programme->seo_description,
            ],
            'redirect_slug' => null,
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function stories(): array
    {
        if (! self::tableReady('stories') || Story::withTrashed()->count() === 0) {
            return SibhnContent::stories();
        }

        $fallbackMedia = SibhnContent::media()['hero'];

        return Story::query()
            ->published()
            ->with(['media', 'programme'])
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get()
            ->map(static fn (Story $story): array => self::mapStory($story, $fallbackMedia))
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function findStory(string $slug): ?array
    {
        if (! self::tableReady('stories') || Story::withTrashed()->count() === 0) {
            return SibhnContent::findStory($slug);
        }

        $story = Story::query()
            ->published()
            ->with(['media', 'programme'])
            ->where('slug', $slug)
            ->first();

        if ($story === null) {
            return null;
        }

        return self::mapStory($story, SibhnContent::media()['hero']);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function relatedStories(?int $programmeId = null, ?string $programmeSlug = null, ?string $excludeSlug = null, int $limit = 3): array
    {
        if (! self::tableReady('stories') || Story::withTrashed()->count() === 0) {
            return SibhnContent::relatedStories($programmeSlug, $excludeSlug, $limit);
        }

        $fallbackMedia = SibhnContent::media()['hero'];

        $matching = Story::query()
            ->published()
            ->with(['media', 'programme'])
            ->when($excludeSlug !== null, fn ($q) => $q->where('slug', '!=', $excludeSlug))
            ->when($programmeId !== null, fn ($q) => $q->where('programme_id', $programmeId))
            ->orderByDesc('published_at')
            ->limit($limit)
            ->get();

        if ($matching->count() < $limit && $programmeId !== null) {
            $excludeIds = $matching->pluck('id')->all();
            $more = Story::query()
                ->published()
                ->with(['media', 'programme'])
                ->when($excludeSlug !== null, fn ($q) => $q->where('slug', '!=', $excludeSlug))
                ->whereNotIn('id', $excludeIds)
                ->orderByDesc('published_at')
                ->limit($limit - $matching->count())
                ->get();

            $matching = $matching->concat($more);
        }

        return $matching
            ->map(static fn (Story $story): array => self::mapStory($story, $fallbackMedia))
            ->all();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function timeline(): array
    {
        if (! self::tableReady('impact_records') || ImpactRecord::withTrashed()->count() === 0) {
            return SibhnContent::timeline();
        }

        $fallbackMedia = SibhnContent::media()['community_development'];

        return ImpactRecord::query()
            ->published()
            ->where('record_type', ImpactRecord::TYPE_TIMELINE)
            ->with(['media', 'programme', 'story'])
            ->orderBy('year')
            ->orderBy('sort_order')
            ->get()
            ->map(static function (ImpactRecord $record) use ($fallbackMedia): array {
                $programmeSlug = $record->programme?->is_published ? $record->programme->slug : null;
                $storySlug = ($record->story !== null && $record->story->status === Story::STATUS_PUBLISHED)
                    ? $record->story->slug
                    : null;

                return [
                    'year' => (string) ($record->year ?? ''),
                    'title' => $record->title,
                    'location' => $record->location ?: ($record->lga_community ?? ''),
                    'beneficiaries' => $record->beneficiary_figure,
                    'summary' => $record->description,
                    'programme_slug' => $programmeSlug,
                    'story_slug' => $storySlug,
                    'featured' => $record->is_featured,
                    'image' => $record->media?->toPublicMediaArray() ?? $fallbackMedia,
                ];
            })
            ->all();
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function justiceIntervention(): ?array
    {
        if (! self::tableReady('impact_records') || ImpactRecord::withTrashed()->count() === 0) {
            return SibhnContent::justiceIntervention();
        }

        $record = ImpactRecord::query()
            ->published()
            ->where('record_type', ImpactRecord::TYPE_JUSTICE)
            ->with(['media', 'programme', 'story'])
            ->orderBy('sort_order')
            ->first();

        if ($record === null) {
            return null;
        }

        $fallbackMedia = SibhnContent::media()['social_justice'];
        $programmeSlug = $record->programme?->is_published ? $record->programme->slug : null;
        $storySlug = ($record->story !== null && $record->story->status === Story::STATUS_PUBLISHED)
            ? $record->story->slug
            : null;

        return [
            'eyebrow' => 'Featured Justice-Sector Intervention',
            'title' => $record->title,
            'summary' => $record->description,
            'highlights' => $record->highlights ?? [],
            'programme_slug' => $programmeSlug,
            'story_slug' => $storySlug,
            'image' => $record->media?->toPublicMediaArray() ?? $fallbackMedia,
        ];
    }

    /**
     * @return array<int, array<string, string>>
     */
    public static function sdgs(): array
    {
        return SibhnContent::sdgs();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videosForHome(int $limit = 4): array
    {
        return self::queryPublishedVideos(
            static fn ($q) => $q->where('show_on_home', true),
            $limit
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videosForImpact(): array
    {
        return self::queryPublishedVideos(
            static fn ($q) => $q->where('show_on_impact', true)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videosForProgrammesIndex(): array
    {
        return self::queryPublishedVideos(
            static fn ($q) => $q->where('show_on_programmes_index', true)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videosForProgrammeDetail(?int $programmeId): array
    {
        if ($programmeId === null) {
            return [];
        }

        return self::queryPublishedVideos(
            static fn ($q) => $q
                ->where('show_on_programme_detail', true)
                ->where('programme_id', $programmeId)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videosForStoriesIndex(): array
    {
        return self::queryPublishedVideos(
            static fn ($q) => $q->where('show_on_stories_index', true)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function videosForStoryDetail(?int $storyId): array
    {
        if ($storyId === null) {
            return [];
        }

        return self::queryPublishedVideos(
            static fn ($q) => $q
                ->where('show_on_story_detail', true)
                ->where('story_id', $storyId)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryFoldersForImpact(): array
    {
        return self::queryPublishedGalleryFolders(
            static fn ($q) => $q->where('show_on_impact', true)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryFoldersForHome(): array
    {
        return self::queryPublishedGalleryFolders(
            static fn ($q) => $q->where('show_on_home', true)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryFoldersForStories(): array
    {
        return self::queryPublishedGalleryFolders(
            static fn ($q) => $q->where('show_on_stories', true)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryFoldersForArchive(): array
    {
        return self::queryPublishedGalleryFolders();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryFoldersForProgramme(?int $programmeId): array
    {
        if ($programmeId === null) {
            return [];
        }

        return self::queryPublishedGalleryFolders(
            static fn ($q) => $q->where('programme_id', $programmeId)
        );
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public static function galleryFoldersForStory(?int $storyId): array
    {
        if ($storyId === null) {
            return [];
        }

        return self::queryPublishedGalleryFolders(
            static fn ($q) => $q->where('story_id', $storyId)
        );
    }

    /**
     * @param  (callable(Builder):void)|null  $filter
     * @return array<int, array<string, mixed>>
     */
    private static function queryPublishedGalleryFolders(?callable $filter = null): array
    {
        if (! self::tableReady('gallery_folders') || ! self::tableReady('gallery_items')) {
            return [];
        }

        $query = GalleryFolder::query()
            ->published()
            ->with(['programme', 'story', 'visibleItems'])
            ->ordered();

        if ($filter !== null) {
            $filter($query);
        }

        return $query
            ->get()
            ->map(static fn (GalleryFolder $folder): array => $folder->toPublicArray(true))
            ->filter(static fn (array $folder): bool => ($folder['total_count'] ?? 0) > 0)
            ->values()
            ->all();
    }

    /**
     * @param  callable(Builder):void  $filter
     * @return array<int, array<string, mixed>>
     */
    private static function queryPublishedVideos(callable $filter, ?int $limit = null): array
    {
        if (! self::tableReady('videos')) {
            return [];
        }

        $query = Video::query()
            ->published()
            ->with(['thumbnail', 'programme', 'impactRecord', 'story'])
            ->ordered();

        $filter($query);

        if ($limit !== null) {
            $query->limit($limit);
        }

        return $query
            ->get()
            ->map(static fn (Video $video): array => $video->toPublicArray())
            ->all();
    }

    /**
     * @param  array<string, mixed>  $fallbackMedia
     * @return array<string, mixed>
     */
    private static function mapStory(Story $story, array $fallbackMedia): array
    {
        return [
            'id' => $story->id,
            'slug' => $story->slug,
            'title' => $story->title,
            'category' => $story->category ?: ($story->programme?->short_title ?? 'Community Update'),
            'programme_id' => $story->programme_id,
            'programme_slug' => $story->programme?->is_published ? $story->programme->slug : null,
            'published_at' => $story->published_at?->toDateString() ?? now()->toDateString(),
            'published_label' => $story->published_label ?: ($story->published_at?->format('F j, Y') ?? 'Field Update'),
            'location' => $story->location ?? 'Abia State, Nigeria',
            'featured' => $story->is_featured,
            'summary' => $story->excerpt,
            'image' => $story->media?->toPublicMediaArray() ?? $fallbackMedia,
            'paragraphs' => $story->paragraphs(),
            'seo_title' => $story->seo_title,
            'seo_description' => $story->seo_description,
        ];
    }

    /**
     * @return array<string, string>|null
     */
    private static function formatPhoneEntry(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        $display = trim($raw);
        if (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $display = substr($digits, 0, 4).' '.substr($digits, 4, 3).' '.substr($digits, 7, 4);
            $href = 'tel:+234'.substr($digits, 1);
        } else {
            $href = 'tel:+'.$digits;
        }

        return [
            'display' => $display,
            'raw' => $digits !== '' ? $digits : $raw,
            'href' => $href,
        ];
    }

    private static function tableReady(string $table): bool
    {
        $connectionName = (string) config('database.default', 'default');

        if (! empty(self::$connectionFailed[$connectionName])) {
            return false;
        }

        try {
            return Schema::hasTable($table);
        } catch (\Throwable) {
            self::$connectionFailed[$connectionName] = true;

            return false;
        }
    }
}
