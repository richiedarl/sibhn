@props([
    'folders' => [],
    'initialFolder' => 'all',
    'initialType' => 'all',
    'perPage' => 12,
    'eyebrow' => 'Field Media Archive',
    'title' => 'Outreach Photographs & Field Documentation',
    'description' => 'Explore authentic photography and video reels across our community interventions. Switch folders, toggle between grid and list views, and zoom in to inspect every moment.',
    'showHeader' => true,
    'showArchiveLink' => true,
    'tone' => 'ivory',
    'sectionId' => 'field-gallery',
])

@php
    $normalizedFolders = collect($folders)->values()->all();
    $resolvedInitialFolder = ($initialFolder === 'all' && count($normalizedFolders) === 1)
        ? ($normalizedFolders[0]['slug'] ?? 'all')
        : $initialFolder;
    $totalAllItems = collect($normalizedFolders)->sum('total_count');
    $totalAllPhotos = collect($normalizedFolders)->sum('photo_count');
    $totalAllVideos = collect($normalizedFolders)->sum('video_count');
    $surfaceClass = match ($tone) {
        'sage' => 'sibhn-surface-sage border-t border-rule-sage scroll-mt-24 sm:scroll-mt-28',
        'sand' => 'bg-sand border-t border-rule scroll-mt-24 sm:scroll-mt-28',
        default => 'sibhn-surface-ivory sibhn-dot-surface border-t border-rule scroll-mt-24 sm:scroll-mt-28',
    };
@endphp

