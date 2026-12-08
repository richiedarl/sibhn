<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BlogAuthor extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'role_title',
        'bio',
        'media_id',
        'website_url',
        'social_links',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'social_links' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('name');
    }

    public function photo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function primaryPosts(): HasMany
    {
        return $this->hasMany(BlogPost::class, 'primary_author_id');
    }

    public function contributedPosts(): BelongsToMany
    {
        return $this->belongsToMany(BlogPost::class, 'blog_post_contributors', 'blog_author_id', 'blog_post_id')
            ->withPivot(['contribution_role', 'sort_order']);
    }

    /**
     * Normalized safe social links configured explicitly in the CMS.
     *
     * @return array<string, string>
     */
    public function safeSocialLinks(): array
    {
        $links = is_array($this->social_links) ? $this->social_links : [];
        $safe = [];

        foreach ($links as $label => $url) {
            if (! is_string($url)) {
                continue;
            }
            $trimmed = trim($url);
            if ($trimmed !== '' && preg_match('#^https?://#i', $trimmed) === 1) {
                $safe[ucfirst((string) $label)] = $trimmed;
            }
        }

        return $safe;
    }
}
