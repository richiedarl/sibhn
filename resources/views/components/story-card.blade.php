@props([
    'story',
    'featured' => false,
    'reveal' => false,
    'delay' => 0,
])

@if ($featured)
    <article
        @if ($reveal)
            data-reveal="up"
            data-reveal-delay="{{ $delay }}"
        @endif
        class="sibhn-card group grid items-stretch overflow-hidden lg:grid-cols-12"
    >
        <div class="lg:col-span-7">
            <a href="{{ route('stories.show', $story['slug']) }}" class="block h-full overflow-hidden">
                <x-media-frame :media="$story['image']" aspect="aspect-[16/10] lg:aspect-auto lg:h-full" rounded="rounded-none" class="h-full" />
            </a>
        </div>
        <div class="flex flex-col justify-between p-7 sm:p-10 lg:col-span-5">
            <div>
                <div class="flex flex-wrap items-center gap-3 text-xs">
                    <span class="rounded-xs bg-gold px-2.5 py-1 font-bold uppercase tracking-wider text-forest-deep">
                        Featured Story
                    </span>
                    <time datetime="{{ $story['published_at'] }}" class="font-medium text-muted">
                        {{ $story['published_label'] }}
                    </time>
                </div>
                <h2 class="heading-sub mt-5 text-forest">
                    <a href="{{ route('stories.show', $story['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                        {{ $story['title'] }}
                    </a>
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">
                    {{ $story['summary'] }}
                </p>
            </div>
            <div class="mt-8 flex items-center justify-between border-t border-rule pt-5 text-sm">
                <span class="text-xs font-medium text-muted">{{ $story['location'] }}</span>
                <a href="{{ route('stories.show', $story['slug']) }}" class="inline-flex items-center gap-1.5 font-semibold text-forest transition-colors hover:text-gold-deep">
                    <span>Read story</span>
                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                </a>
            </div>
        </div>
    </article>
@else
    <article
        @if ($reveal)
            data-reveal="up"
            data-reveal-delay="{{ $delay }}"
        @endif
        class="sibhn-card group flex flex-col justify-between overflow-hidden motion-safe:hover:-translate-y-0.5"
    >
        <div>
            <a href="{{ route('stories.show', $story['slug']) }}" class="block overflow-hidden">
                <x-media-frame :media="$story['image']" aspect="aspect-[16/10]" rounded="rounded-none" />
            </a>
            <div class="p-6">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    <span class="font-semibold uppercase tracking-wider text-gold-deep">{{ $story['category'] }}</span>
                    <span aria-hidden="true">&middot;</span>
                    <time datetime="{{ $story['published_at'] }}">{{ $story['published_label'] }}</time>
                </div>
                <h3 class="font-editorial mt-2.5 text-lg font-semibold leading-snug text-forest">
                    <a href="{{ route('stories.show', $story['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                        {{ $story['title'] }}
                    </a>
                </h3>
                <p class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-muted">
                    {{ $story['summary'] }}
                </p>
            </div>
        </div>
        <div class="flex items-center justify-between border-t border-rule px-6 py-4 text-xs text-muted">
            <span>{{ $story['location'] }}</span>
            <a href="{{ route('stories.show', $story['slug']) }}" class="inline-flex items-center gap-1 font-semibold text-forest transition-colors hover:text-gold-deep">
                <span>Read more</span>
                <span aria-hidden="true" class="motion-arrow">&rarr;</span>
            </a>
        </div>
    </article>
@endif
