@extends('layouts.admin')

@section('title', 'Blog Articles')
@section('page_title', 'Blog & Articles')

@section('content')
    @include('admin.blog._nav')

    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Write rich multi-block articles, manage editorial review workflows, schedule future publications, and control article SEO.
        </p>
        <a href="{{ route('admin.blog.posts.create') }}" class="inline-flex shrink-0 items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Write New Article
        </a>
    </div>

    <form method="GET" action="{{ route('admin.blog.posts.index') }}" class="mt-6 grid gap-3 border border-rule bg-white p-4 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-4">
            <label for="q" class="visually-hidden">Search articles</label>
            <input
                type="search"
                id="q"
                name="q"
                value="{{ $search }}"
                placeholder="Search headline, excerpt, or article text..."
                class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
            >
        </div>

        <div class="lg:col-span-2">
            <label for="status" class="visually-hidden">Filter status</label>
            <select id="status" name="status" class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($status === 'all')>All Active</option>
                @foreach ($statuses as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
                <option value="featured" @selected($status === 'featured')>Featured Only</option>
                <option value="archived" @selected($status === 'archived')>Archived</option>
            </select>
        </div>

        <div class="lg:col-span-3">
            <label for="category" class="visually-hidden">Filter category</label>
            <select id="category" name="category" class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($categoryId === 'all')>All Categories</option>
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}" @selected((string) $categoryId === (string) $category->id)>{{ $category->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="flex gap-2 lg:col-span-3">
            <label for="author" class="visually-hidden">Filter author</label>
            <select id="author" name="author" class="min-h-10 min-w-0 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($authorId === 'all')>All Authors</option>
                @foreach ($authors as $author)
                    <option value="{{ $author->id }}" @selected((string) $authorId === (string) $author->id)>{{ $author->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-10 shrink-0 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
        </div>
    </form>

    <div class="mt-6 border border-rule bg-white">
        @if ($posts->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No blog articles found for this filter. Use <strong>+ Write New Article</strong> to compose a new post.
            </div>
        @else
            <div tabindex="0" role="region" aria-label="Blog Articles" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Article</th>
                            <th scope="col" class="px-4 py-3">Category &amp; Author</th>
                            <th scope="col" class="px-4 py-3">Schedule / Published</th>
                            <th scope="col" class="px-4 py-3">Metrics</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($posts as $post)
                            <tr class="hover:bg-ivory/40">
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <div class="flex items-center gap-3">
                                        @if ($post->featuredMedia)
                                            <img src="{{ $post->featuredMedia->url() }}" alt="{{ $post->featured_image_alt ?: $post->featuredMedia->alt_text }}" class="h-11 w-16 shrink-0 object-cover bg-sage">
                                        @else
                                            <span class="flex h-11 w-16 shrink-0 items-center justify-center bg-sage text-[10px] font-semibold uppercase text-muted">Article</span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-forest">
                                                {{ $post->title }}
                                                @if ($post->is_featured)
                                                    <span class="ml-2 bg-gold px-2 py-0.5 text-[10px] font-bold uppercase text-forest-deep">Featured</span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-muted">/blog/{{ $post->slug }}</p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-3.5">
                                    <p class="font-medium text-forest">{{ $post->category?->name ?? 'Uncategorised' }}</p>
                                    <p class="text-xs text-muted">{{ $post->primaryAuthor?->name ?? 'No primary author' }}</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs text-muted">
                                    @if ($post->status === 'scheduled' && $post->scheduled_for)
                                        <span class="font-semibold text-gold-deep">Scheduled:</span> {{ $post->scheduled_for->format('j M Y H:i') }}
                                    @elseif ($post->published_at)
                                        {{ $post->published_at->format('j M Y') }}
                                    @else
                                        Not yet published
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-xs text-muted">
                                    <p>{{ $post->reading_time_minutes }} min read</p>
                                    <p>{{ number_format($post->view_count) }} views</p>
                                </td>
                                <td class="px-4 py-3.5">
                                    <span @class([
                                        'inline-block px-2.5 py-0.5 text-xs font-semibold',
                                        'bg-gold-soft text-forest' => ! $post->trashed() && $post->status === 'published',
                                        'bg-forest text-white' => ! $post->trashed() && $post->status === 'approved',
                                        'bg-gold/30 text-forest-deep' => ! $post->trashed() && in_array($post->status, ['pending_review', 'scheduled'], true),
                                        'bg-sage text-muted' => $post->trashed() || $post->status === 'draft',
                                    ])>
                                        {{ $post->statusLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-1.5">
                                        @if ($post->trashed())
                                            @can('restore', $post)
                                                <form action="{{ route('admin.blog.posts.restore', $post->id) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                        Restore
                                                    </button>
                                                </form>
                                            @endcan
                                        @else
                                            <a href="{{ route('admin.blog.posts.edit', $post) }}" class="border border-forest px-2.5 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit
                                            </a>
                                            <a href="{{ route('admin.blog.posts.preview', $post) }}" target="_blank" class="border border-rule px-2.5 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                Preview
                                            </a>
                                            <form action="{{ route('admin.blog.posts.duplicate', $post) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-rule px-2.5 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                    Duplicate
                                                </button>
                                            </form>
                                            @can('publish', $post)
                                                @if ($post->status !== 'published')
                                                    <form action="{{ route('admin.blog.posts.publish', $post) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="border border-forest bg-gold-soft/40 px-2.5 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                            Publish
                                                        </button>
                                                    </form>
                                                @else
                                                    <form action="{{ route('admin.blog.posts.unpublish', $post) }}" method="POST">
                                                        @csrf
                                                        <button type="submit" class="border border-rule px-2.5 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                            Unpublish
                                                        </button>
                                                    </form>
                                                @endif
                                            @endcan
                                            @can('delete', $post)
                                                <form action="{{ route('admin.blog.posts.destroy', $post) }}" method="POST" onsubmit="return confirm('Archive this article? Published articles will immediately leave public pages.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="border border-[#b42318]/40 px-2.5 py-1 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                                        Archive
                                                    </button>
                                                </form>
                                            @endcan
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-rule px-4 py-3">
                {{ $posts->links() }}
            </div>
        @endif
    </div>
@endsection
