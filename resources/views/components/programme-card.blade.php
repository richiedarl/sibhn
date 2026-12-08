@props([
    'programme',
    'layout' => 'split',
    'reverse' => false,
    'reveal' => false,
    'delay' => 0,
])

@if ($layout === 'split')
    <article
        @if ($reveal)
            data-reveal="up"
            data-reveal-delay="{{ $delay }}"
        @endif
        class="sibhn-card group grid items-center gap-8 p-6 sm:p-8 lg:grid-cols-12 lg:gap-12"
    >
        <div @class(['relative lg:col-span-5', 'lg:order-2' => $reverse])>
            <div aria-hidden="true" class="absolute -bottom-3 -right-3 hidden h-full w-full rounded-sm border border-gold/40 bg-sand lg:block"></div>
            <a href="{{ route('programmes.show', $programme['slug']) }}" class="relative block overflow-hidden rounded-sm">
                <x-media-frame :media="$programme['image']" aspect="aspect-[4/3]" rounded="rounded-sm" />
            </a>
        </div>
        <div @class(['lg:col-span-7', 'lg:order-1' => $reverse])>
            <div class="flex flex-wrap items-center gap-3">
                <span class="inline-flex h-7 items-center rounded-xs bg-forest px-2.5 text-xs font-bold tracking-widest text-gold">
                    {{ $programme['number'] }}
                </span>
                <span class="h-px w-8 bg-rule transition-all duration-300 group-hover:w-12 group-hover:bg-gold" aria-hidden="true"></span>
                <span class="text-xs font-medium text-muted">{{ implode(' · ', $programme['sdgs']) }}</span>
            </div>
            <h2 class="heading-sub mt-4 text-forest">
                <a href="{{ route('programmes.show', $programme['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                    {{ $programme['title'] }}
                </a>
            </h2>
            <p class="mt-3 text-base leading-relaxed text-muted">
                {{ $programme['overview'] }}
            </p>
            <div class="mt-6 flex flex-wrap items-center gap-6 border-t border-rule pt-4">
                <a href="{{ route('programmes.show', $programme['slug']) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
                    <span>Explore programme details</span>
                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                </a>
            </div>
        </div>
    </article>
@elseif ($layout === 'index')
    <article
        @if ($reveal)
            data-reveal="up"
            data-reveal-delay="{{ $delay }}"
        @endif
        class="group flex flex-col justify-between border-t border-forest/25 pt-5"
    >
        <div>
            <div class="flex items-center justify-between gap-3">
                <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">
                    Pillar {{ $programme['number'] }}
                </span>
                <span class="text-[11px] font-medium text-muted">
                    {{ implode(' · ', array_slice($programme['sdgs'], 0, 2)) }}
                </span>
            </div>
            <h3 class="font-editorial mt-3 text-lg font-semibold leading-snug text-forest">
                <a href="{{ route('programmes.show', $programme['slug']) }}" class="transition-colors hover:text-teal hover:underline decoration-gold underline-offset-4">
                    {{ $programme['title'] }}
                </a>
            </h3>
            <p class="mt-2.5 text-sm leading-relaxed text-muted">
                {{ $programme['summary'] }}
            </p>
        </div>
        <a href="{{ route('programmes.show', $programme['slug']) }}" class="mt-4 inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
            <span>Explore pillar</span>
            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
        </a>
    </article>
@else
    <article
        @if ($reveal)
            data-reveal="up"
            data-reveal-delay="{{ $delay }}"
        @endif
        class="sibhn-card group flex flex-col justify-between p-6 motion-safe:hover:-translate-y-0.5"
    >
        <div>
            <div class="flex items-center justify-between gap-2.5">
                <span class="inline-flex h-6 items-center rounded-xs bg-sage px-2.5 text-xs font-bold tracking-widest text-forest">
                    {{ $programme['number'] }}
                </span>
                <span class="h-px flex-1 bg-rule transition-all duration-300 group-hover:bg-gold" aria-hidden="true"></span>
            </div>
            <h3 class="font-editorial mt-4 text-lg font-semibold leading-snug text-forest">
                <a href="{{ route('programmes.show', $programme['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                    {{ $programme['title'] }}
                </a>
            </h3>
            <p class="mt-2.5 text-sm leading-relaxed text-muted">
                {{ $programme['summary'] }}
            </p>
        </div>
        <a href="{{ route('programmes.show', $programme['slug']) }}" class="mt-5 inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
            <span>View programme</span>
            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
        </a>
    </article>
@endif
