@extends('layouts.admin')

@section('title', 'Programmes')
@section('page_title', 'Programmes Management')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Manage SIBHN’s intervention areas, publication status, display order, and detail pages.
        </p>
        <a href="{{ route('admin.programmes.create') }}" class="inline-flex items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Create Programme
        </a>
    </div>

    {{-- Search & Filters --}}
    <form method="GET" action="{{ route('admin.programmes.index') }}" class="mt-6 flex flex-wrap items-center gap-3 border border-rule bg-white p-4">
        <label for="q" class="visually-hidden">Search programmes</label>
        <input
            type="search"
            id="q"
            name="q"
            value="{{ $search }}"
            placeholder="Search by title or slug..."
            class="min-h-10 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
        >
        <label for="filter" class="visually-hidden">Filter status</label>
        <select id="filter" name="filter" class="min-h-10 border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
            <option value="active" @selected($filter === 'active')>All Active</option>
            <option value="published" @selected($filter === 'published')>Published Only</option>
            <option value="unpublished" @selected($filter === 'unpublished')>Unpublished Only</option>
            <option value="archived" @selected($filter === 'archived')>Archived</option>
        </select>
        <button type="submit" class="min-h-10 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
    </form>

    {{-- Table --}}
    <div class="mt-6 border border-rule bg-white">
        @if ($programmes->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No programmes matched your current filter.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="programmes-table-caption" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption id="programmes-table-caption" class="visually-hidden">SIBHN Programmes list</caption>
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Order</th>
                            <th scope="col" class="px-4 py-3">Programme</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3">Stories</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($programmes as $programme)
                            <tr class="hover:bg-ivory/40">
                                <td class="px-4 py-3.5 font-semibold text-gold-deep">
                                    {{ $programme->sort_order }}
                                </td>
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <div class="flex items-center gap-3">
                                        @if ($programme->media)
                                            <img src="{{ $programme->media->url() }}" alt="{{ $programme->media->alt_text }}" class="h-10 w-14 shrink-0 object-cover bg-sage">
                                        @endif
                                        <div>
                                            <p class="font-semibold text-forest">{{ $programme->title }}</p>
                                            <p class="text-xs text-muted">/programmes/{{ $programme->slug }}</p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-3.5">
                                    @if ($programme->trashed())
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Archived</span>
                                    @elseif ($programme->is_published)
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Published</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Unpublished</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-muted">{{ $programme->stories_count }}</td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        @if ($programme->trashed())
                                            <form action="{{ route('admin.programmes.restore', $programme->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.programmes.edit', $programme) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit
                                            </a>
                                            <form action="{{ route('admin.programmes.toggle-publish', $programme) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                    {{ $programme->is_published ? 'Unpublish' : 'Publish' }}
                                                </button>
                                            </form>
                                            <form
                                                action="{{ route('admin.programmes.destroy', $programme) }}"
                                                method="POST"
                                                onsubmit="return confirm('Archive this programme? It will be hidden from the public site.');"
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
                {{ $programmes->links() }}
            </div>
        @endif
    </div>
@endsection
