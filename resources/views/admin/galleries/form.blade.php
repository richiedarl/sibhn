@extends('layouts.admin')

@php
    $isEdit = $folder->exists;
@endphp

@section('title', $isEdit ? 'Edit Gallery Folder' : 'Add Gallery Folder')
@section('page_title', $isEdit ? 'Edit Gallery Folder & Media Items' : 'Add New Gallery Folder')

@section('content')
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('admin.galleries.index') }}" class="text-sm font-semibold text-forest hover:underline">
            &larr; Back to Field Galleries
        </a>

        @if ($isEdit)
            <div class="flex flex-wrap items-center gap-3">
                @if ($folder->is_published)
                    <a href="{{ route('gallery', $folder->slug) }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-10 items-center border border-forest px-4 py-2 text-xs font-semibold text-forest hover:bg-forest hover:text-white">
                        Open Folder on Site &rarr;
                    </a>
                @endif
                @if ($folder->google_drive_folder_url)
                    <form action="{{ route('admin.galleries.sync', $folder) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex min-h-10 items-center bg-gold-deep px-4 py-2 text-xs font-semibold text-white hover:bg-forest">
                            Re-Sync Google Drive Now
                        </button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <form
        method="POST"
        action="{{ $isEdit ? route('admin.galleries.update', $folder) : route('admin.galleries.store') }}"
        class="border border-rule bg-white p-6 lg:p-8"
    >
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-6 lg:grid-cols-12">
            <div class="lg:col-span-6">
                <label for="name" class="block text-sm font-semibold text-forest">
                    Folder Title <span class="text-[#b42318]">*</span>
                </label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    required
                    value="{{ old('name', $folder->name) }}"
                    placeholder="e.g. 2026 Umuahia Medical & Schools Outreach"
                    class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3.5 py-2 text-sm text-ink focus:border-forest"
                >
            </div>

            <div class="lg:col-span-6">
                <label for="slug" class="block text-sm font-semibold text-forest">
                    URL Slug <span class="text-xs font-normal text-muted">(leave blank to auto-generate)</span>
                </label>
                <input
                    type="text"
                    id="slug"
                    name="slug"
                    value="{{ old('slug', $folder->slug) }}"
                    placeholder="e.g. 2026-umuahia-outreach"
                    class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3.5 py-2 text-sm text-ink focus:border-forest"
                >
            </div>

            <div class="lg:col-span-4">
                <label for="year" class="block text-sm font-semibold text-forest">Outreach Year</label>
                <input
                    type="number"
                    id="year"
                    name="year"
                    min="2010"
                    max="2100"
                    value="{{ old('year', $folder->year) }}"
                    placeholder="2026"
                    class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3.5 py-2 text-sm text-ink focus:border-forest"
                >
            </div>

            <div class="lg:col-span-6">
                <label for="location" class="block text-sm font-semibold text-forest">Community / Location</label>
                <input
                    type="text"
                    id="location"
                    name="location"
                    value="{{ old('location', $folder->location) }}"
                    placeholder="e.g. Bende LGA, Abia State"
                    class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3.5 py-2 text-sm text-ink focus:border-forest"
                >
            </div>

            <div class="lg:col-span-2">
                <label for="sort_order" class="block text-sm font-semibold text-forest">Display Order</label>
                <input
                    type="number"
                    id="sort_order"
                    name="sort_order"
                    min="0"
                    max="9999"
                    value="{{ old('sort_order', $folder->sort_order ?? 10) }}"
                    class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3.5 py-2 text-sm text-ink focus:border-forest"
                >
            </div>

            <div class="lg:col-span-12">
                <label for="description" class="block text-sm font-semibold text-forest">Short Editorial Description</label>
                <textarea
                    id="description"
                    name="description"
                    rows="3"
                    placeholder="Describe the community intervention, beneficiaries, and highlights shown in this album..."
                    class="mt-1.5 w-full border border-rule bg-ivory/40 px-3.5 py-2.5 text-sm text-ink focus:border-forest"
                >{{ old('description', $folder->description) }}</textarea>
            </div>

            {{-- Google Drive Folder Import Panel --}}
            <div class="border border-rule bg-sage/50 p-5 lg:col-span-12">
                <p class="text-xs font-bold uppercase tracking-wider text-gold-deep">Google Drive Folder Link Sync</p>
                <label for="google_drive_folder_url" class="mt-2 block text-sm font-semibold text-forest">
                    Public Google Drive Folder URL
                </label>
                <input
                    type="url"
                    id="google_drive_folder_url"
                    name="google_drive_folder_url"
                    value="{{ old('google_drive_folder_url', $folder->google_drive_folder_url) }}"
                    placeholder="https://drive.google.com/drive/folders/1vvqCDEYvAfIl6M2UD4ZGoN_sJ1bvmKKL?usp=sharing"
                    class="mt-1.5 min-h-11 w-full border border-rule bg-white px-3.5 py-2 text-sm text-ink focus:border-forest"
                >
                <p class="mt-2 text-xs leading-relaxed text-muted">
                    Paste any Google Drive folder shared with <strong>Anyone with the link &rarr; Viewer</strong>. Saving or clicking <em>Re-Sync Google Drive Now</em> imports all photos and videos into this gallery automatically while keeping existing items curated here intact.
                </p>
                <label class="mt-3 inline-flex cursor-pointer items-center gap-2.5 text-sm font-medium text-forest">
                    <input
                        type="checkbox"
                        name="sync_now"
                        value="1"
                        @checked(old('sync_now', ! $isEdit))
                        class="h-4 w-4 border-rule text-forest focus:ring-forest"
                    >
                    <span>Fetch &amp; sync photos and videos from this Drive link when saving</span>
                </label>
                @if ($isEdit && $folder->last_synced_at)
                    <p class="mt-2 text-xs text-muted">
                        Last sync: <strong>{{ $folder->last_synced_at->diffForHumans() }}</strong>
                        @if ($folder->last_sync_status)
                            &middot; {{ $folder->last_sync_status }}
                        @endif
                    </p>
                @endif
            </div>

            <div class="lg:col-span-6">
                <label for="programme_id" class="block text-sm font-semibold text-forest">Related Programme (Optional)</label>
                <select id="programme_id" name="programme_id" class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                    <option value="">&mdash; None &mdash;</option>
                    @foreach ($programmes as $programme)
                        <option value="{{ $programme->id }}" @selected((int) old('programme_id', $folder->programme_id) === $programme->id)>
                            {{ $programme->title }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="lg:col-span-6">
                <label for="story_id" class="block text-sm font-semibold text-forest">Related Field Story (Optional)</label>
                <select id="story_id" name="story_id" class="mt-1.5 min-h-11 w-full border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest">
                    <option value="">&mdash; None &mdash;</option>
                    @foreach ($stories as $story)
                        <option value="{{ $story->id }}" @selected((int) old('story_id', $folder->story_id) === $story->id)>
                            {{ $story->title }} ({{ $story->year }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="border-t border-rule pt-5 lg:col-span-12">
                <p class="text-sm font-semibold text-forest">Publication &amp; Page Placements</p>
                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    @foreach ([
                        'is_published' => 'Published (Public)',
                        'show_on_impact' => 'Show on Impact Page',
                        'show_on_home' => 'Show on Homepage',
                        'show_on_programmes' => 'Show on Programmes',
                        'show_on_stories' => 'Show on Stories',
                    ] as $field => $label)
                        <label class="flex cursor-pointer items-center gap-2.5 border border-rule bg-ivory/40 px-3.5 py-3 text-xs font-semibold text-forest hover:border-forest">
                            <input
                                type="checkbox"
                                name="{{ $field }}"
                                value="1"
                                @checked(old($field, $folder->{$field}))
                                class="h-4 w-4 border-rule text-forest focus:ring-forest"
                            >
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="mt-8 flex flex-wrap items-center justify-end gap-3 border-t border-rule pt-6">
            <a href="{{ route('admin.galleries.index') }}" class="inline-flex min-h-11 items-center border border-rule px-5 py-2.5 text-sm font-semibold text-ink hover:border-forest">
                Cancel
            </a>
            <button type="submit" class="inline-flex min-h-11 items-center bg-forest px-6 py-2.5 text-sm font-semibold text-white hover:bg-forest-deep">
                {{ $isEdit ? 'Save Gallery Settings' : 'Create Gallery Folder' }}
            </button>
        </div>
    </form>

    @if ($isEdit)
        <section class="mt-10 border border-rule bg-white p-6 lg:p-8" aria-labelledby="folder-items-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rule pb-4">
                <div>
                    <h2 id="folder-items-heading" class="font-display text-xl font-bold text-forest">
                        Folder Media Items ({{ $folder->items->count() }})
                    </h2>
                    <p class="mt-1 text-xs text-muted">
                        Toggle visibility on individual photographs or videos without deleting them from your synced archive.
                    </p>
                </div>
            </div>

            @if ($folder->items->isEmpty())
                <p class="py-10 text-center text-sm text-muted">
                    No media items in this folder yet. Enter a public Google Drive folder URL above and save or click Re-Sync.
                </p>
            @else
                <div class="mt-6 grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
                    @foreach ($folder->items as $item)
                        @php
                            $thumbUrl = $item->resolvedThumbUrl();
                        @endphp
                        <article @class([
                            'flex flex-col justify-between border p-3 transition',
                            'border-rule bg-white' => $item->is_visible,
                            'border-rule bg-ivory/70 opacity-65' => ! $item->is_visible,
                        ])>
                            <div>
                                <div class="relative aspect-[4/3] overflow-hidden border border-rule bg-sage">
                                    @if ($thumbUrl)
                                        <img
                                            src="{{ $thumbUrl }}"
                                            alt="{{ $item->title }}"
                                            loading="lazy"
                                            class="h-full w-full object-cover"
                                        >
                                    @else
                                        <div class="flex h-full w-full items-center justify-center text-xs font-semibold text-muted">
                                            No preview
                                        </div>
                                    @endif
                                    <span class="absolute left-2 top-2 bg-forest/90 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gold">
                                        {{ $item->media_type === \App\Models\GalleryItem::TYPE_VIDEO ? 'Video' : 'Photo' }}
                                    </span>
                                    @if (! $item->is_visible)
                                        <span class="absolute right-2 top-2 bg-[#b42318] px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-white">
                                            Hidden
                                        </span>
                                    @endif
                                </div>
                                <p class="mt-2.5 truncate text-xs font-semibold text-forest" title="{{ $item->title }}">
                                    {{ $item->title }}
                                </p>
                                <p class="mt-0.5 truncate text-[11px] text-muted" title="{{ $item->original_filename }}">
                                    {{ $item->original_filename ?: ucfirst($item->source_type) }}
                                </p>
                            </div>

                            <form
                                action="{{ route('admin.galleries.items.toggle-visibility', [$folder, $item]) }}"
                                method="POST"
                                class="mt-3 border-t border-rule pt-2.5"
                            >
                                @csrf
                                @method('PATCH')
                                <button
                                    type="submit"
                                    class="min-h-9 w-full border border-rule px-3 py-1.5 text-xs font-semibold text-forest hover:border-forest hover:bg-sage"
                                >
                                    {{ $item->is_visible ? 'Hide from Gallery' : 'Unhide Item' }}
                                </button>
                            </form>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @endif
@endsection
