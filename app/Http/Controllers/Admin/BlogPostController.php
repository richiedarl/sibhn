<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogPostSlugRedirect;
use App\Models\BlogTag;
use App\Models\Media;
use App\Models\Programme;
use App\Models\Video;
use App\Services\BlogService;
use App\Services\PublicContentService;
use App\Support\BlogBlockSanitizer;
use App\Support\MediaUploadHelper;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BlogPostController extends Controller
{
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', BlogPost::class);

        $search = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', 'all');
        $categoryId = (string) $request->query('category', 'all');
        $authorId = (string) $request->query('author', 'all');

        $query = BlogPost::query()->with(['category', 'primaryAuthor', 'featuredMedia', 'tags']);

        if ($status === 'archived') {
            $query->onlyTrashed();
        } elseif (array_key_exists($status, BlogPost::STATUSES)) {
            $query->where('status', $status);
        } elseif ($status === 'featured') {
            $query->where('is_featured', true);
        }

        if (ctype_digit($categoryId)) {
            $query->where('category_id', (int) $categoryId);
        }

        if (ctype_digit($authorId)) {
            $query->where('primary_author_id', (int) $authorId);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('rendered_text', 'like', "%{$search}%");
            });
        }

        $posts = $query
            ->orderByDesc('is_featured')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.blog.posts.index', [
            'posts' => $posts,
            'search' => $search,
            'status' => $status,
            'categoryId' => $categoryId,
            'authorId' => $authorId,
            'categories' => BlogCategory::query()->ordered()->get(),
            'authors' => BlogAuthor::query()->ordered()->get(),
            'statuses' => BlogPost::STATUSES,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', BlogPost::class);

        $post = new BlogPost([
            'status' => BlogPost::STATUS_DRAFT,
            'allow_indexing' => true,
            'blocks' => [
                ['id' => 'blk_intro', 'type' => 'paragraph', 'data' => ['html' => '']],
            ],
        ]);

        return view('admin.blog.posts.form', array_merge(
            ['post' => $post, 'isEdit' => false],
            $this->formLookups()
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', BlogPost::class);

        $validated = $this->validatePost($request);
        $targetStatus = $this->resolveTargetStatus($request, $validated['status'] ?? BlogPost::STATUS_DRAFT);

        $post = DB::transaction(function () use ($request, $validated, $targetStatus): BlogPost {
            $user = $request->user();
            $featuredMediaId = $this->resolveMediaId($request, 'image_upload', 'featured_media_id', $validated['title'], $validated['image_alt_text'] ?? null);
            $ogMediaId = $this->resolveMediaId($request, 'og_image_upload', 'og_media_id', $validated['title'].' OG Image', null);

            $blocks = $this->extractAndSanitizeBlocks($request);
            $analysis = BlogBlockSanitizer::analyze($blocks, $validated['title'], $validated['excerpt'] ?? null);

            [$publishedAt, $scheduledFor, $contentUpdatedAt] = $this->resolveDates($validated, $targetStatus);

            $post = BlogPost::query()->create([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'excerpt' => ($validated['excerpt'] ?? null) ?: null,
                'blocks' => $blocks,
                'rendered_text' => $analysis['plain_text'],
                'reading_time_minutes' => $analysis['reading_time_minutes'],
                'featured_media_id' => $featuredMediaId,
                'featured_image_caption' => ($validated['featured_image_caption'] ?? null) ?: null,
                'featured_image_alt' => ($validated['featured_image_alt'] ?? null) ?: null,
                'category_id' => ($validated['category_id'] ?? null) ?: null,
                'primary_author_id' => ($validated['primary_author_id'] ?? null) ?: null,
                'programme_id' => ($validated['programme_id'] ?? null) ?: null,
                'status' => $targetStatus,
                'is_featured' => $user->isSuperAdmin() && $request->boolean('is_featured'),
                'allow_indexing' => $request->has('allow_indexing') ? $request->boolean('allow_indexing') : true,
                'scheduled_for' => $scheduledFor,
                'published_at' => $publishedAt,
                'content_updated_at' => $contentUpdatedAt,
                'seo_title' => ($validated['seo_title'] ?? null) ?: null,
                'seo_description' => ($validated['seo_description'] ?? null) ?: null,
                'canonical_url' => ($validated['canonical_url'] ?? null) ?: null,
                'og_title' => ($validated['og_title'] ?? null) ?: null,
                'og_description' => ($validated['og_description'] ?? null) ?: null,
                'og_media_id' => $ogMediaId,
                'created_by' => $user->id,
                'updated_by' => $user->id,
                'reviewed_by' => $targetStatus === BlogPost::STATUS_PENDING_REVIEW ? $user->id : null,
                'approved_by' => in_array($targetStatus, [BlogPost::STATUS_APPROVED, BlogPost::STATUS_PUBLISHED, BlogPost::STATUS_SCHEDULED], true) ? $user->id : null,
                'approved_at' => in_array($targetStatus, [BlogPost::STATUS_APPROVED, BlogPost::STATUS_PUBLISHED, BlogPost::STATUS_SCHEDULED], true) ? now() : null,
            ]);

            $this->syncRelations($post, $request);
            BlogService::recordAudit($post, $user, 'created', null, $targetStatus, 'Article created.');

            return $post;
        });

        return redirect()
            ->route('admin.blog.posts.edit', $post)
            ->with('status', "Article \"{$post->title}\" saved as {$post->statusLabel()}.");
    }

    public function edit(BlogPost $post): View
    {
        Gate::authorize('update', $post);

        $post->load([
            'category',
            'primaryAuthor',
            'featuredMedia',
            'ogMedia',
            'tags',
            'contributors',
            'manualRelatedPosts',
            'auditLogs.user',
        ]);

        return view('admin.blog.posts.form', array_merge(
            ['post' => $post, 'isEdit' => true],
            $this->formLookups($post->id)
        ));
    }

    public function update(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('update', $post);

        $validated = $this->validatePost($request, $post);
        $targetStatus = $this->resolveTargetStatus($request, $validated['status'] ?? $post->status);

        DB::transaction(function () use ($request, $post, $validated, $targetStatus): void {
            $user = $request->user();
            $oldStatus = $post->status;
            $oldSlug = $post->slug;

            $featuredMediaId = $this->resolveMediaId($request, 'image_upload', 'featured_media_id', $validated['title'], $validated['image_alt_text'] ?? null);
            $ogMediaId = $this->resolveMediaId($request, 'og_image_upload', 'og_media_id', $validated['title'].' OG Image', null);

            $blocks = $this->extractAndSanitizeBlocks($request);
            $analysis = BlogBlockSanitizer::analyze($blocks, $validated['title'], $validated['excerpt'] ?? null);

            [$publishedAt, $scheduledFor, $contentUpdatedAt] = $this->resolveDates($validated, $targetStatus, $post);

            if ($oldSlug !== $validated['slug'] && $oldStatus === BlogPost::STATUS_PUBLISHED) {
                BlogPostSlugRedirect::query()->updateOrCreate(
                    ['old_slug' => $oldSlug],
                    ['blog_post_id' => $post->id]
                );
            }

            $post->update([
                'title' => $validated['title'],
                'slug' => $validated['slug'],
                'excerpt' => ($validated['excerpt'] ?? null) ?: null,
                'blocks' => $blocks,
                'rendered_text' => $analysis['plain_text'],
                'reading_time_minutes' => $analysis['reading_time_minutes'],
                'featured_media_id' => $featuredMediaId,
                'featured_image_caption' => ($validated['featured_image_caption'] ?? null) ?: null,
                'featured_image_alt' => ($validated['featured_image_alt'] ?? null) ?: null,
                'category_id' => ($validated['category_id'] ?? null) ?: null,
                'primary_author_id' => ($validated['primary_author_id'] ?? null) ?: null,
                'programme_id' => ($validated['programme_id'] ?? null) ?: null,
                'status' => $targetStatus,
                'is_featured' => $user->isSuperAdmin() ? $request->boolean('is_featured') : $post->is_featured,
                'allow_indexing' => $request->has('allow_indexing') ? $request->boolean('allow_indexing') : $post->allow_indexing,
                'scheduled_for' => $scheduledFor,
                'published_at' => $publishedAt,
                'content_updated_at' => $contentUpdatedAt,
                'seo_title' => ($validated['seo_title'] ?? null) ?: null,
                'seo_description' => ($validated['seo_description'] ?? null) ?: null,
                'canonical_url' => ($validated['canonical_url'] ?? null) ?: null,
                'og_title' => ($validated['og_title'] ?? null) ?: null,
                'og_description' => ($validated['og_description'] ?? null) ?: null,
                'og_media_id' => $ogMediaId,
                'updated_by' => $user->id,
                'reviewed_by' => $targetStatus === BlogPost::STATUS_PENDING_REVIEW ? $user->id : $post->reviewed_by,
                'approved_by' => in_array($targetStatus, [BlogPost::STATUS_APPROVED, BlogPost::STATUS_PUBLISHED, BlogPost::STATUS_SCHEDULED], true) ? ($post->approved_by ?? $user->id) : $post->approved_by,
                'approved_at' => in_array($targetStatus, [BlogPost::STATUS_APPROVED, BlogPost::STATUS_PUBLISHED, BlogPost::STATUS_SCHEDULED], true) ? ($post->approved_at ?? now()) : $post->approved_at,
            ]);

            $this->syncRelations($post, $request);
            BlogService::recordAudit($post, $user, $oldStatus !== $targetStatus ? 'status_changed' : 'updated', $oldStatus, $targetStatus, 'Article changes saved.');
        });

        return redirect()
            ->route('admin.blog.posts.edit', $post)
            ->with('status', "Article \"{$post->title}\" updated.");
    }

    public function preview(BlogPost $post): View
    {
        Gate::authorize('preview', $post);

        $post->load([
            'category.parent',
            'primaryAuthor.photo',
            'contributors.photo',
            'featuredMedia',
            'ogMedia',
            'tags',
            'programme',
        ]);

        $organisation = PublicContentService::organisation();

        return view('pages.blog.show', [
            'post' => $post,
            'blocks' => BlogService::hydrateBlocks($post, true),
            'relatedPosts' => BlogService::relatedPosts($post, 3),
            'seo' => BlogService::seoPayload($post, $organisation),
            'isPreview' => true,
        ]);
    }

    public function submitReview(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('submitReview', $post);

        $old = $post->status;
        $post->update([
            'status' => BlogPost::STATUS_PENDING_REVIEW,
            'reviewed_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);

        BlogService::recordAudit($post, $request->user(), 'submitted_review', $old, BlogPost::STATUS_PENDING_REVIEW, 'Submitted for editorial review.');

        return back()->with('status', "Article \"{$post->title}\" submitted for review.");
    }

    public function approve(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('approve', $post);

        $old = $post->status;
        $post->update([
            'status' => BlogPost::STATUS_APPROVED,
            'approved_by' => $request->user()->id,
            'approved_at' => now(),
            'updated_by' => $request->user()->id,
        ]);

        BlogService::recordAudit($post, $request->user(), 'approved', $old, BlogPost::STATUS_APPROVED, 'Approved by Super Administrator.');

        return back()->with('status', "Article \"{$post->title}\" approved.");
    }

    public function publish(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('publish', $post);

        $old = $post->status;
        $publishAt = $post->published_at ?? now();
        $post->update([
            'status' => BlogPost::STATUS_PUBLISHED,
            'published_at' => $publishAt,
            'scheduled_for' => null,
            'approved_by' => $post->approved_by ?? $request->user()->id,
            'approved_at' => $post->approved_at ?? now(),
            'updated_by' => $request->user()->id,
        ]);

        BlogService::recordAudit($post, $request->user(), 'published', $old, BlogPost::STATUS_PUBLISHED, 'Published immediately.');

        return back()->with('status', "Article \"{$post->title}\" published.");
    }

    public function schedule(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('schedule', $post);

        $data = $request->validate([
            'scheduled_for' => ['required', 'date', 'after:now'],
        ]);

        $scheduledTime = Carbon::parse($data['scheduled_for']);
        $old = $post->status;

        $post->update([
            'status' => BlogPost::STATUS_SCHEDULED,
            'scheduled_for' => $scheduledTime,
            'published_at' => $scheduledTime,
            'approved_by' => $post->approved_by ?? $request->user()->id,
            'approved_at' => $post->approved_at ?? now(),
            'updated_by' => $request->user()->id,
        ]);

        BlogService::recordAudit($post, $request->user(), 'scheduled', $old, BlogPost::STATUS_SCHEDULED, 'Scheduled for '.$scheduledTime->toDateTimeString().'.');

        return back()->with('status', "Article \"{$post->title}\" scheduled for {$scheduledTime->format('j M Y H:i')}.");
    }

    public function unpublish(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('unpublish', $post);

        $old = $post->status;
        $post->update([
            'status' => BlogPost::STATUS_DRAFT,
            'scheduled_for' => null,
            'updated_by' => $request->user()->id,
        ]);

        BlogService::recordAudit($post, $request->user(), 'unpublished', $old, BlogPost::STATUS_DRAFT, 'Moved back to Draft.');

        return back()->with('status', "Article \"{$post->title}\" unpublished to Draft.");
    }

    public function toggleFeature(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('feature', $post);

        $next = ! $post->is_featured;
        $post->update(['is_featured' => $next, 'updated_by' => $request->user()->id]);
        BlogService::recordAudit($post, $request->user(), $next ? 'featured' : 'unfeatured', $post->status, $post->status);

        return back()->with('status', 'Article "'.$post->title.'" '.($next ? 'marked as featured.' : 'removed from featured.'));
    }

    public function duplicate(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('duplicate', $post);

        $copy = DB::transaction(function () use ($request, $post): BlogPost {
            $post->load(['tags', 'contributors', 'manualRelatedPosts']);

            $baseSlug = Str::slug($post->slug.'-copy') ?: 'article-copy';
            $uniqueSlug = $baseSlug;
            $suffix = 2;
            while (BlogPost::withTrashed()->where('slug', $uniqueSlug)->exists()) {
                $uniqueSlug = $baseSlug.'-'.$suffix++;
            }

            $copy = BlogPost::query()->create([
                'title' => $post->title.' (Copy)',
                'slug' => $uniqueSlug,
                'excerpt' => $post->excerpt,
                'blocks' => $post->blocks,
                'rendered_text' => $post->rendered_text,
                'reading_time_minutes' => $post->reading_time_minutes,
                'featured_media_id' => $post->featured_media_id,
                'featured_image_caption' => $post->featured_image_caption,
                'featured_image_alt' => $post->featured_image_alt,
                'category_id' => $post->category_id,
                'primary_author_id' => $post->primary_author_id,
                'programme_id' => $post->programme_id,
                'status' => BlogPost::STATUS_DRAFT,
                'is_featured' => false,
                'allow_indexing' => $post->allow_indexing,
                'seo_title' => $post->seo_title,
                'seo_description' => $post->seo_description,
                'og_title' => $post->og_title,
                'og_description' => $post->og_description,
                'og_media_id' => $post->og_media_id,
                'created_by' => $request->user()->id,
                'updated_by' => $request->user()->id,
            ]);

            $copy->tags()->sync($post->tags->pluck('id')->all());
            foreach ($post->contributors as $contributor) {
                $copy->contributors()->attach($contributor->id, [
                    'contribution_role' => $contributor->pivot->contribution_role,
                    'sort_order' => $contributor->pivot->sort_order,
                ]);
            }

            BlogService::recordAudit($copy, $request->user(), 'duplicated', null, BlogPost::STATUS_DRAFT, "Duplicated from article #{$post->id}.");

            return $copy;
        });

        return redirect()
            ->route('admin.blog.posts.edit', $copy)
            ->with('status', "Article duplicated as draft: \"{$copy->title}\".");
    }

    public function destroy(Request $request, BlogPost $post): RedirectResponse
    {
        Gate::authorize('delete', $post);

        $old = $post->status;
        $title = $post->title;
        $post->delete();
        BlogService::recordAudit($post, $request->user(), 'archived', $old, 'archived', 'Soft-deleted / archived.');

        return redirect()
            ->route('admin.blog.posts.index')
            ->with('status', "Article \"{$title}\" archived.");
    }

    public function restore(Request $request, int $id): RedirectResponse
    {
        $post = BlogPost::onlyTrashed()->findOrFail($id);
        Gate::authorize('restore', $post);

        $post->restore();
        BlogService::recordAudit($post, $request->user(), 'restored', 'archived', $post->status, 'Restored from archive.');

        return redirect()
            ->route('admin.blog.posts.index')
            ->with('status', "Article \"{$post->title}\" restored.");
    }

    public function uploadEditorMedia(Request $request): JsonResponse
    {
        Gate::authorize('create', BlogPost::class);

        $validated = $request->validate([
            'image' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'caption' => ['nullable', 'string', 'max:255'],
        ]);

        $media = MediaUploadHelper::storeImage(
            $request->file('image'),
            ($validated['alt_text'] ?? null) ?: 'SIBHN Blog Image',
            null,
            $validated['caption'] ?? null,
            $request->user()?->id
        );

        return response()->json([
            'id' => $media->id,
            'url' => $media->url(),
            'title' => $media->title,
            'alt' => $media->alt_text,
            'caption' => $media->caption,
        ]);
    }

    public function quickCreateCategory(Request $request): JsonResponse
    {
        Gate::authorize('create', BlogCategory::class);

        $rawSlug = Str::slug($request->input('slug') ?: $request->input('name'));
        $request->merge(['slug' => $rawSlug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:140', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:blog_categories,slug'],
        ]);

        $category = BlogCategory::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
            'is_active' => true,
            'sort_order' => ((int) BlogCategory::query()->max('sort_order')) + 1,
        ]);

        return response()->json([
            'id' => $category->id,
            'name' => $category->name,
            'slug' => $category->slug,
        ], 201);
    }

    public function quickCreateTag(Request $request): JsonResponse
    {
        Gate::authorize('create', BlogTag::class);

        $rawSlug = Str::slug($request->input('slug') ?: $request->input('name'));
        $request->merge(['slug' => $rawSlug]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'unique:blog_tags,slug'],
        ]);

        $tag = BlogTag::query()->create([
            'name' => $validated['name'],
            'slug' => $validated['slug'],
        ]);

        return response()->json([
            'id' => $tag->id,
            'name' => $tag->name,
            'slug' => $tag->slug,
        ], 201);
    }

    /**
     * @return array<string, mixed>
     */
    private function formLookups(?int $excludePostId = null): array
    {
        return [
            'categories' => BlogCategory::query()->ordered()->get(),
            'tags' => BlogTag::query()->ordered()->get(),
            'authors' => BlogAuthor::query()->ordered()->get(),
            'programmes' => Programme::query()->ordered()->get(),
            'mediaItems' => Media::query()->latest()->get(),
            'publishedVideos' => Video::query()->with(['thumbnail', 'programme'])->ordered()->get(),
            'relatedCandidates' => BlogPost::query()
                ->when($excludePostId !== null, fn ($q) => $q->where('id', '!=', $excludePostId))
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->limit(80)
                ->get(['id', 'title', 'status', 'published_at']),
            'statuses' => BlogPost::STATUSES,
        ];
    }

    private function resolveTargetStatus(Request $request, string $requestedStatus): string
    {
        $action = trim((string) $request->input('workflow_action', ''));

        $mapped = match ($action) {
            'save_draft' => BlogPost::STATUS_DRAFT,
            'submit_review' => BlogPost::STATUS_PENDING_REVIEW,
            'approve' => BlogPost::STATUS_APPROVED,
            'schedule' => BlogPost::STATUS_SCHEDULED,
            'publish' => BlogPost::STATUS_PUBLISHED,
            default => $requestedStatus,
        };

        if (! array_key_exists($mapped, BlogPost::STATUSES)) {
            $mapped = BlogPost::STATUS_DRAFT;
        }

        if (! $request->user()->isSuperAdmin() && in_array($mapped, [BlogPost::STATUS_APPROVED, BlogPost::STATUS_SCHEDULED, BlogPost::STATUS_PUBLISHED], true)) {
            abort(403, 'Content Editors cannot approve, schedule, or publish articles.');
        }

        return $mapped;
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePost(Request $request, ?BlogPost $existing = null): array
    {
        $rawSlug = Str::slug($request->input('slug') ?: $request->input('title'));
        $request->merge(['slug' => $rawSlug]);

        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'required',
                'string',
                'max:255',
                'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/',
                Rule::unique('blog_posts', 'slug')->ignore($existing?->id),
            ],
            'excerpt' => ['nullable', 'string', 'max:1200'],
            'blocks_json' => ['nullable', 'string'],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'image_alt_text' => ['nullable', 'string', 'max:255'],
            'featured_image_caption' => ['nullable', 'string', 'max:255'],
            'featured_image_alt' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:blog_categories,id'],
            'primary_author_id' => ['nullable', 'integer', 'exists:blog_authors,id'],
            'programme_id' => ['nullable', 'integer', 'exists:programmes,id'],
            'status' => ['nullable', Rule::in(array_keys(BlogPost::STATUSES))],
            'scheduled_for' => ['nullable', 'date'],
            'published_at' => ['nullable', 'date'],
            'content_updated_at' => ['nullable', 'date'],
            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_title' => ['nullable', 'string', 'max:255'],
            'og_description' => ['nullable', 'string', 'max:500'],
            'og_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'og_image_upload' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'mimetypes:image/jpeg,image/png,image/webp', 'max:4096'],
            'tag_ids' => ['nullable', 'array'],
            'tag_ids.*' => ['integer', 'exists:blog_tags,id'],
            'contributor_ids' => ['nullable', 'array'],
            'contributor_ids.*' => ['integer', 'exists:blog_authors,id'],
            'related_post_ids' => ['nullable', 'array'],
            'related_post_ids.*' => ['integer', 'exists:blog_posts,id'],
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractAndSanitizeBlocks(Request $request): array
    {
        $raw = $request->input('blocks');
        if (! is_array($raw)) {
            $json = (string) $request->input('blocks_json', '[]');
            $decoded = json_decode($json, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        return BlogBlockSanitizer::sanitizeBlocks($raw);
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{0: ?Carbon, 1: ?Carbon, 2: ?Carbon}
     */
    private function resolveDates(array $validated, string $status, ?BlogPost $existing = null): array
    {
        $publishedAt = ! empty($validated['published_at'])
            ? Carbon::parse($validated['published_at'])
            : ($existing?->published_at);

        $scheduledFor = ! empty($validated['scheduled_for'])
            ? Carbon::parse($validated['scheduled_for'])
            : ($existing?->scheduled_for);

        $contentUpdatedAt = ! empty($validated['content_updated_at'])
            ? Carbon::parse($validated['content_updated_at'])
            : ($existing?->content_updated_at);

        if ($status === BlogPost::STATUS_PUBLISHED) {
            $publishedAt = $publishedAt ?? now();
            $scheduledFor = null;
        } elseif ($status === BlogPost::STATUS_SCHEDULED) {
            $scheduledFor = $scheduledFor ?? $publishedAt ?? now()->addHour();
            $publishedAt = $scheduledFor;
        }

        return [$publishedAt, $scheduledFor, $contentUpdatedAt];
    }

    private function resolveMediaId(Request $request, string $uploadKey, string $fieldKey, string $fallbackTitle, ?string $altText): ?int
    {
        if ($request->hasFile($uploadKey)) {
            $media = MediaUploadHelper::storeImage(
                $request->file($uploadKey),
                $altText ?: $fallbackTitle,
                $fallbackTitle,
                null,
                $request->user()?->id
            );

            return $media->id;
        }

        $value = $request->input($fieldKey);

        return is_numeric($value) && (int) $value > 0 ? (int) $value : null;
    }

    private function syncRelations(BlogPost $post, Request $request): void
    {
        $tagIds = array_values(array_unique(array_map('intval', (array) $request->input('tag_ids', []))));
        $post->tags()->sync($tagIds);

        $contributorIds = array_values(array_unique(array_filter(
            array_map('intval', (array) $request->input('contributor_ids', [])),
            static fn (int $id): bool => $id > 0 && $id !== (int) $post->primary_author_id
        )));

        $contributorPivot = [];
        foreach ($contributorIds as $index => $authorId) {
            $contributorPivot[$authorId] = [
                'contribution_role' => 'Contributor',
                'sort_order' => $index,
            ];
        }
        $post->contributors()->sync($contributorPivot);

        $relatedIds = array_values(array_unique(array_filter(
            array_map('intval', (array) $request->input('related_post_ids', [])),
            static fn (int $id): bool => $id > 0 && $id !== $post->id
        )));

        $relatedPivot = [];
        foreach (array_slice($relatedIds, 0, 5) as $index => $relId) {
            $relatedPivot[$relId] = ['sort_order' => $index];
        }
        $post->manualRelatedPosts()->sync($relatedPivot);
    }
}
