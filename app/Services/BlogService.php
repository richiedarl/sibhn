<?php

namespace App\Services;

use App\Models\BlogAuditLog;
use App\Models\BlogPost;
use App\Models\Media;
use App\Models\User;
use App\Models\Video;
use App\Support\VideoPlatform;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\Request;

final class BlogService
{
    public static function recordAudit(
        BlogPost $post,
        ?User $actor,
        string $action,
        ?string $fromStatus = null,
        ?string $toStatus = null,
        ?string $notes = null
    ): void {
        BlogAuditLog::query()->create([
            'blog_post_id' => $post->id,
            'user_id' => $actor?->id,
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'notes' => $notes,
            'created_at' => now(),
        ]);
    }

    /**
     * Batch-hydrate Media and Video resources referenced inside a post's blocks (zero N+1 queries).
     *
     * @return list<array<string, mixed>>
     */
    public static function hydrateBlocks(BlogPost $post, bool $includeDraftVideos = false): array
    {
        $blocks = is_array($post->blocks) ? $post->blocks : [];
        $mediaIds = [];
        $videoIds = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }
            $type = $block['type'] ?? '';
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if ($type === 'image' && ! empty($data['media_id'])) {
                $mediaIds[] = (int) $data['media_id'];
            } elseif ($type === 'gallery' && is_array($data['items'] ?? null)) {
                foreach ($data['items'] as $item) {
                    if (! empty($item['media_id'])) {
                        $mediaIds[] = (int) $item['media_id'];
                    }
                }
            } elseif ($type === 'video' && ! empty($data['video_id'])) {
                $videoIds[] = (int) $data['video_id'];
            }
        }

        $mediaMap = $mediaIds !== []
            ? Media::query()->whereIn('id', array_values(array_unique($mediaIds)))->get()->keyBy('id')
            : collect();

        $videoMap = $videoIds !== []
            ? Video::query()
                ->when(! $includeDraftVideos, fn ($q) => $q->published())
                ->with(['thumbnail', 'programme', 'impactRecord', 'story'])
                ->whereIn('id', array_values(array_unique($videoIds)))
                ->get()
                ->keyBy('id')
            : collect();

        $hydrated = [];

        foreach ($blocks as $block) {
            if (! is_array($block)) {
                continue;
            }
            $type = $block['type'] ?? '';
            $data = is_array($block['data'] ?? null) ? $block['data'] : [];

            if ($type === 'image') {
                $media = ! empty($data['media_id']) ? $mediaMap->get((int) $data['media_id']) : null;
                $data['media'] = $media?->toPublicMediaArray();
            } elseif ($type === 'gallery') {
                $resolvedItems = [];
                foreach ((array) ($data['items'] ?? []) as $item) {
                    $media = ! empty($item['media_id']) ? $mediaMap->get((int) $item['media_id']) : null;
                    if ($media !== null) {
                        $mediaArray = $media->toPublicMediaArray();
                        if (! empty($item['alt'])) {
                            $mediaArray['alt'] = $item['alt'];
                        }
                        if (! empty($item['caption'])) {
                            $mediaArray['caption'] = $item['caption'];
                        }
                        $resolvedItems[] = $mediaArray;
                    }
                }
                $data['resolved_items'] = $resolvedItems;
            } elseif ($type === 'video') {
                $videoModel = ! empty($data['video_id']) ? $videoMap->get((int) $data['video_id']) : null;
                if ($videoModel !== null) {
                    $data['video_payload'] = $videoModel->toPublicArray();
                } elseif (! empty($data['video_url'])) {
                    $parsed = VideoPlatform::parse($data['video_url']);
                    if ($parsed !== null) {
                        $defaultThumb = VideoPlatform::defaultThumbnailUrl($parsed['provider'], $parsed['id']);
                        $data['video_payload'] = [
                            'id' => null,
                            'title' => $data['caption'] ?: $post->title,
                            'description' => $data['caption'] ?: null,
                            'provider' => $parsed['provider'],
                            'provider_label' => VideoPlatform::providerLabel($parsed['provider']),
                            'is_uploaded' => false,
                            'file_id' => $parsed['id'],
                            'embed_url' => VideoPlatform::embedUrl($parsed['provider'], $parsed['id']),
                            'watch_url' => VideoPlatform::watchUrl($parsed['provider'], $parsed['id']),
                            'year' => $post->effectiveDisplayDate()->year,
                            'display_date' => null,
                            'is_featured' => false,
                            'thumbnail' => $defaultThumb ? [
                                'src' => $defaultThumb,
                                'alt' => $data['caption'] ?: $post->title,
                                'width' => 480,
                                'height' => 360,
                            ] : null,
                            'programme_title' => null,
                        ];
                    }
                }
            }

            $hydrated[] = [
                'id' => $block['id'] ?? '',
                'type' => $type,
                'data' => $data,
            ];
        }

        return $hydrated;
    }

    /**
     * Resolve related published articles using manual associations first, then same category or tags.
     *
     * @return EloquentCollection<int, BlogPost>
     */
    public static function relatedPosts(BlogPost $post, int $limit = 3): EloquentCollection
    {
        $manual = $post->manualRelatedPosts()
            ->published()
            ->with(['category', 'primaryAuthor.photo', 'featuredMedia'])
            ->where('blog_posts.id', '!=', $post->id)
            ->limit($limit)
            ->get();

        if ($manual->count() >= $limit) {
            return $manual->take($limit);
        }

        $excludeIds = $manual->pluck('id')->push($post->id)->all();
        $needed = $limit - $manual->count();
        $tagIds = $post->tags->pluck('id')->all();

        $fallbackQuery = BlogPost::query()
            ->published()
            ->with(['category', 'primaryAuthor.photo', 'featuredMedia'])
            ->whereNotIn('id', $excludeIds)
            ->where(function ($q) use ($post, $tagIds): void {
                if ($post->category_id !== null) {
                    $q->where('category_id', $post->category_id);
                }
                if ($tagIds !== []) {
                    $method = $post->category_id !== null ? 'orWhereHas' : 'whereHas';
                    $q->{$method}('tags', static fn ($tq) => $tq->whereIn('blog_tags.id', $tagIds));
                }
            })
            ->ordered()
            ->limit($needed);

        $fallback = ($post->category_id !== null || $tagIds !== [])
            ? $fallbackQuery->get()
            : new EloquentCollection;

        if ($manual->count() + $fallback->count() < $limit) {
            $excludeIds = array_merge($excludeIds, $fallback->pluck('id')->all());
            $latestExtra = BlogPost::query()
                ->published()
                ->with(['category', 'primaryAuthor.photo', 'featuredMedia'])
                ->whereNotIn('id', $excludeIds)
                ->ordered()
                ->limit($limit - $manual->count() - $fallback->count())
                ->get();

            return $manual->concat($fallback)->concat($latestExtra);
        }

        return $manual->concat($fallback);
    }

    /**
     * Session-guarded unique view increment so simple page refreshes do not inflate metrics.
     */
    public static function recordView(BlogPost $post, Request $request): void
    {
        if (! $post->isPubliclyVisible() || ! $request->hasSession()) {
            return;
        }

        $sessionKey = 'sibhn_blog_viewed_'.$post->id;
        if ($request->session()->has($sessionKey)) {
            return;
        }

        $post->increment('view_count');
        $post->refresh();
        $request->session()->put($sessionKey, now()->timestamp);
    }

    /**
     * Build Year/Month archive buckets across published posts in a SQLite/MySQL-agnostic way.
     *
     * @return list<array{key: string, label: string, count: int}>
     */
    public static function archiveBuckets(): array
    {
        $posts = BlogPost::query()
            ->published()
            ->orderByDesc('published_at')
            ->get(['id', 'published_at', 'created_at']);

        $buckets = [];

        foreach ($posts as $post) {
            $date = $post->effectiveDisplayDate();
            $key = $date->format('Y-m');
            if (! isset($buckets[$key])) {
                $buckets[$key] = [
                    'key' => $key,
                    'label' => $date->format('F Y'),
                    'count' => 0,
                ];
            }
            $buckets[$key]['count']++;
        }

        return array_values($buckets);
    }

    /**
     * Build SEO metadata and Schema.org JSON-LD payloads for an article.
     *
     * @param  array<string, mixed>  $organisation
     * @return array<string, mixed>
     */
    public static function seoPayload(BlogPost $post, array $organisation): array
    {
        $canonicalUrl = $post->canonical_url ?: route('blog.show', $post->slug);
        $title = $post->seo_title ?: $post->title.' | SIBHN Blog';
        $description = $post->seo_description ?: ($post->excerpt ?: ($organisation['seo_default_description'] ?? ''));
        $ogTitle = $post->og_title ?: $post->seo_title ?: $post->title;
        $ogDescription = $post->og_description ?: $description;

        $ogMedia = $post->ogMedia ?? $post->featuredMedia;
        $ogImageUrl = $ogMedia?->url();

        $publishedIso = $post->effectiveDisplayDate()->toIso8601String();
        $modifiedIso = $post->effectiveUpdatedDate()->toIso8601String();

        $articleSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BlogPosting',
            'headline' => $post->title,
            'description' => $description,
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => $canonicalUrl,
            ],
            'datePublished' => $publishedIso,
            'dateModified' => $modifiedIso,
            'publisher' => [
                '@type' => 'Organization',
                'name' => $organisation['name'] ?? 'Social Impact for Better Humanity Network (SIBHN)',
                'url' => route('home'),
                'logo' => [
                    '@type' => 'ImageObject',
                    'url' => ! empty($organisation['logo']['src']) ? asset($organisation['logo']['src']) : asset('images/logo.png'),
                ],
            ],
        ];

        if ($ogImageUrl !== null) {
            $articleSchema['image'] = [$ogImageUrl];
        }

        if ($post->primaryAuthor !== null && $post->primaryAuthor->is_active) {
            $authorNode = [
                '@type' => 'Person',
                'name' => $post->primaryAuthor->name,
                'url' => route('blog.author', $post->primaryAuthor->slug),
            ];
            if ($post->primaryAuthor->role_title) {
                $authorNode['jobTitle'] = $post->primaryAuthor->role_title;
            }
            $articleSchema['author'] = $authorNode;
        }

        if ($post->category !== null) {
            $articleSchema['articleSection'] = $post->category->name;
        }

        $breadcrumbs = [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Home',
                'item' => route('home'),
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Blog',
                'item' => route('blog.index'),
            ],
        ];

        $position = 3;
        if ($post->category !== null && $post->category->is_active) {
            $breadcrumbs[] = [
                '@type' => 'ListItem',
                'position' => $position++,
                'name' => $post->category->name,
                'item' => route('blog.category', $post->category->slug),
            ];
        }

        $breadcrumbs[] = [
            '@type' => 'ListItem',
            'position' => $position,
            'name' => $post->title,
            'item' => $canonicalUrl,
        ];

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => $breadcrumbs,
        ];

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonicalUrl,
            'robots' => $post->allow_indexing ? 'index,follow' : 'noindex,nofollow',
            'og_title' => $ogTitle,
            'og_description' => $ogDescription,
            'og_image' => $ogImageUrl,
            'published_iso' => $publishedIso,
            'modified_iso' => $modifiedIso,
            'article_schema' => $articleSchema,
            'breadcrumb_schema' => $breadcrumbSchema,
        ];
    }
}
