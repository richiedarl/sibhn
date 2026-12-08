@extends('layouts.admin')

@section('title', 'Stories & Updates')
@section('page_title', 'Stories & Updates')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Publish documented outreach stories, manage drafts, and assign featured homepage stories.
        </p>
        <a href="{{ route('admin.stories.create') }}" class="inline-flex items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Write New Story
        </a>
    </div>

    <form method="GET" action="{{ route('admin.stories.index') }}" class="mt-6 flex flex-wrap items-center gap-3 border border-rule bg-white p-4">
        <label for="q" class="visually-hidden">Search stories</label>
        <input
            type="search"
            id="q"
            name="q"
            value="{{ $search }}"
            placeholder="Search by title, location, or category..."
            class="min-h-10 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
        >
        <label for="filter" class="visually-hidden">Filter status</label>
        <select id="filter" name="filter" class="min-h-10 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
            <option value="all" @selected($filter === 'all')>All Active</option>
            <option value="published" @selected($filter === 'published')>Published</option>
            <option value="draft" @selected($filter === 'draft')>Drafts</option>
            <option value="archived" @selected($filter === 'archived')>Archived</option>
        </select>
        <button type="submit" class="min-h-10 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
    </form>

    <div class="mt-6 border border-rule bg-white">
        @if ($stories->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No stories found for this filter.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="stories-table-caption" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption id="stories-table-caption" class="visually-hidden">Stories and updates</caption>
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Story</th>
                            <th scope="col" class="px-4 py-3">Programme</th>
                            <th scope="col" class="px-4 py-3">Date</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($stories as $story)
                            <tr class="hover:bg-ivory/40">
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <div class="flex items-center gap-3">
                                        @if ($story->media)
                                            <img src="{{ $story->media->url() }}" alt="{{ $story->media->alt_text }}" class="h-10 w-14 shrink-0 object-cover bg-sage">
                                        @endif
                                        <div>
                                            <p class="font-semibold text-forest">
                                                {{ $story->title }}
                                                @if ($story->is_featured)
                                                    <span class="ml-2 bg-gold px-2 py-0.5 text-[10px] font-bold uppercase text-forest-deep">Featured</span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-muted">{{ $story->location ?: 'Abia State' }}</p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-3.5 text-muted">{{ $story->programme?->short_title ?? '—' }}</td>
                                <td class="px-4 py-3.5 text-muted">{{ $story->published_at?->format('Y-m-d') ?? 'Unscheduled' }}</td>
                                <td class="px-4 py-3.5">
                                    @if ($story->trashed())
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Archived</span>
                                    @elseif ($story->status === 'published')
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Published</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Draft</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        @if ($story->trashed())
                                            <form action="{{ route('admin.stories.restore', $story->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.stories.edit', $story) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.stories.toggle-publish', $story) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                    {{ $story->status === 'published' ? 'Move to Draft' : 'Publish' }}
                                                </button>
                                            </form>
                                            <form
                                                action="{{ route('admin.stories.destroy', $story) }}"
                                                method="POST"
                                                onsubmit="return confirm('Archive this story? It will no longer appear publicly.');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-[#b42318]/40 px-3 py-1 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                                    Archive
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-rule px-4 py-3">
                {{ $stories->links() }}
            </div>
        @endif
    </div>
@endsection
