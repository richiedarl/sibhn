@extends('layouts.admin')

@section('title', 'Media Library')
@section('page_title', 'Media Library')

@section('content')
    {{-- Upload Form --}}
    <section class="border border-rule bg-white p-6">
        <h2 class="text-base font-bold text-forest">Upload New Image</h2>
        <p class="mt-1 text-xs text-muted">
            Accepted formats: JPG, PNG, WebP (maximum 4 MB). Representative placeholder images are clearly marked below until replaced by authentic SIBHN photography.
        </p>

        <form action="{{ route('admin.media.store') }}" method="POST" enctype="multipart/form-data" class="mt-5 grid gap-4 sm:grid-cols-12">
            @csrf
            <div class="sm:col-span-4">
                <label for="image_upload" class="block text-xs font-semibold text-forest">Image File *</label>
                <input type="file" id="image_upload" name="image_upload" accept="image/jpeg,image/png,image/webp" required class="mt-1.5 block w-full text-xs text-muted file:mr-3 file:border-0 file:bg-forest file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-forest-deep">
            </div>
            <div class="sm:col-span-3">
                <label for="title" class="block text-xs font-semibold text-forest">Title (Optional)</label>
                <input type="text" id="title" name="title" value="{{ old('title') }}" placeholder="e.g. Ndoru Outreach 2025" class="mt-1.5 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
            </div>
            <div class="sm:col-span-5">
                <label for="alt_text" class="block text-xs font-semibold text-forest">Accessible Alt Text *</label>
                <input type="text" id="alt_text" name="alt_text" value="{{ old('alt_text') }}" required placeholder="Describe who/what is shown clearly" class="mt-1.5 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
            </div>
            <div class="sm:col-span-9">
                <label for="caption" class="block text-xs font-semibold text-forest">Caption (Optional)</label>
                <input type="text" id="caption" name="caption" value="{{ old('caption') }}" class="mt-1.5 min-h-10 w-full border border-rule px-3 py-1.5 text-sm">
            </div>
            <div class="flex items-end sm:col-span-3">
                <button type="submit" class="min-h-10 w-full bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">
                    Upload Image
                </button>
            </div>
        </form>
    </section>

    {{-- Search & Filter --}}
    <form method="GET" action="{{ route('admin.media.index') }}" class="mt-6 flex flex-wrap items-center gap-3 border border-rule bg-white p-4">
        <label for="q" class="visually-hidden">Search media</label>
        <input type="search" id="q" name="q" value="{{ $search }}" placeholder="Search title, alt text, or filename..." class="min-h-10 flex-1 border border-rule bg-ivory/40 px-3 py-2 text-sm">
        <label for="filter" class="visually-hidden">Filter media type</label>
        <select id="filter" name="filter" class="min-h-10 border border-rule bg-ivory/40 px-3 py-2 text-sm">
            <option value="all" @selected($filter === 'all')>All Images</option>
            <option value="uploaded" @selected($filter === 'uploaded')>Uploaded Photographs</option>
            <option value="placeholders" @selected($filter === 'placeholders')>Placeholder Visuals</option>
        </select>
        <button type="submit" class="min-h-10 bg-forest px-4 py-2 text-sm font-semibold text-white hover:bg-forest-deep">Filter</button>
    </form>

    {{-- Media Grid --}}
    @if ($mediaItems->isEmpty())
        <div class="mt-6 border border-rule bg-white p-10 text-center text-sm text-muted">
            No media items matched your search.
        </div>
    @else
        <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($mediaItems as $item)
                @php $usage = $item->usageCount(); @endphp
                <article class="flex flex-col justify-between border border-rule bg-white p-4">
                    <div>
                        <div class="relative aspect-[4/3] overflow-hidden bg-sage">
                            <img src="{{ $item->url() }}" alt="{{ $item->alt_text }}" class="h-full w-full object-cover">
                            @if ($item->is_placeholder)
                                <span class="absolute left-2 top-2 bg-forest/90 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wider text-gold">
                                    Placeholder Visual
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 flex items-center justify-between text-[11px] text-muted">
                            <span>{{ $item->width ? "{$item->width}×{$item->height}" : 'Image' }} · {{ $item->formattedSize() }}</span>
                            <span>Used in {{ $usage }} item(s)</span>
                        </div>

                        <form action="{{ route('admin.media.update', $item) }}" method="POST" class="mt-3 space-y-2.5">
                            @csrf
                            @method('PATCH')
                            <div>
                                <label for="title_{{ $item->id }}" class="block text-[11px] font-semibold text-forest">Title</label>
                                <input type="text" id="title_{{ $item->id }}" name="title" value="{{ $item->title }}" required class="mt-0.5 w-full border border-rule px-2.5 py-1.5 text-xs">
                            </div>
                            <div>
                                <label for="alt_{{ $item->id }}" class="block text-[11px] font-semibold text-forest">Alt Text</label>
                                <input type="text" id="alt_{{ $item->id }}" name="alt_text" value="{{ $item->alt_text }}" required class="mt-0.5 w-full border border-rule px-2.5 py-1.5 text-xs">
                            </div>
                            <div>
                                <label for="caption_{{ $item->id }}" class="block text-[11px] font-semibold text-forest">Caption</label>
                                <input type="text" id="caption_{{ $item->id }}" name="caption" value="{{ $item->caption }}" class="mt-0.5 w-full border border-rule px-2.5 py-1.5 text-xs">
                            </div>
                            <button type="submit" class="w-full border border-forest py-1.5 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                                Update Metadata
                            </button>
                        </form>
                    </div>

                    @if (! $item->is_placeholder && $usage === 0)
                        <form
                            action="{{ route('admin.media.destroy', $item) }}"
                            method="POST"
                            onsubmit="return confirm('Permanently delete this unused image file?');"
                            class="mt-2.5"
                        >
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full border border-[#b42318]/40 py-1.5 text-xs font-semibold text-[#b42318] hover:bg-[#b42318] hover:text-white">
                                Delete Unused Image
                            </button>
                        </form>
                    @endif
                </article>
            @endforeach
        </div>
        <div class="mt-6">
            {{ $mediaItems->links() }}
        </div>
    @endif
@endsection
