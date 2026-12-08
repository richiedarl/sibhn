@extends('layouts.admin')

@section('title', 'Field Galleries')
@section('page_title', 'Field Galleries & Drive Folders')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Organise field photography and outreach videos into albums, connect public Google Drive folders to pull in hundreds of photos and videos, and control where galleries appear across the website.
        </p>
        <div class="flex shrink-0 flex-wrap items-center gap-3">
            <a href="{{ route('gallery') }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center justify-center border border-forest px-4 py-2 text-sm font-semibold text-forest hover:bg-forest hover:text-white">
                View Public Gallery &rarr;
            </a>
            <a href="{{ route('admin.galleries.create') }}" class="inline-flex min-h-10 items-center justify-center bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">
                + Add Gallery Folder
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('admin.galleries.index') }}" class="mt-6 grid gap-3 border border-rule bg-white p-4 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-6">
            <label for="q" class="visually-hidden">Search gallery folders</label>
            <input
                type="search"
                id="q"
                name="q"
                value="{{ $search }}"
                placeholder="Search folder name, location, or Google Drive folder ID..."
                class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
            >
        </div>

        <div class="lg:col-span-4">
            <label for="filter" class="visually-hidden">Filter gallery status</label>
            <select id="filter" name="filter" class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($filter === 'all')>All Active Folders</option>
                <option value="published" @selected($filter === 'published')>Published</option>
                <option value="draft" @selected($filter === 'draft')>Draft / Hidden</option>
                <option value="archived" @selected($filter === 'archived')>Archived</option>
            </select>
        </div>

        <div class="flex gap-2 lg:col-span-2">
            <button type="submit" class="min-h-10 flex-1 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">
                Filter
            </button>
        </div>
    </form>

    <div class="mt-6 border border-rule bg-white">
        @if ($folders->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No gallery folders match this filter. Click <strong>+ Add Gallery Folder</strong> to create an album or connect a Google Drive outreach folder link.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="galleries-table-caption" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption id="galleries-table-caption" class="visually-hidden">SIBHN Field Gallery Folders</caption>
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Order</th>
                            <th scope="col" class="px-4 py-3">Gallery Folder</th>
                            <th scope="col" class="px-4 py-3">Media Count</th>
                            <th scope="col" class="px-4 py-3">Source &amp; Sync</th>
                            <th scope="col" class="px-4 py-3">Public Placements</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($folders as $folder)
                            <tr class="hover:bg-ivory/40">
                                <td class="px-4 py-3.5 font-semibold text-gold-deep">{{ $folder->sort_order }}</td>
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <div class="flex items-center gap-3">
                                        @if ($folder->cover_image_path)
                                            <img
                                                src="{{ str_starts_with($folder->cover_image_path, 'http') ? $folder->cover_image_path : asset('storage/'.ltrim($folder->cover_image_path, '/')) }}"
                                                alt="{{ $folder->name }}"
                                                class="h-12 w-16 shrink-0 border border-rule object-cover bg-sage"
                                            >
                                        @else
                                            <span class="flex h-12 w-16 shrink-0 items-center justify-center bg-forest text-[10px] font-bold uppercase tracking-wider text-gold">
                                                Album
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-forest">{{ $folder->name }}</p>
                                            <p class="text-xs text-muted">
                                                {{ $folder->year ?? 'Archive' }}
                                                @if ($folder->location)
                                                    &middot; {{ $folder->location }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-3.5 text-xs">
                                    <p class="font-semibold text-ink">{{ $folder->photos_count }} Photos</p>
                                    <p class="text-muted">{{ $folder->videos_count }} Videos ({{ $folder->total_items_count }} total)</p>
                                </td>
                                <td class="px-4 py-3.5 text-xs">
                                    @if ($folder->google_drive_folder_id)
                                        <span class="inline-block bg-sage px-2 py-0.5 font-semibold text-forest">
                                            Google Drive
                                        </span>
                                        <p class="mt-1 font-mono text-[11px] text-muted" title="{{ $folder->google_drive_folder_url }}">
                                            {{ \Illuminate\Support\Str::limit($folder->google_drive_folder_id, 18) }}
                                        </p>
                                    @else
                                        <span class="inline-block bg-gold-soft px-2 py-0.5 font-semibold text-forest">
                                            Local Archive
                                        </span>
                                    @endif
                                    @if ($folder->last_sync_status)
                                        <p class="mt-1 max-w-52 text-[11px] text-muted">{{ $folder->last_sync_status }}</p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    <div class="flex flex-wrap gap-1.5">
                                        @if ($folder->show_on_impact)
                                            <span class="bg-sage px-2 py-0.5 text-[11px] font-medium text-forest">Impact</span>
                                        @endif
                                        @if ($folder->show_on_home)
                                            <span class="bg-sage px-2 py-0.5 text-[11px] font-medium text-forest">Home</span>
                                        @endif
                                        @if ($folder->show_on_programmes)
                                            <span class="bg-sage px-2 py-0.5 text-[11px] font-medium text-forest">Programmes</span>
                                        @endif
                                        @if ($folder->show_on_stories)
                                            <span class="bg-sage px-2 py-0.5 text-[11px] font-medium text-forest">Stories</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($folder->trashed())
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Archived</span>
                                    @elseif ($folder->is_published)
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Published</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Hidden</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        @if ($folder->trashed())
                                            <form action="{{ route('admin.galleries.restore', $folder->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                    Restore
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.galleries.edit', $folder) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit &amp; Curate
                                            </a>
                                            @if ($folder->google_drive_folder_url)
                                                <form action="{{ route('admin.galleries.sync', $folder) }}" method="POST">
                                                    @csrf
                                                    <button type="submit" class="border border-gold-deep px-3 py-1 text-xs font-semibold text-gold-deep hover:bg-gold-deep hover:text-white">
                                                        Sync Drive
                                                    </button>
                                                </form>
                                            @endif
                                            <form action="{{ route('admin.galleries.toggle-publish', $folder) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                    {{ $folder->is_published ? 'Hide' : 'Publish' }}
                                                </button>
                                            </form>
                                            <form
                                                action="{{ route('admin.galleries.destroy', $folder) }}"
                                                method="POST"
                                                onsubmit="return confirm('Archive this gallery folder? It will be hidden from all public gallery views.');"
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
                {{ $folders->links() }}
            </div>
        @endif
    </div>
@endsection
