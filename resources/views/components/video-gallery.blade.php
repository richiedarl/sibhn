@props([
    'videos' => [],
    'columns' => 'md:grid-cols-2 lg:grid-cols-3',
])

@php
    $galleryId = 'sibhn-video-modal-'.uniqid();
@endphp

<div
    x-data="{
        activeVideo: null,
        pressedOutside: false,
        openModal(video) {
            this.activeVideo = video;
            const dialog = this.$refs.dialog;
            if (dialog && typeof dialog.showModal === 'function' && !dialog.open) {
                dialog.showModal();
            }
        },
        closeModal() {
            const dialog = this.$refs.dialog;
            if (dialog && dialog.open) {
                dialog.close();
            }
            this.activeVideo = null;
        },
        isOutsideDialog(event, dialog) {
            const rect = dialog.getBoundingClientRect();
            return event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom;
        },
        activePosterUrl() {
            const src = this.activeVideo?.thumbnail?.src;
            if (!src) return null;
            return src.startsWith('http') ? src : '/' + src.replace(/^\/+/, '');
        }
    }"
>
    <div class="grid gap-7 {{ $columns }}">
        @foreach ($videos as $video)
            @php
                $thumb = $video['thumbnail'] ?? null;
                $thumbUrl = $thumb
                    ? (str_starts_with($thumb['src'], 'http') ? $thumb['src'] : asset($thumb['src']))
                    : null;
                $isUploaded = ! empty($video['is_uploaded']);
                $providerLabel = $video['provider_label'] ?? 'Video';
                $dateLabel = $video['display_date'] ?? ($video['year'] ?? null);
            @endphp
            <article
                data-reveal="up"
                data-reveal-delay="{{ ($loop->index % 3) * 70 }}"
                class="sibhn-card group flex flex-col justify-between overflow-hidden motion-safe:hover:-translate-y-0.5"
            >
                <div>
                    <div class="relative aspect-video overflow-hidden bg-teal-deep">
                        @if ($thumbUrl)
                            <img
                                src="{{ $thumbUrl }}"
                                alt="{{ $thumb['alt'] ?: $video['title'] }}"
                                width="{{ $thumb['width'] ?? 1200 }}"
                                height="{{ $thumb['height'] ?? 675 }}"
                                loading="lazy"
                                decoding="async"
                                class="h-full w-full object-cover object-[center_22%] opacity-90 transition-transform duration-700 ease-out motion-safe:group-hover:scale-[1.03]"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-forest-deep/85 via-forest/30 to-teal/20" aria-hidden="true"></div>
                        @else
                            <div class="sibhn-band-dark flex h-full w-full flex-col justify-between p-5 text-white/85">
                                <span class="eyebrow text-gold">SIBHN Video</span>
                                <span class="text-xs text-white/75">
                                    {{ $isUploaded ? 'Direct Outreach Recording' : 'Field Documentation' }}
                                </span>
                            </div>
                        @endif

                        <div class="absolute inset-0 flex flex-col justify-between p-4">
                            <div class="flex flex-wrap items-center gap-2">
                                @if (! empty($video['is_featured']))
                                    <span class="rounded-xs bg-gold px-2.5 py-0.5 text-[10px] font-bold uppercase tracking-wider text-forest-deep">
                                        Featured
                                    </span>
                                @endif
                                @if ($dateLabel)
                                    <span class="rounded-xs bg-forest/90 px-2.5 py-0.5 text-xs font-semibold text-gold-soft">
                                        {{ $dateLabel }}
                                    </span>
                                @endif
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="button"
                                    @click="openModal(@js($video))"
                                    aria-label="Play video: {{ $video['title'] }}"
                                    class="inline-flex h-12 w-12 items-center justify-center rounded-full bg-gold text-teal-deep shadow-md transition-transform duration-200 hover:bg-white focus-visible:outline-gold motion-safe:hover:scale-105"
                                >
                                    <svg aria-hidden="true" class="ml-0.5 h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                                        <path d="M8 5.14v14l11-7-11-7z" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                            @if ($dateLabel)
                                <span class="font-semibold text-gold-deep">{{ $dateLabel }}</span>
                            @endif
                            @if (! empty($video['programme_title']))
                                @if ($dateLabel)
                                    <span aria-hidden="true">&middot;</span>
                                @endif
                                <span>{{ $video['programme_title'] }}</span>
                            @endif
                        </div>
                        <h3 class="font-editorial mt-2 text-base font-semibold leading-snug text-forest sm:text-lg">
                            {{ $video['title'] }}
                        </h3>
                        @if (! empty($video['description']))
                            <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-muted">
                                {{ $video['description'] }}
                            </p>
                        @endif
                    </div>
                </div>

                <div class="flex items-center justify-between gap-3 border-t border-rule px-6 py-4 text-xs">
                    <button
                        type="button"
                        @click="openModal(@js($video))"
                        class="inline-flex items-center gap-1.5 font-semibold text-forest transition-colors hover:text-gold-deep"
                    >
                        <span>Watch video</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </button>

                    @if ($isUploaded && ! empty($video['video_file_url']))
                        <span class="text-muted">Direct Video</span>
                    @elseif (! empty($video['watch_url']))
                        <a
                            href="{{ $video['watch_url'] }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="text-muted underline decoration-rule underline-offset-4 hover:text-forest"
                        >
                            {{ $providerLabel }}
                        </a>
                    @endif
                </div>
            </article>
        @endforeach
    </div>

    {{-- Accessible Native <dialog> Modal for Video Playback --}}
    <dialog
        x-ref="dialog"
        id="{{ $galleryId }}"
        closedby="any"
        aria-labelledby="{{ $galleryId }}-title"
        @close="activeVideo = null"
        @pointerdown="pressedOutside = isOutsideDialog($event, $el)"
        @pointerup="if (pressedOutside && isOutsideDialog($event, $el)) closeModal(); pressedOutside = false;"
        class="m-auto w-[min(94vw,58rem)] max-w-none overflow-hidden rounded-md border border-gold/30 bg-white p-0 text-ink shadow-2xl backdrop:bg-forest-deep/85"
    >
        <div class="sibhn-band-dark flex items-start justify-between gap-4 border-b border-rule px-5 py-4 text-white sm:px-6">
            <div>
                <p class="eyebrow text-gold" x-text="(activeVideo?.display_date || activeVideo?.year) ? 'Outreach Video · ' + (activeVideo.display_date || activeVideo.year) : 'SIBHN Outreach Video'"></p>
                <h2 id="{{ $galleryId }}-title" class="font-editorial mt-1 text-base font-semibold text-white sm:text-lg" x-text="activeVideo?.title ?? 'Video Player'"></h2>
            </div>
            <button
                type="button"
                @click="closeModal()"
                autofocus
                aria-label="Close video player"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-md border border-white/25 text-white transition-colors hover:border-gold hover:text-gold"
            >
                <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                    <path stroke-linecap="square" d="M6 6l12 12M18 6L6 18" />
                </svg>
            </button>
        </div>

        <div class="bg-teal-deep">
            <div class="aspect-video w-full">
                <template x-if="activeVideo && activeVideo.is_uploaded">
                    <video
                        controls
                        autoplay
                        playsinline
                        width="1280"
                        height="720"
                        preload="metadata"
                        :poster="activePosterUrl()"
                        :aria-label="activeVideo.title"
                        class="h-full w-full bg-teal-deep object-contain"
                    >
                        <source :src="activeVideo.video_file_url" :type="activeVideo.mime_type || 'video/mp4'">
                        Your browser does not support inline video playback.
                    </video>
                </template>
                <template x-if="activeVideo && !activeVideo.is_uploaded">
                    <iframe
                        :src="activeVideo.embed_url"
                        :title="activeVideo.title"
                        class="h-full w-full border-0"
                        loading="lazy"
                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                        allowfullscreen
                        referrerpolicy="strict-origin-when-cross-origin"
                        sandbox="allow-scripts allow-same-origin allow-popups allow-forms allow-presentation"
                    ></iframe>
                </template>
            </div>
        </div>

        <div class="flex flex-col gap-4 bg-sand p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <p class="text-sm leading-relaxed text-ink" x-text="activeVideo?.description || 'Watch directly in the player above.'"></p>
                <p x-show="activeVideo && !activeVideo.is_uploaded" class="mt-1 text-xs text-muted">
                    If embedded playback is unavailable or restricted by the source host, open the video directly using the link.
                </p>
            </div>
            <a
                x-show="activeVideo && (activeVideo.is_uploaded ? activeVideo.video_file_url : activeVideo.watch_url)"
                :href="activeVideo?.is_uploaded ? activeVideo?.video_file_url : activeVideo?.watch_url"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex shrink-0 items-center gap-1.5 rounded-sm border border-forest px-4 py-2 text-xs font-semibold text-forest transition-colors hover:bg-forest hover:text-white"
            >
                <span x-text="activeVideo?.is_uploaded ? 'Open Video File' : ('Watch on ' + (activeVideo?.provider_label ?? 'Platform'))">Watch on Platform</span>
                <span aria-hidden="true">&rarr;</span>
            </a>
        </div>
    </dialog>
</div>
