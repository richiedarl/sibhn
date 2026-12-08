<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

class BlogPost extends Model
{
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING_REVIEW = 'pending_review';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_PUBLISHED = 'published';

    public const STATUSES = [
        self::STATUS_DRAFT => 'Draft',
        self::STATUS_PENDING_REVIEW => 'Pending Review',
        self::STATUS_APPROVED => 'Approved',
        self::STATUS_SCHEDULED => 'Scheduled',
        self::STATUS_PUBLISHED => 'Published',
    ];

    protected $fillable = [
        'title',
        'slug',
        'excerpt',
        'blocks',
        'rendered_text',
        'featured_media_id',
        'featured_image_caption',
        'featured_image_alt',
        'category_id',
        'primary_author_id',
        'programme_id',
        'status',
        'is_featured',
        'allow_indexing',
        'scheduled_for',
        'published_at',
        'content_updated_at',
        'reading_time_minutes',
        'view_count',
        'seo_title',
        'seo_description',
        'canonical_url',
        'og_title',
        'og_description',
        'og_media_id',
        'created_by',
        'updated_by',
        'reviewed_by',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'blocks' => 'array',
            'is_featured' => 'boolean',
            'allow_indexing' => 'boolean',
            'scheduled_for' => 'datetime',
            'published_at' => 'datetime',
            'content_updated_at' => 'datetime',
            'approved_at' => 'datetime',
            'reading_time_minutes' => 'integer',
            'view_count' => 'integer',
        ];
    }

    /**
     * Restrict queries strictly to live, publicly visible published posts.
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PUBLISHED)
            ->where(function (Builder $q): void {
                $q->whereNull('published_at')
                    ->orWhere('published_at', '<=', now());
            });
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query
            ->orderByDesc('is_featured')
            ->orderByDesc('published_at')
            ->orderByDesc('id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(BlogCategory::class, 'category_id');
    }

    public function primaryAuthor(): BelongsTo
    {
        return $this->belongsTo(BlogAuthor::class, 'primary_author_id');
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class, 'programme_id');
    }

    public function featuredMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'featured_media_id');
    }

    public function ogMedia(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'og_media_id');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(BlogTag::class, 'blog_post_tag', 'blog_post_id', 'blog_tag_id');
    }

    public function contributors(): BelongsToMany
    {
        return $this->belongsToMany(BlogAuthor::class, 'blog_post_contributors', 'blog_post_id', 'blog_author_id')
            ->withPivot(['contribution_role', 'sort_order'])
            ->orderBy('blog_post_contributors.sort_order');
    }

    public function manualRelatedPosts(): BelongsToMany
    {
        return $this->belongsToMany(self::class, 'blog_post_relations', 'blog_post_id', 'related_post_id')
            ->withPivot('sort_order')
            ->orderBy('blog_post_relations.sort_order');
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(BlogPostSlugRedirect::class, 'blog_post_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(BlogAuditLog::class, 'blog_post_id')->latest('created_at')->latest('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function isPubliclyVisible(): bool
    {
        if ($this->trashed() || $this->status !== self::STATUS_PUBLISHED) {
            return false;
        }

        return $this->published_at === null || $this->published_at->lessThanOrEqualTo(now());
    }

    public function statusLabel(): string
    {
        if ($this->trashed()) {
            return 'Archived';
        }

        return self::STATUSES[$this->status] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function effectiveDisplayDate(): Carbon
    {
        return $this->published_at ?? $this->created_at ?? now();
    }

    public function effectiveUpdatedDate(): Carbon
    {
        return $this->content_updated_at ?? $this->updated_at ?? $this->effectiveDisplayDate();
    }
}
