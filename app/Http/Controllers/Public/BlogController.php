<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\BlogAuthor;
use App\Models\BlogCategory;
use App\Models\BlogPost;
use App\Models\BlogPostSlugRedirect;
use App\Models\BlogTag;
use App\Services\BlogService;
use App\Services\PublicContentService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $archive = trim((string) $request->query('archive', ''));

        try {
            $ready = Schema::hasTable('blog_posts');
        } catch (\Throwable) {
            $ready = false;
        }

        if (! $ready) {
            return view('pages.blog.index', [
                'featuredPost' => null,
                'articles' => new LengthAwarePaginator([], 0, 9),
                'search' => $search,
                'archive' => '',
                'categories' => new Collection,
                'tags' => new Collection,
                'archives' => [],
            ]);
        }

        $baseQuery = BlogPost::query()
            ->published()
            ->with(['category', 'primaryAuthor.photo', 'featuredMedia', 'tags']);

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search): void {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('excerpt', 'like', "%{$search}%")
                    ->orWhere('rendered_text', 'like', "%{$search}%");
            });
        }

        if (preg_match('/^\d{4}-\d{2}$/', $archive) === 1) {
            $start = Carbon::createFromFormat('Y-m', $archive)->startOfMonth();
            $end = $start->copy()->endOfMonth();
            $baseQuery->whereBetween('published_at', [$start, $end]);
        } else {
            $archive = '';
        }

        $featuredPost = null;
        if ($search === '' && $archive === '' && (int) $request->query('page', 1) === 1) {
            $featuredPost = (clone $baseQuery)
                ->ordered()
                ->first();
        }

        $articles = (clone $baseQuery)
            ->when($featuredPost !== null, fn ($q) => $q->whereKeyNot($featuredPost->id))
            ->ordered()
            ->paginate(9)
            ->withQueryString();

        return view('pages.blog.index', [
            'featuredPost' => $featuredPost,
            'articles' => $articles,
            'search' => $search,
            'archive' => $archive,
            'categories' => $this->sidebarCategories(),
            'tags' => $this->sidebarTags(),
            'archives' => BlogService::archiveBuckets(),
        ]);
    }

    public function show(Request $request, string $slug): View|RedirectResponse
    {
        $post = BlogPost::query()
            ->published()
            ->where('slug', $slug)
            ->with([
                'category.parent',
                'primaryAuthor.photo',
                'contributors.photo',
                'featuredMedia',
                'ogMedia',
                'tags',
                'programme',
            ])
            ->first();

        if ($post === null) {
            $redirect = BlogPostSlugRedirect::query()->where('old_slug', $slug)->first();
            if ($redirect !== null) {
                $target = BlogPost::query()->published()->find($redirect->blog_post_id);
                if ($target !== null) {
                    return redirect()->route('blog.show', $target->slug, 301);
                }
            }
            abort(404);
        }

        BlogService::recordView($post, $request);

        $organisation = PublicContentService::organisation();

        return view('pages.blog.show', [
            'post' => $post,
            'blocks' => BlogService::hydrateBlocks($post, false),
            'relatedPosts' => BlogService::relatedPosts($post, 3),
            'seo' => BlogService::seoPayload($post, $organisation),
            'isPreview' => false,
        ]);
    }

    public function category(string $slug): View
    {
        $category = BlogCategory::query()
            ->active()
            ->with(['parent', 'children'])
            ->where('slug', $slug)
            ->firstOrFail();

        $articles = BlogPost::query()
            ->published()
            ->whereIn('category_id', $category->selfAndChildIds())
            ->with(['category', 'primaryAuthor.photo', 'featuredMedia', 'tags'])
            ->ordered()
            ->paginate(9);

        return view('pages.blog.archive', [
            'archiveType' => 'category',
            'eyebrow' => 'Blog Category',
            'heading' => $category->name,
            'description' => $category->description,
            'metaTitle' => ($category->seo_title ?: $category->name.' | SIBHN Blog'),
            'metaDescription' => ($category->seo_description ?: $category->description ?: 'Articles published under '.$category->name.' by SIBHN.'),
            'category' => $category,
            'articles' => $articles,
            'categories' => $this->sidebarCategories(),
            'tags' => $this->sidebarTags(),
        ]);
    }

    public function tag(string $slug): View
    {
        $tag = BlogTag::query()->where('slug', $slug)->firstOrFail();

        $articles = BlogPost::query()
            ->published()
            ->whereHas('tags', fn ($q) => $q->whereKey($tag->id))
            ->with(['category', 'primaryAuthor.photo', 'featuredMedia', 'tags'])
            ->ordered()
            ->paginate(9);

        return view('pages.blog.archive', [
            'archiveType' => 'tag',
            'eyebrow' => 'Topic Tag',
            'heading' => '#'.$tag->name,
            'description' => $tag->description,
            'metaTitle' => $tag->name.' | SIBHN Blog',
            'metaDescription' => $tag->description ?: 'Articles tagged '.$tag->name.' on the SIBHN Blog.',
            'tag' => $tag,
            'articles' => $articles,
            'categories' => $this->sidebarCategories(),
            'tags' => $this->sidebarTags(),
        ]);
    }

    public function author(string $slug): View
    {
        $author = BlogAuthor::query()
            ->active()
            ->with('photo')
            ->where('slug', $slug)
            ->firstOrFail();

        $articles = BlogPost::query()
            ->published()
            ->where(function ($q) use ($author): void {
                $q->where('primary_author_id', $author->id)
                    ->orWhereHas('contributors', fn ($cq) => $cq->where('blog_authors.id', $author->id));
            })
            ->with(['category', 'primaryAuthor.photo', 'featuredMedia', 'tags'])
            ->ordered()
            ->paginate(9);

        return view('pages.blog.archive', [
            'archiveType' => 'author',
            'eyebrow' => 'Author Profile',
            'heading' => $author->name,
            'description' => $author->bio,
            'metaTitle' => $author->name.' | SIBHN Authors',
            'metaDescription' => $author->bio ?: 'Articles contributed by '.$author->name.' for SIBHN.',
            'author' => $author,
            'articles' => $articles,
            'categories' => $this->sidebarCategories(),
            'tags' => $this->sidebarTags(),
        ]);
    }

    /**
     * @return Collection<int, BlogCategory>
     */
    private function sidebarCategories()
    {
        return BlogCategory::query()
            ->active()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->ordered()
            ->get();
    }

    /**
     * @return Collection<int, BlogTag>
     */
    private function sidebarTags()
    {
        return BlogTag::query()
            ->withCount(['posts' => fn ($q) => $q->published()])
            ->ordered()
            ->get();
    }
}
