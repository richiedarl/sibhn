@extends('layouts.admin')

@section('title', 'Videos')
@section('page_title', 'Videos Management')

@section('content')
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <p class="text-sm text-muted">
            Manage YouTube links, Google Drive videos, and direct video uploads. Choose display pages, preview playback, and publish when ready.
        </p>
        <a href="{{ route('admin.videos.create') }}" class="inline-flex shrink-0 items-center justify-center bg-forest px-4 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
            + Add Video
        </a>
    </div>

    <form method="GET" action="{{ route('admin.videos.index') }}" class="mt-6 grid gap-3 border border-rule bg-white p-4 sm:grid-cols-2 lg:grid-cols-12">
        <div class="lg:col-span-3">
            <label for="q" class="visually-hidden">Search videos</label>
            <input
                type="search"
                id="q"
                name="q"
                value="{{ $search }}"
                placeholder="Search title, ID, or filename..."
                class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest"
            >
        </div>

        <div class="lg:col-span-2">
            <label for="provider" class="visually-hidden">Filter source provider</label>
            <select id="provider" name="provider" class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($provider === 'all')>All Sources</option>
                <option value="youtube" @selected($provider === 'youtube')>YouTube</option>
                <option value="google_drive" @selected($provider === 'google_drive')>Google Drive</option>
                <option value="upload" @selected($provider === 'upload')>Uploaded Video</option>
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="filter" class="visually-hidden">Filter publication status</label>
            <select id="filter" name="filter" class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($filter === 'all')>All Active</option>
                <option value="published" @selected($filter === 'published')>Published</option>
                <option value="draft" @selected($filter === 'draft')>Drafts</option>
                <option value="archived" @selected($filter === 'archived')>Archived</option>
            </select>
        </div>

        <div class="lg:col-span-1">
            <label for="year" class="visually-hidden">Filter intervention year</label>
            <select id="year" name="year" class="min-h-10 w-full border border-rule bg-ivory/40 px-2.5 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($year === 'all')>All Years</option>
                @foreach ($years as $availableYear)
                    <option value="{{ $availableYear }}" @selected((string) $year === (string) $availableYear)>{{ $availableYear }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:col-span-2">
            <label for="featured" class="visually-hidden">Filter featured status</label>
            <select id="featured" name="featured" class="min-h-10 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($featured === 'all')>All Priorities</option>
                <option value="featured" @selected($featured === 'featured')>Featured Only</option>
                <option value="standard" @selected($featured === 'standard')>Standard Only</option>
            </select>
        </div>

        <div class="flex gap-2 lg:col-span-2">
            <label for="location" class="visually-hidden">Filter display location</label>
            <select id="location" name="location" class="min-h-10 min-w-0 flex-1 border border-rule bg-ivory/40 px-2.5 py-2 text-sm text-ink focus:border-forest">
                <option value="all" @selected($location === 'all')>All Pages</option>
                @foreach ($locations as $column => $label)
                    <option value="{{ $column }}" @selected($location === $column)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="min-h-10 shrink-0 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
        </div>
    </form>

    <div class="mt-6 border border-rule bg-white">
        @if ($videos->isEmpty())
            <div class="p-10 text-center text-sm text-muted">
                No videos match this filter. Use <strong>+ Add Video</strong> to embed a YouTube or Google Drive link or upload a video file directly from your device.
            </div>
        @else
            <div tabindex="0" role="region" aria-labelledby="videos-table-caption" class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm">
                    <caption id="videos-table-caption" class="visually-hidden">SIBHN Videos</caption>
                    <thead class="border-b border-rule bg-sage text-xs uppercase tracking-wider text-forest">
                        <tr>
                            <th scope="col" class="px-4 py-3">Order</th>
                            <th scope="col" class="px-4 py-3">Video</th>
                            <th scope="col" class="px-4 py-3">Source</th>
                            <th scope="col" class="px-4 py-3">Display Locations</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                            <th scope="col" class="px-4 py-3 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-rule">
                        @foreach ($videos as $video)
                            @php
                                $thumb = $video->thumbnailPayload();
                                $providerKey = $video->resolvedProvider();
                            @endphp
                            <tr class="hover:bg-ivory/40">
                                <td class="px-4 py-3.5 font-semibold text-gold-deep">{{ $video->sort_order }}</td>
                                <th scope="row" class="px-4 py-3.5 font-normal">
                                    <div class="flex items-center gap-3">
                                        @if ($thumb)
                                            <img
                                                src="{{ str_starts_with($thumb['src'], 'http') ? $thumb['src'] : asset($thumb['src']) }}"
                                                alt="{{ $thumb['alt'] }}"
                                                class="h-10 w-16 shrink-0 object-cover bg-sage"
                                            >
                                        @else
                                            <span class="flex h-10 w-16 shrink-0 items-center justify-center bg-forest text-[10px] font-bold uppercase tracking-wider text-gold" aria-hidden="true">
                                                {{ $video->isUploaded() ? 'MP4' : 'Video' }}
                                            </span>
                                        @endif
                                        <div>
                                            <p class="font-semibold text-forest">
                                                {{ $video->title }}
                                                @if ($video->is_featured)
                                                    <span class="ml-2 bg-gold px-2 py-0.5 text-[10px] font-bold uppercase text-forest-deep">Featured</span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-muted">
                                                {{ $video->displayDateLabel() ? $video->displayDateLabel().' · ' : '' }}
                                                {{ $video->programme?->short_title ?? 'General' }}
                                                @if ($video->isUploaded() && $video->formattedFileSize())
                                                    · {{ $video->formattedFileSize() }}
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </th>
                                <td class="px-4 py-3.5">
                                    <span @class([
                                        'inline-block px-2.5 py-0.5 text-xs font-semibold',
                                        'bg-[#fef3f2] text-[#b42318]' => $providerKey === 'youtube',
                                        'bg-gold-soft text-forest' => $providerKey === 'upload',
                                        'bg-sage text-forest' => $providerKey === 'google_drive',
                                    ])>
                                        {{ $video->providerLabel() }}
                                    </span>
                                    @if ($video->isUploaded() && $video->uploaded_original_filename)
                                        <p class="mt-1 max-w-44 truncate text-[11px] text-muted" title="{{ $video->uploaded_original_filename }}">
                                            {{ $video->uploaded_original_filename }}
                                        </p>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @php $activeLocations = $video->activeLocationLabels(); @endphp
                                    @if (count($activeLocations) === 0)
                                        <span class="text-xs text-muted">None selected</span>
                                    @else
                                        <div class="flex flex-wrap gap-1.5">
                                            @foreach ($activeLocations as $loc)
                                                <span class="bg-sage px-2 py-0.5 text-[11px] font-medium text-forest">{{ $loc }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5">
                                    @if ($video->trashed())
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Archived</span>
                                    @elseif ($video->status === 'published')
                                        <span class="bg-gold-soft px-2.5 py-0.5 text-xs font-semibold text-forest">Published</span>
                                    @else
                                        <span class="bg-sage px-2.5 py-0.5 text-xs font-semibold text-muted">Draft</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 text-right">
                                    <div class="inline-flex flex-wrap justify-end gap-2">
                                        @if ($video->trashed())
                                            <form action="{{ route('admin.videos.restore', $video->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                    Restore
                                                </button>
                                            </form>
                                            <form
                                                action="{{ route('admin.videos.force-destroy', $video->id) }}"
                                                method="POST"
                                                onsubmit="return confirm('Permanently delete this archived video? Any SIBHN-hosted uploaded file will be deleted if unreferenced.');"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="border border-[#b42318]/40 px-3 py-1 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                                    Delete Permanently
                                                </button>
                                            </form>
                                        @else
                                            <a href="{{ route('admin.videos.edit', $video) }}" class="border border-forest px-3 py-1 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                                Edit &amp; Preview
                                            </a>
                                            <form action="{{ route('admin.videos.toggle-publish', $video) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-forest">
                                                    {{ $video->status === 'published' ? 'Unpublish' : 'Publish' }}
                                                </button>
                                            </form>
                                            <form action="{{ route('admin.videos.toggle-feature', $video) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="border border-rule px-3 py-1 text-xs font-semibold text-ink hover:border-gold-deep">
                                                    {{ $video->is_featured ? 'Unfeature' : 'Feature' }}
                                                </button>
                                            </form>
                                            <form
                                                action="{{ route('admin.videos.destroy', $video) }}"
                                                method="POST"
                                                onsubmit="return confirm('Archive this video? It will be hidden from public pages.');"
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
                {{ $videos->links() }}
            </div>
        @endif
    </div>
@endsection
