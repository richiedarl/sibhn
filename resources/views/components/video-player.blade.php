@props([
    'video',
    'showMeta' => true,
    'layout' => 'stacked', // 'stacked' | 'spotlight' | 'compact'
])

@php
    $thumb = $video['thumbnail'] ?? null;
    $thumbUrl = $thumb
        ? (str_starts_with($thumb['src'], 'http') ? $thumb['src'] : asset($thumb['src']))
        : null;
    $isUploaded = ! empty($video['is_uploaded']);
    $providerLabel = $video['provider_label'] ?? 'Video';
    $dateLabel = $video['display_date'] ?? ($video['year'] ?? null);
    $isSpotlight = $layout === 'spotlight';
@endphp

<article
    x-data="{ playing: false }"
    @class([
        'sibhn-card group overflow-hidden',
        'grid items-stretch lg:grid-cols-12' => $isSpotlight,
    ])
>
    <div @class([
        'relative aspect-video overflow-hidden bg-teal-deep',
        'rounded-t-md' => ! $isSpotlight,
        'lg:col-span-7' => $isSpotlight,
    ])>
        {{-- Lazy Poster Trigger (video/iframe NOT loaded until visitor clicks Play) --}}
        <div x-show="!playing" class="relative h-full w-full">
            @if ($thumbUrl)
                <img
                    src="{{ $thumbUrl }}"
                    alt="{{ $thumb['alt'] ?: $video['title'] }}"
                    width="{{ $thumb['width'] ?? 1200 }}"
                    height="{{ $thumb['height'] ?? 675 }}"
                    loading="lazy"
                    decoding="async"
                    class="h-full w-full object-cover object-[center_22%] opacity-85 transition-transform duration-700 ease-out motion-safe:group-hover:scale-[1.03]"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-forest-deep/90 via-forest/40 to-teal/20" aria-hidden="true"></div>
            @else
                <div class="sibhn-band-dark flex h-full w-full flex-col justify-between p-6 text-white/90">
                    <span class="eyebrow text-gold">SIBHN Field Video</span>
                    <span class="max-w-md text-sm text-white/80">
                        {{ $isUploaded ? 'Direct Outreach Recording' : $providerLabel.' Documentary Stream' }}
                    </span>
                </div>
            @endif

            <div class="absolute inset-0 flex flex-col justify-between p-5 sm:p-6">
                <div class="flex flex-wrap items-center gap-2">
                    @if (! empty($video['is_featured']))
                        <span class="rounded-xs bg-gold px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wider text-forest-deep">
                            Featured
                        </span>
                    @endif
                    @if ($dateLabel)
                        <span class="rounded-xs bg-forest/90 px-2.5 py-0.5 text-xs font-semibold text-gold-soft">
                            {{ $dateLabel }}
                        </span>
                    @endif
                </div>

                <div class="flex items-end justify-between gap-4">
                    @unless ($isSpotlight)
                        <div class="max-w-lg">
                            <h3 class="font-editorial text-base font-semibold leading-snug text-white sm:text-lg">
                                {{ $video['title'] }}
                            </h3>
                        </div>
                    @else
                        <span class="text-xs font-semibold uppercase tracking-wider text-white/85">
                            Watch Field Film
                        </span>
                    @endunless

                    <button
                        type="button"
                        @click="playing = true"
                        aria-label="Play video: {{ $video['title'] }}"
                        class="inline-flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-gold text-teal-deep shadow-md transition-transform duration-200 hover:bg-white focus-visible:outline-gold motion-safe:hover:scale-105"
                    >
                        <svg aria-hidden="true" class="ml-0.5 h-6 w-6" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M8 5.14v14l11-7-11-7z" />
                        </svg>
                    </button>
                </div>
            </div>
        </div>

        {{-- Mounted Playback Surface (only created when playing === true) --}}
        <template x-if="playing">
            @if ($isUploaded && ! empty($video['video_file_url']))
                <video
                    controls
                    autoplay
                    playsinline
                    width="1280"
                    height="720"
                    preload="metadata"
                    @if ($thumbUrl) poster="{{ $thumbUrl }}" @endif
                    aria-label="{{ $video['title'] }}"
                    class="h-full w-full bg-teal-deep object-contain"
                >
                    <source src="{{ $video['video_file_url'] }}" type="{{ $video['mime_type'] ?: 'video/mp4' }}">
                    Your browser cannot play this video inline.
                    <a href="{{ $video['video_file_url'] }}" class="underline text-gold">Open the video file directly</a>.
                </video>
            @else
                <iframe
                    src="{{ $video['embed_url'] }}"
                    title="{{ $video['title'] }}"
                    class="h-full w-full border-0"
                    loading="lazy"
                    allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; fullscreen"
                    allowfullscreen
                    referrerpolicy="strict-origin-when-cross-origin"
                    sandbox="allow-scripts allow-same-origin allow-popups allow-forms allow-presentation"
                ></iframe>
            @endif
        </template>
    </div>

    <div @class([
        'p-5 sm:p-6' => ! $isSpotlight,
        'flex flex-col justify-between p-6 sm:p-8 lg:col-span-5' => $isSpotlight,
    ])>
        <div>
            @if ($showMeta && ($dateLabel || ! empty($video['programme_title'])))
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
            @endif

            @if ($showMeta)
                <h3 @class([
                    'font-editorial font-semibold leading-snug text-forest',
                    'mt-1.5 text-lg' => ! $isSpotlight,
                    'mt-2 text-xl sm:text-2xl' => $isSpotlight,
                ])>
                    {{ $video['title'] }}
                </h3>
                @if (! empty($video['description']))
                    <p class="mt-2.5 text-sm leading-relaxed text-muted sm:text-base">
                        {{ $video['description'] }}
                    </p>
                @endif
            @endif
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-rule pt-4 text-xs">
            <button
                type="button"
                x-show="!playing"
                @click="playing = true"
                class="inline-flex items-center gap-1.5 font-semibold text-forest transition-colors hover:text-gold-deep"
            >
                <span>Play video</span>
                <span aria-hidden="true" class="motion-arrow">&rarr;</span>
            </button>
            <span x-show="playing" x-cloak class="font-medium text-teal">
                {{ $isUploaded ? 'Playing uploaded video' : 'Playing embedded video' }}
            </span>

            @if ($isUploaded && ! empty($video['video_file_url']))
                <a
                    href="{{ $video['video_file_url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-muted underline decoration-rule underline-offset-4 hover:text-forest"
                >
                    Open video file
                </a>
            @elseif (! empty($video['watch_url']))
                <a
                    href="{{ $video['watch_url'] }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="text-muted underline decoration-rule underline-offset-4 hover:text-forest"
                >
                    Watch on {{ $providerLabel }}
                </a>
            @endif
        </div>
    </div>
</article>
