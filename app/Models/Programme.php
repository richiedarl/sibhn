<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Programme extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'number',
        'title',
        'short_title',
        'slug',
        'summary',
        'overview',
        'objectives',
        'activities',
        'beneficiaries',
        'sdgs',
        'media_id',
        'sort_order',
        'is_published',
        'seo_title',
        'seo_description',
    ];

    protected function casts(): array
    {
        return [
            'objectives' => 'array',
            'activities' => 'array',
            'sdgs' => 'array',
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'media_id');
    }

    public function stories(): HasMany
    {
        return $this->hasMany(Story::class, 'programme_id');
    }

    public function impactRecords(): HasMany
    {
        return $this->hasMany(ImpactRecord::class, 'programme_id');
    }

    public function slugRedirects(): HasMany
    {
        return $this->hasMany(ProgrammeSlugRedirect::class, 'programme_id');
    }

    public function videos(): HasMany
    {
        return $this->hasMany(Video::class, 'programme_id');
    }
}
