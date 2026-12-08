@props([
    'post',
    'featured' => false,
    'delay' => 0,
])

@php
    $date = $post->effectiveDisplayDate();
    $media = $post->featuredMedia;
    $alt = $post->featured_image_alt ?: ($media?->alt_text ?: $post->title);
@endphp

@if ($featured)
    <article
        data-reveal="up"
        class="sibhn-card group grid items-stretch overflow-hidden lg:grid-cols-12"
    >
        <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden bg-sand lg:col-span-6">
            @if ($media)
                <img
                    src="{{ $media->url() }}"
                    alt="{{ $alt }}"
                    width="{{ $media->width ?? 1200 }}"
                    height="{{ $media->height ?? 800 }}"
                    loading="eager"
                    class="h-full w-full object-cover aspect-[16/10] transition-transform duration-700 ease-out motion-safe:group-hover:scale-[1.03]"
                >
            @else
                <div class="sibhn-band-dark flex h-full min-h-64 w-full items-end p-8 text-white">
                    <span class="eyebrow text-gold">Featured Article</span>
                </div>
            @endif
        </a>

        <div class="flex flex-col justify-between p-7 sm:p-10 lg:col-span-6">
            <div>
                <div class="flex flex-wrap items-center gap-2.5 text-xs font-semibold uppercase tracking-wider">
                    <span class="rounded-xs bg-gold px-2.5 py-0.5 text-[11px] font-bold text-forest-deep">Featured</span>
                    @if ($post->category && $post->category->is_active)
                        <a href="{{ route('blog.category', $post->category->slug) }}" class="rounded-xs bg-sage px-2.5 py-0.5 text-forest hover:bg-forest hover:text-white">
                            {{ $post->category->name }}
                        </a>
                    @endif
                    <time datetime="{{ $date->toDateString() }}" class="text-muted">{{ $date->format('j M Y') }}</time>
                    <span aria-hidden="true" class="text-muted/60">&middot;</span>
                    <span class="text-muted">{{ $post->reading_time_minutes }} min read</span>
                </div>

                <h2 class="heading-section mt-4 text-forest">
                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                        {{ $post->title }}
                    </a>
                </h2>

                @if ($post->excerpt)
                    <p class="mt-4 text-base leading-relaxed text-muted">
                        {{ $post->excerpt }}
                    </p>
                @endif
            </div>

            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 border-t border-rule pt-5">
                @if ($post->primaryAuthor && $post->primaryAuthor->is_active)
                    <a href="{{ route('blog.author', $post->primaryAuthor->slug) }}" class="inline-flex items-center gap-2.5 text-xs">
                        @if ($post->primaryAuthor->photo)
                            <img src="{{ $post->primaryAuthor->photo->url() }}" alt="{{ $post->primaryAuthor->name }}" class="h-8 w-8 rounded-full object-cover ring-1 ring-forest/20">
                        @endif
                        <div>
                            <p class="font-semibold text-forest hover:text-gold-deep hover:underline">{{ $post->primaryAuthor->name }}</p>
                            @if ($post->primaryAuthor->role_title)
                                <p class="text-[11px] text-muted">{{ $post->primaryAuthor->role_title }}</p>
                            @endif
                        </div>
                    </a>
                @else
                    <span class="text-xs font-medium text-muted">SIBHN Editorial</span>
                @endif

                <a href="{{ route('blog.show', $post->slug) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
                    <span>Read full article</span>
                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                </a>
            </div>
        </div>
    </article>
@else
    <article
        data-reveal="up"
        data-reveal-delay="{{ $delay }}"
        class="sibhn-card group flex flex-col justify-between overflow-hidden motion-safe:hover:-translate-y-0.5"
    >
        <div>
            <a href="{{ route('blog.show', $post->slug) }}" class="block overflow-hidden bg-sand">
                @if ($media)
                    <img
                        src="{{ $media->url() }}"
                        alt="{{ $alt }}"
                        width="{{ $media->width ?? 800 }}"
                        height="{{ $media->height ?? 500 }}"
                        loading="lazy"
                        decoding="async"
                        class="aspect-[16/10] w-full object-cover transition-transform duration-700 ease-out motion-safe:group-hover:scale-[1.03]"
                    >
                @else
                    <div class="sibhn-band-dark flex aspect-[16/10] w-full items-end p-5 text-white">
                        <span class="eyebrow text-gold">SIBHN Journal</span>
                    </div>
                @endif
            </a>

            <div class="p-6">
                <div class="flex flex-wrap items-center gap-2 text-xs text-muted">
                    @if ($post->category && $post->category->is_active)
                        <a href="{{ route('blog.category', $post->category->slug) }}" class="rounded-xs bg-sage px-2 py-0.5 font-semibold uppercase tracking-wider text-forest hover:bg-forest hover:text-white">
                            {{ $post->category->name }}
                        </a>
                    @endif
                    <time datetime="{{ $date->toDateString() }}">{{ $date->format('j M Y') }}</time>
                    <span aria-hidden="true">&middot;</span>
                    <span>{{ $post->reading_time_minutes }} min read</span>
                </div>

                <h3 class="font-editorial mt-3 text-lg font-semibold leading-snug text-forest">
                    <a href="{{ route('blog.show', $post->slug) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                        {{ $post->title }}
                    </a>
                </h3>

                @if ($post->excerpt)
                    <p class="mt-2.5 line-clamp-3 text-sm leading-relaxed text-muted">
                        {{ $post->excerpt }}
                    </p>
                @endif
            </div>
        </div>

        <div class="flex items-center justify-between gap-3 border-t border-rule px-6 py-4 text-xs">
            @if ($post->primaryAuthor && $post->primaryAuthor->is_active)
                <a href="{{ route('blog.author', $post->primaryAuthor->slug) }}" class="font-medium text-ink hover:text-forest hover:underline">
                    By {{ $post->primaryAuthor->name }}
                </a>
            @else
                <span class="text-muted">SIBHN Editorial</span>
            @endif

            <a href="{{ route('blog.show', $post->slug) }}" class="inline-flex items-center gap-1 font-semibold text-forest hover:text-gold-deep">
                <span>Read</span>
                <span aria-hidden="true" class="motion-arrow">&rarr;</span>
            </a>
        </div>
    </article>
@endif
