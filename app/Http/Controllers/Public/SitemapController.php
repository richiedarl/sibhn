<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogTag;
use App\Models\GalleryFolder;
use App\Models\Programme;
use App\Models\Story;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Schema;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $urls = [];

        foreach ([
            route('home') => '1.0',
            route('about') => '0.8',
            route('programmes.index') => '0.9',
            route('impact') => '0.8',
            route('gallery') => '0.8',
            route('stories.index') => '0.8',
            route('blog.index') => '0.9',
            route('get-involved') => '0.8',
            route('contact') => '0.7',
        ] as $loc => $priority) {
            $urls[] = [
                'loc' => $loc,
                'lastmod' => null,
                'priority' => $priority,
            ];
        }

        if (Schema::hasTable('programmes')) {
            Programme::query()->published()->get(['slug', 'updated_at'])->each(function (Programme $p) use (&$urls): void {
                $urls[] = [
                    'loc' => route('programmes.show', $p->slug),
                    'lastmod' => $p->updated_at?->toAtomString(),
                    'priority' => '0.8',
                ];
            });
        }

        if (Schema::hasTable('stories')) {
            Story::query()->published()->get(['slug', 'updated_at'])->each(function (Story $s) use (&$urls): void {
                $urls[] = [
                    'loc' => route('stories.show', $s->slug),
                    'lastmod' => $s->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            });
        }

        if (Schema::hasTable('blog_posts')) {
            BlogPost::query()
                ->published()
                ->where('allow_indexing', true)
                ->ordered()
                ->get(['slug', 'updated_at', 'content_updated_at', 'published_at'])
                ->each(function (BlogPost $post) use (&$urls): void {
                    $urls[] = [
                        'loc' => route('blog.show', $post->slug),
                        'lastmod' => $post->effectiveUpdatedDate()->toAtomString(),
                        'priority' => '0.8',
                    ];
                });
        }

        if (Schema::hasTable('blog_categories')) {
            BlogCategory::query()->active()->get(['slug', 'updated_at'])->each(function (BlogCategory $cat) use (&$urls): void {
                $urls[] = [
                    'loc' => route('blog.category', $cat->slug),
                    'lastmod' => $cat->updated_at?->toAtomString(),
                    'priority' => '0.6',
                ];
            });
        }

        if (Schema::hasTable('blog_tags')) {
            BlogTag::query()->get(['slug', 'updated_at'])->each(function (BlogTag $tag) use (&$urls): void {
                $urls[] = [
                    'loc' => route('blog.tag', $tag->slug),
                    'lastmod' => $tag->updated_at?->toAtomString(),
                    'priority' => '0.5',
                ];
            });
        }

        if (Schema::hasTable('blog_authors')) {
            BlogAuthor::query()->active()->get(['slug', 'updated_at'])->each(function (BlogAuthor $author) use (&$urls): void {
                $urls[] = [
                    'loc' => route('blog.author', $author->slug),
                    'lastmod' => $author->updated_at?->toAtomString(),
                    'priority' => '0.6',
                ];
            });
        }

        if (Schema::hasTable('gallery_folders')) {
            GalleryFolder::query()->published()->ordered()->get(['slug', 'updated_at'])->each(function (GalleryFolder $folder) use (&$urls): void {
                $urls[] = [
                    'loc' => route('gallery', $folder->slug),
                    'lastmod' => $folder->updated_at?->toAtomString(),
                    'priority' => '0.7',
                ];
            });
        }

        $xml = view('public.sitemap', ['urls' => $urls])->render();

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }
}