@if (count($normalizedFolders) > 0)
    <section
        @if ($sectionId) id="{{ $sectionId }}" @endif
        {{ $attributes->class([$surfaceClass]) }}
        x-data="sibhnFieldGallery(@js([
            'folders' => $normalizedFolders,
            'initialFolder' => $resolvedInitialFolder,
            'initialType' => $initialType,
            'perPage' => $perPage,
        ]))"
        aria-label="{{ $title }}"
    >
        <div class="editorial-container py-16 sm:py-22">
            @if ($showHeader)
                <div class="flex flex-col justify-between gap-6 lg:flex-row lg:items-end">
                    <div class="max-w-2xl">
                        <p class="eyebrow text-gold-deep">{{ $eyebrow }}</p>
                        <h2 class="heading-section mt-2 text-forest">{{ $title }}</h2>
                        @if ($description)
                            <p class="mt-3 text-base leading-relaxed text-ink/80">
                                {{ $description }}
                            </p>
                        @endif
                    </div>

                    @if ($showArchiveLink)
                        <div class="shrink-0">
                            <x-button :href="route('gallery')" variant="outline">
                                <span>Full Gallery Archive ({{ $totalAllItems }})</span>
                                <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                            </x-button>
                        </div>
                    @endif
                </div>
            @endif

            {{-- Scrollable Folder Ribbon + Quick Switcher --}}
            <div class="{{ $showHeader ? 'mt-9' : '' }} rounded-md border border-rule bg-white/95 p-3 shadow-xs sm:p-4">
                    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="relative flex min-w-0 flex-1 items-center gap-2">
                            <button
                                type="button"
                                @click="scrollRibbon(-1)"
                                :disabled="!canScrollLeft"
                                aria-label="Scroll outreach folders left"
                                class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-sm border border-rule bg-ivory text-forest transition hover:border-forest disabled:cursor-not-allowed disabled:opacity-35 sm:inline-flex"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>

                            <div
                                x-ref="folderRibbon"
                                @scroll.passive="updateRibbonEdges"
                                class="sibhn-scroll-rail flex min-w-0 flex-1 items-center gap-2 overflow-x-auto pb-1.5 pt-0.5"
                                role="tablist"
                                aria-label="Outreach folders"
                            >
                                @if (count($normalizedFolders) > 1)
                                    <button
                                        type="button"
                                        @click="selectFolder('all')"
                                        :data-active-folder="activeFolderSlug === 'all' ? 'true' : 'false'"
                                        :aria-pressed="(activeFolderSlug === 'all').toString()"
                                        :class="activeFolderSlug === 'all'
                                            ? 'border-forest bg-forest text-white shadow-xs'
                                            : 'border-rule bg-ivory/75 text-ink hover:border-forest hover:bg-sage/60'"
                                        class="inline-flex min-h-11 shrink-0 items-center gap-2.5 rounded-sm border px-3.5 py-2 text-left text-xs font-semibold transition sm:text-sm"
                                    >
                                        <span>All Outreaches</span>
                                        <span
                                            :class="activeFolderSlug === 'all' ? 'bg-gold text-forest-deep' : 'bg-sage text-forest'"
                                            class="rounded-xs px-1.5 py-0.5 text-[11px] font-bold"
                                        >
                                            {{ $totalAllItems }}
                                        </span>
                                    </button>
                                @endif

                                @foreach ($normalizedFolders as $folder)
                                    <button
                                        type="button"
                                        @click="selectFolder(@js($folder['slug']))"
                                        :data-active-folder="activeFolderSlug === @js($folder['slug']) ? 'true' : 'false'"
                                        :aria-pressed="(activeFolderSlug === @js($folder['slug'])).toString()"
                                        :class="activeFolderSlug === @js($folder['slug'])
                                            ? 'border-forest bg-forest text-white shadow-xs'
                                            : 'border-rule bg-ivory/75 text-ink hover:border-forest hover:bg-sage/60'"
                                        class="inline-flex min-h-11 shrink-0 items-center gap-2.5 rounded-sm border px-3 py-1.5 text-left text-xs font-semibold transition sm:text-sm"
                                    >
                                        @if (! empty($folder['cover_url']))
                                            <img
                                                src="{{ $folder['cover_url'] }}"
                                                alt=""
                                                aria-hidden="true"
                                                loading="lazy"
                                                class="h-7 w-9 shrink-0 rounded-xs object-cover"
                                            >
                                        @endif
                                        <span class="whitespace-nowrap">{{ $folder['year'] ? $folder['year'].' · ' : '' }}{{ \Illuminate\Support\Str::limit($folder['name'], 30) }}</span>
                                        <span
                                            :class="activeFolderSlug === @js($folder['slug']) ? 'bg-gold text-forest-deep' : 'bg-sage text-forest'"
                                            class="rounded-xs px-1.5 py-0.5 text-[11px] font-bold"
                                        >
                                            {{ $folder['total_count'] }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>

                            <button
                                type="button"
                                @click="scrollRibbon(1)"
                                :disabled="!canScrollRight"
                                aria-label="Scroll outreach folders right"
                                class="hidden h-11 w-11 shrink-0 items-center justify-center rounded-sm border border-rule bg-ivory text-forest transition hover:border-forest disabled:cursor-not-allowed disabled:opacity-35 sm:inline-flex"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>

                        @if (count($normalizedFolders) > 1)
                            <div class="shrink-0 border-t border-rule pt-2.5 lg:border-l lg:border-t-0 lg:pl-3 lg:pt-0">
                                <label for="gallery-folder-select-{{ $sectionId }}" class="visually-hidden">Jump to outreach folder</label>
                                <select
                                    id="gallery-folder-select-{{ $sectionId }}"
                                    x-model="activeFolderSlug"
                                    @change="selectFolder($event.target.value)"
                                    class="min-h-11 w-full rounded-sm border border-rule bg-ivory px-3 py-2 text-xs font-semibold text-forest focus:border-forest lg:w-60"
                                >
                                    <option value="all">All Outreach Folders ({{ $totalAllItems }})</option>
                                    @foreach ($normalizedFolders as $folder)
                                        <option value="{{ $folder['slug'] }}">
                                            {{ $folder['year'] ? $folder['year'].' · ' : '' }}{{ $folder['name'] }} ({{ $folder['total_count'] }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </div>

                    {{-- Selected Folder Context Banner --}}
                    <template x-if="activeFolder">
                        <div class="mt-3 flex flex-col justify-between gap-3 border-t border-rule/80 pt-3 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="rounded-xs bg-gold-soft px-2 py-0.5 font-bold text-forest" x-text="activeFolder.year || 'Archive'"></span>
                                    <span class="font-semibold text-gold-deep" x-text="activeFolder.location || 'Community Outreach'"></span>
                                </div>
                                <h3 class="font-editorial mt-1 text-base font-semibold text-forest" x-text="activeFolder.name"></h3>
                                <p class="mt-0.5 text-xs leading-relaxed text-ink/75" x-text="activeFolder.description"></p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2.5">
                                <template x-if="activeFolder.story_slug">
                                    <a
                                        :href="'{{ url('/stories') }}/' + activeFolder.story_slug"
                                        class="inline-flex min-h-10 items-center rounded-sm border border-rule px-3 py-1.5 text-xs font-semibold text-forest transition hover:border-forest hover:bg-sage"
                                    >
                                        Read Field Story &rarr;
                                    </a>
                                </template>
                                <template x-if="activeFolder.google_drive_folder_url">
                                    <a
                                        :href="activeFolder.google_drive_folder_url"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-10 items-center rounded-sm border border-gold-deep/40 bg-ivory px-3 py-1.5 text-xs font-semibold text-gold-deep transition hover:border-gold-deep hover:bg-gold-soft"
                                    >
                                        Open Source Drive Folder &#8599;
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>

            {{-- Filter Pills + Polite Counter + Grid/List Toggle --}}
            <div class="mt-5 flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div class="flex flex-wrap items-center gap-2">
                    <button
                        type="button"
                        @click="setMediaFilter('all')"
                        :aria-pressed="(mediaFilter === 'all').toString()"
                        :class="mediaFilter === 'all' ? 'bg-forest text-white border-forest' : 'bg-white text-ink border-rule hover:border-forest'"
                        class="min-h-11 rounded-sm border px-3.5 py-2 text-xs font-semibold transition"
                    >
                        All (<span x-text="totalFolderItemsCount">{{ $totalAllItems }}</span>)
                    </button>
                    <button
                        type="button"
                        @click="setMediaFilter('image')"
                        :aria-pressed="(mediaFilter === 'image').toString()"
                        :class="mediaFilter === 'image' ? 'bg-forest text-white border-forest' : 'bg-white text-ink border-rule hover:border-forest'"
                        class="min-h-11 rounded-sm border px-3.5 py-2 text-xs font-semibold transition"
                    >
                        Photos (<span x-text="totalPhotosCount">{{ $totalAllPhotos }}</span>)
                    </button>
                    <button
                        type="button"
                        @click="setMediaFilter('video')"
                        :aria-pressed="(mediaFilter === 'video').toString()"
                        :class="mediaFilter === 'video' ? 'bg-forest text-white border-forest' : 'bg-white text-ink border-rule hover:border-forest'"
                        class="min-h-11 rounded-sm border px-3.5 py-2 text-xs font-semibold transition"
                    >
                        Videos (<span x-text="totalVideosCount">{{ $totalAllVideos }}</span>)
                    </button>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 sm:justify-end">
                    <p class="text-xs font-medium text-muted" aria-live="polite">
                        Showing <strong class="text-forest" x-text="visibleItems.length"></strong> of
                        <strong class="text-forest" x-text="filteredItems.length"></strong> items
                    </p>

                    <div class="inline-flex rounded-sm border border-rule bg-white p-0.5" role="group" aria-label="Gallery layout view">
                        <button
                            type="button"
                            @click="setViewMode('grid')"
                            :aria-pressed="(viewMode === 'grid').toString()"
                            :class="viewMode === 'grid' ? 'bg-forest text-white' : 'text-ink hover:bg-sage/60'"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7" />
                                <rect x="14" y="3" width="7" height="7" />
                                <rect x="3" y="14" width="7" height="7" />
                                <rect x="14" y="14" width="7" height="7" />
                            </svg>
                            <span>Grid</span>
                        </button>
                        <button
                            type="button"
                            @click="setViewMode('list')"
                            :aria-pressed="(viewMode === 'list').toString()"
                            :class="viewMode === 'list' ? 'bg-forest text-white' : 'text-ink hover:bg-sage/60'"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xs px-3 py-1.5 text-xs font-semibold transition"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <line x1="8" y1="6" x2="21" y2="6" />
                                <line x1="8" y1="12" x2="21" y2="12" />
                                <line x1="8" y1="18" x2="21" y2="18" />
                                <line x1="3" y1="6" x2="3.01" y2="6" />
                                <line x1="3" y1="12" x2="3.01" y2="12" />
                                <line x1="3" y1="18" x2="3.01" y2="18" />
                            </svg>
                            <span>List</span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- Empty State --}}
            <template x-if="filteredItems.length === 0">
                <div class="mt-8 rounded-md border border-rule bg-white p-10 text-center">
                    <p class="font-editorial text-lg font-semibold text-forest">No matching photos or videos in this view</p>
                    <p class="mt-2 text-sm text-muted">Try switching the media filter or selecting another outreach folder above.</p>
                </div>
            </template>

            {{-- Grid Layout --}}
            <div
                x-show="viewMode === 'grid' && filteredItems.length > 0"
                class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4"
            >
                <template x-for="item in visibleItems" :key="'grid-' + item.id">
                    <article class="group flex flex-col overflow-hidden rounded-md border border-rule bg-white transition hover:border-forest hover:shadow-md">
                        <button
                            type="button"
                            @click="openLightbox(item.id, $event)"
                            :aria-label="(item.is_video ? 'Play video: ' : 'Zoom photo: ') + item.title"
                            class="flex flex-1 flex-col text-left focus-visible:outline-gold"
                        >
                            <div class="relative aspect-[4/3] w-full overflow-hidden bg-sage">
                                <img
                                    :src="resolveThumb(item)"
                                    :alt="item.caption || item.title"
                                    x-on:error="handleImageError(item, 'thumb')"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition-transform duration-500 motion-safe:group-hover:scale-[1.04]"
                                >
                                <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-gradient-to-t from-forest-deep/75 via-transparent to-black/15 opacity-80 transition-opacity group-hover:opacity-95"></div>

                                <span class="absolute left-2.5 top-2.5 rounded-xs bg-forest/90 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wider text-gold">
                                    <span x-text="item.is_video ? 'Video' : 'Photo'"></span>
                                </span>

                                <template x-if="item.is_video">
                                    <span aria-hidden="true" class="absolute inset-0 flex items-center justify-center">
                                        <span class="flex h-12 w-12 items-center justify-center rounded-full border border-white/60 bg-forest/85 text-gold shadow-lg transition-transform duration-200 motion-safe:group-hover:scale-110">
                                            <svg class="ml-0.5 h-5 w-5 fill-current" viewBox="0 0 24 24">
                                                <path d="M8 5v14l11-7z" />
                                            </svg>
                                        </span>
                                    </span>
                                </template>

                                <template x-if="!item.is_video">
                                    <span aria-hidden="true" class="absolute right-2.5 top-2.5 flex h-8 w-8 items-center justify-center rounded-full bg-black/45 text-white opacity-85 transition group-hover:bg-gold group-hover:text-forest-deep group-hover:opacity-100">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <circle cx="11" cy="11" r="7" />
                                            <line x1="21" y1="21" x2="16.65" y2="16.65" />
                                            <line x1="11" y1="8" x2="11" y2="14" />
                                            <line x1="8" y1="11" x2="14" y2="11" />
                                        </svg>
                                    </span>
                                </template>

                                <div class="absolute inset-x-0 bottom-0 p-3 text-white">
                                    <p class="truncate text-[11px] font-semibold text-gold-soft" x-text="(item.year ? item.year + ' · ' : '') + item.folder_name"></p>
                                </div>
                            </div>

                            <div class="flex flex-1 flex-col justify-between p-3.5">
                                <p class="line-clamp-2 text-sm font-semibold leading-snug text-forest group-hover:text-teal" x-text="item.title"></p>
                                <p class="mt-1.5 line-clamp-2 text-xs leading-relaxed text-ink/70" x-text="item.caption"></p>
                            </div>
                        </button>
                    </article>
                </template>
            </div>

            {{-- List Layout --}}
            <div
                x-show="viewMode === 'list' && filteredItems.length > 0"
                x-cloak
                class="mt-6 overflow-hidden rounded-md border border-rule bg-white divide-y divide-rule"
            >
                <template x-for="item in visibleItems" :key="'list-' + item.id">
                    <article class="group flex flex-col gap-4 p-4 transition hover:bg-ivory/75 sm:flex-row sm:items-center sm:justify-between">
                        <div class="flex min-w-0 items-start gap-4">
                            <button
                                type="button"
                                @click="openLightbox(item.id, $event)"
                                :aria-label="(item.is_video ? 'Play video: ' : 'Zoom photo: ') + item.title"
                                class="relative aspect-[4/3] w-28 shrink-0 overflow-hidden rounded-xs border border-rule bg-sage sm:w-36"
                            >
                                <img
                                    :src="resolveThumb(item)"
                                    :alt="item.caption || item.title"
                                    x-on:error="handleImageError(item, 'thumb')"
                                    loading="lazy"
                                    class="h-full w-full object-cover transition-transform duration-300 motion-safe:group-hover:scale-105"
                                >
                                <span class="absolute left-1.5 top-1.5 rounded-xs bg-forest/90 px-1.5 py-0.5 text-[10px] font-bold uppercase text-gold" x-text="item.is_video ? 'Video' : 'Photo'"></span>
                            </button>

                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-semibold text-gold-deep" x-text="(item.year ? item.year + ' · ' : '') + item.folder_name"></span>
                                    <template x-if="item.filename">
                                        <span class="truncate font-mono text-[11px] text-muted" x-text="item.filename"></span>
                                    </template>
                                </div>
                                <h3 class="mt-1 text-sm font-semibold text-forest sm:text-base" x-text="item.title"></h3>
                                <p class="mt-1 line-clamp-2 text-xs leading-relaxed text-ink/75 sm:text-sm" x-text="item.caption"></p>
                            </div>
                        </div>

                        <div class="flex shrink-0 items-center justify-end gap-2">
                            <button
                                type="button"
                                @click="openLightbox(item.id, $event)"
                                class="inline-flex min-h-11 items-center gap-2 rounded-sm border border-forest px-4 py-2 text-xs font-semibold text-forest transition hover:bg-forest hover:text-white"
                            >
                                <span x-text="item.is_video ? 'Watch Clip' : 'Zoom & Inspect'"></span>
                                <span aria-hidden="true">&rarr;</span>
                            </button>
                        </div>
                    </article>
                </template>
            </div>

            {{-- View More Photos & Pagination Controls --}}
            <template x-if="filteredItems.length > 0">
                <div class="mt-8 flex flex-col items-center justify-between gap-4 border-t border-rule pt-6 sm:flex-row">
                    <div class="flex w-full max-w-xs flex-col gap-1.5">
                        <p class="text-xs font-medium text-muted">
                            Viewing <span class="font-semibold text-forest" x-text="visibleItems.length"></span> of
                            <span class="font-semibold text-forest" x-text="filteredItems.length"></span> items
                        </p>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-sage">
                            <div
                                class="h-full bg-forest transition-all duration-300"
                                :style="'width:' + (filteredItems.length ? Math.round((visibleItems.length / filteredItems.length) * 100) : 0) + '%'"
                            ></div>
                        </div>
                    </div>

                    <div x-show="hasMore" class="flex flex-wrap items-center justify-center gap-3">
                        <button
                            type="button"
                            @click="loadMore()"
                            class="inline-flex min-h-11 items-center gap-2 rounded-sm bg-forest px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-forest-deep"
                        >
                            <span x-text="mediaFilter === 'video' ? 'View More Videos (+' + nextBatchCount + ')' : 'View More Photos (+' + nextBatchCount + ')'"></span>
                        </button>

                        <button
                            type="button"
                            x-show="remainingCount > perPage"
                            @click="showAll()"
                            class="inline-flex min-h-11 items-center rounded-sm border border-forest px-4 py-2.5 text-sm font-semibold text-forest transition hover:bg-sage"
                        >
                            Show All (<span x-text="filteredItems.length"></span>)
                        </button>
                    </div>
                </div>
            </template>
        </div>

        {{-- Native Top-Layer Zoomable & Navigatable Lightbox Dialog --}}
        <dialog
            x-ref="lightboxDialog"
            closedby="any"
            @cancel.prevent="closeLightbox()"
            @close="handleDialogClosed()"
            @click="onBackdropClick($event)"
            @keydown="onLightboxKeydown($event)"
            aria-labelledby="lightbox-dialog-title-{{ $sectionId }}"
            class="sibhn-gallery-dialog m-0 h-dvh max-h-none w-screen max-w-none bg-transparent p-0 text-white"
        >
            <div class="flex h-full w-full flex-col justify-between bg-[#0a1d1f]/95">
                {{-- Top Toolbar --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-white/15 bg-black/35 px-4 py-3 sm:px-6" role="toolbar" aria-label="Media lightbox controls">
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="rounded-xs bg-gold px-2 py-0.5 font-bold text-forest-deep" x-text="currentItem?.is_video ? 'Video' : 'Photo'"></span>
                            <span class="font-semibold text-gold-soft" x-text="currentItem ? ((currentItem.year ? currentItem.year + ' · ' : '') + currentItem.folder_name) : ''"></span>
                            <span class="text-white/70" x-text="filteredItems.length ? (activeIndex + 1) + ' / ' + filteredItems.length : ''"></span>
                        </div>
                        <h2 id="lightbox-dialog-title-{{ $sectionId }}" class="mt-1 truncate text-sm font-semibold text-white sm:text-base" x-text="currentItem?.title || ''"></h2>
                    </div>

                    <div class="flex shrink-0 flex-wrap items-center gap-2">
                        <template x-if="currentItem && !currentItem.is_video">
                            <div class="inline-flex items-center rounded-sm border border-white/20 bg-white/10 p-0.5">
                                <button
                                    type="button"
                                    @click="zoomOut()"
                                    :disabled="zoom <= 1"
                                    aria-label="Zoom out"
                                    class="min-h-10 min-w-10 px-2.5 text-sm font-bold text-white transition hover:bg-white/15 disabled:opacity-35"
                                >
                                    &minus;
                                </button>
                                <button
                                    type="button"
                                    @click="resetZoom()"
                                    aria-label="Reset zoom"
                                    class="min-h-10 px-2.5 text-xs font-semibold text-gold-soft hover:bg-white/15"
                                    x-text="Math.round(zoom * 100) + '%'"
                                ></button>
                                <button
                                    type="button"
                                    @click="zoomIn()"
                                    :disabled="zoom >= 3"
                                    aria-label="Zoom in"
                                    class="min-h-10 min-w-10 px-2.5 text-sm font-bold text-white transition hover:bg-white/15 disabled:opacity-35"
                                >
                                    +
                                </button>
                            </div>
                        </template>

                        <template x-if="currentItem?.external_url">
                            <a
                                :href="currentItem.external_url"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-10 items-center rounded-sm border border-gold/45 px-3 py-1.5 text-xs font-semibold text-gold-soft transition hover:border-gold hover:bg-gold hover:text-forest-deep"
                            >
                                Drive &#8599;
                            </a>
                        </template>

                        <button
                            x-ref="closeBtn"
                            type="button"
                            @click="closeLightbox()"
                            aria-label="Close lightbox"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-sm border border-white/30 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-white hover:text-forest-deep"
                        >
                            <span>Close</span>
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                </div>

                {{-- Main Interactive Stage --}}
                <div class="relative flex min-h-0 flex-1 items-center justify-center overflow-hidden px-3 py-4 sm:px-14">
                    <button
                        type="button"
                        @click="prevItem()"
                        x-show="filteredItems.length > 1"
                        aria-label="Previous item"
                        class="absolute left-2 top-1/2 z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/25 bg-black/55 text-white shadow-lg transition hover:border-gold hover:bg-gold hover:text-forest-deep sm:left-4"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>

                    <template x-if="currentItem && !currentItem.is_video">
                        <div
                            class="flex h-full w-full items-center justify-center overflow-hidden select-none"
                            :class="zoom > 1 ? (isDragging ? 'cursor-grabbing touch-none' : 'cursor-grab touch-none') : 'cursor-zoom-in touch-pan-x touch-pan-y'"
                            @wheel.prevent="onWheelZoom($event)"
                            @dblclick="toggleDoubleZoom()"
                            @pointerdown="startPan($event)"
                            @pointermove="movePan($event)"
                            @pointerup="endPan()"
                            @pointercancel="endPan()"
                        >
                            <img
                                :src="resolveFull(currentItem)"
                                :alt="currentItem.caption || currentItem.title"
                                x-on:error="handleImageError(currentItem, 'full')"
                                draggable="false"
                                :style="stageTransformStyle"
                                class="max-h-full max-w-full rounded-sm object-contain shadow-2xl transition-transform duration-150"
                            >
                        </div>
                    </template>

                    <template x-if="currentItem && currentItem.is_video">
                        <div class="w-full max-w-4xl">
                            <div class="aspect-video w-full overflow-hidden rounded-sm border border-white/20 bg-black shadow-2xl">
                                <template x-if="currentItem.is_local_video">
                                    <video
                                        :key="'vid-local-' + currentItem.id"
                                        controls
                                        playsinline
                                        preload="metadata"
                                        :poster="resolveThumb(currentItem)"
                                        class="h-full w-full bg-black object-contain"
                                    >
                                        <source :src="currentItem.full_url" :type="currentItem.mime_type || 'video/mp4'">
                                    </video>
                                </template>
                                <template x-if="!currentItem.is_local_video && currentItem.embed_url">
                                    <iframe
                                        :key="'vid-drive-' + currentItem.id"
                                        :src="currentItem.embed_url"
                                        :title="currentItem.title"
                                        class="h-full w-full border-0"
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                                        allowfullscreen
                                        referrerpolicy="strict-origin-when-cross-origin"
                                        sandbox="allow-scripts allow-same-origin allow-popups allow-forms allow-presentation"
                                    ></iframe>
                                </template>
                            </div>
                        </div>
                    </template>

                    <button
                        type="button"
                        @click="nextItem()"
                        x-show="filteredItems.length > 1"
                        aria-label="Next item"
                        class="absolute right-2 top-1/2 z-20 flex h-11 w-11 -translate-y-1/2 items-center justify-center rounded-full border border-white/25 bg-black/55 text-white shadow-lg transition hover:border-gold hover:bg-gold hover:text-forest-deep sm:right-4"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>

                {{-- Caption + Bottom Scrollable Thumbnail Filmstrip --}}
                <div class="border-t border-white/15 bg-black/45 px-4 py-3 sm:px-6">
                    <div class="mx-auto flex max-w-5xl flex-col gap-2.5">
                        <div class="flex flex-col justify-between gap-1 text-xs text-white/80 sm:flex-row sm:items-center">
                            <p class="line-clamp-2" x-text="currentItem?.caption || ''"></p>
                            <p class="shrink-0 font-mono text-[11px] text-white/55" x-text="currentItem?.filename || ''"></p>
                        </div>

                        <div
                            x-ref="filmstrip"
                            x-show="filteredItems.length > 1"
                            class="sibhn-scroll-rail-dark flex items-center gap-2 overflow-x-auto pb-1"
                        >
                            <template x-for="(thumbItem, idx) in filteredItems" :key="'film-' + thumbItem.id">
                                <button
                                    type="button"
                                    :data-thumb-idx="idx"
                                    @click="jumpToIndex(idx)"
                                    :aria-label="'Jump to ' + thumbItem.title"
                                    :aria-current="idx === activeIndex ? 'true' : 'false'"
                                    :class="idx === activeIndex ? 'ring-2 ring-gold opacity-100' : 'opacity-55 hover:opacity-90'"
                                    class="relative h-12 w-16 shrink-0 overflow-hidden rounded-xs bg-black/50 transition"
                                >
                                    <img
                                        :src="resolveThumb(thumbItem)"
                                        alt=""
                                        x-on:error="handleImageError(thumbItem, 'thumb')"
                                        loading="lazy"
                                        class="h-full w-full object-cover"
                                    >
                                    <span
                                        x-show="thumbItem.is_video"
                                        class="absolute inset-0 flex items-center justify-center bg-black/35 text-[9px] font-bold uppercase text-gold"
                                    >
                                        &#9654;
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>
            </div>
        </dialog>
    </section>
@endif
