@extends('layouts.app')

@section('title', $seo['title'])
@section('meta_description', $seo['description'])
@section('meta_robots')
    <meta name="robots" content="{{ ! empty($isPreview) ? 'noindex,nofollow' : $seo['robots'] }}">
@endsection
@section('canonical')
    <link rel="canonical" href="{{ $seo['canonical'] }}">
@endsection

@push('meta')
    <meta property="og:type" content="article">
    <meta property="og:title" content="{{ $seo['og_title'] }}">
    <meta property="og:description" content="{{ $seo['og_description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    @if (! empty($seo['og_image']))
        <meta property="og:image" content="{{ $seo['og_image'] }}">
    @endif
    <meta property="article:published_time" content="{{ $seo['published_iso'] }}">
    <meta property="article:modified_time" content="{{ $seo['modified_iso'] }}">
    <meta name="twitter:card" content="{{ ! empty($seo['og_image']) ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seo['og_title'] }}">
    <meta name="twitter:description" content="{{ $seo['og_description'] }}">
    <script type="application/ld+json">{!! json_encode($seo['article_schema'], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($seo['breadcrumb_schema'], JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @if (! empty($isPreview))
        <div class="border-b border-gold bg-gold-soft px-4 py-3 text-center text-xs font-semibold text-forest-deep">
            EDITORIAL PREVIEW ({{ strtoupper($post->statusLabel()) }}) — This unpublished view is visible only to authorised SIBHN editors and administrators.
            <a href="{{ route('admin.blog.posts.edit', $post) }}" class="ml-3 underline">Return to Editor &rarr;</a>
        </div>
    @endif

    @php
        $publishedDate = $post->effectiveDisplayDate();
        $updatedDate = $post->effectiveUpdatedDate();
        $shareUrl = urlencode(route('blog.show', $post->slug));
        $shareTitle = urlencode($post->title);

        $breadcrumbItems = [
            ['label' => 'Home', 'url' => route('home')],
            ['label' => 'Blog', 'url' => route('blog.index')],
        ];
        if ($post->category && $post->category->is_active) {
            $breadcrumbItems[] = ['label' => $post->category->name, 'url' => route('blog.category', $post->category->slug)];
        }
        $breadcrumbItems[] = ['label' => $post->title];
    @endphp

    {{-- Editorial Article Masthead on Warm Sand --}}
    <section class="sibhn-surface-sand border-b-2 border-forest">
        <div class="editorial-container pb-10 pt-10 sm:pb-14 sm:pt-14">
            <x-breadcrumbs tone="dark" :items="$breadcrumbItems" />

            <div class="mt-6 max-w-4xl border-t border-forest/20 pt-7">
                <div class="hero-enter flex flex-wrap items-center gap-x-4 gap-y-2 text-xs font-semibold uppercase tracking-wider text-gold-deep" style="--hero-delay: 0ms;">
                    @if ($post->category && $post->category->is_active)
                        <a href="{{ route('blog.category', $post->category->slug) }}" class="rounded-xs bg-forest px-2.5 py-0.5 font-bold text-gold hover:bg-forest-deep">
                            {{ $post->category->name }}
                        </a>
                    @endif
                    <time datetime="{{ $publishedDate->toIso8601String() }}" class="whitespace-nowrap">{{ $publishedDate->format('j F Y') }}</time>
                    <span class="whitespace-nowrap">{{ $post->reading_time_minutes }} min read</span>
                    <span class="whitespace-nowrap text-muted">{{ number_format($post->view_count) }} {{ $post->view_count === 1 ? 'view' : 'views' }}</span>
                </div>

                <h1 class="hero-enter heading-display mt-4 text-forest" style="--hero-delay: 60ms;">
                    {{ $post->title }}
                </h1>

                @if ($post->excerpt)
                    <p class="hero-enter mt-5 max-w-3xl text-base leading-relaxed text-ink/80 sm:text-lg" style="--hero-delay: 120ms;">
                        {{ $post->excerpt }}
                    </p>
                @endif
            </div>
        </div>
    </section>

    <article class="sibhn-surface-ivory">
        <div class="editorial-container py-12 sm:py-16">
            <div class="mx-auto max-w-5xl">
                {{-- Featured Image --}}
                @if ($post->featuredMedia)
                    <figure class="mb-10 rounded-md border border-rule bg-white p-2 shadow-md">
                        <div class="overflow-hidden rounded-sm bg-sand">
                            <img
                                src="{{ $post->featuredMedia->url() }}"
                                alt="{{ $post->featured_image_alt ?: ($post->featuredMedia->alt_text ?: $post->title) }}"
                                width="{{ $post->featuredMedia->width ?? 1200 }}"
                                height="{{ $post->featuredMedia->height ?? 675 }}"
                                class="aspect-[16/9] w-full object-cover"
                            >
                        </div>
                        @php
                            $featuredCaption = trim((string) ($post->featured_image_caption ?: ($post->featuredMedia->caption ?? '')));
                            $hidePlaceholderCaption = $featuredCaption !== '' && (str_contains($featuredCaption, 'Replace with verified') || str_starts_with($featuredCaption, 'Representative '));
                        @endphp
                        @if ($featuredCaption !== '' && ! $hidePlaceholderCaption)
                            <figcaption class="px-2 pt-2.5 pb-1 text-xs text-muted">
                                {{ $featuredCaption }}
                            </figcaption>
                        @endif
                    </figure>
                @endif

                <div class="grid gap-10 lg:grid-cols-12">
                    {{-- Main Article Blocks --}}
                    <div class="prose-editorial space-y-8 lg:col-span-8">
                        <x-blog-blocks :blocks="$blocks" />

                        {{-- Tags --}}
                        @if ($post->tags->isNotEmpty())
                            <div class="border-t border-rule pt-6">
                                <p class="text-xs font-semibold uppercase tracking-wider text-muted">Tagged Topics</p>
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($post->tags as $tag)
                                        <a href="{{ route('blog.tag', $tag->slug) }}" class="rounded-sm border border-rule bg-white px-3 py-1 text-xs font-medium text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">
                                            #{{ $tag->name }}
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        {{-- Social Sharing --}}
                        <div class="sibhn-card p-6" x-data="{ copied: false }">
                            <div class="flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <p class="eyebrow text-gold-deep">Share Article</p>
                                    <p class="mt-1 text-xs text-muted">Help amplify SIBHN’s work with your network.</p>
                                </div>
                                <div class="flex flex-wrap gap-2 text-xs font-semibold">
                                    <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-sm border border-rule px-3 py-1.5 text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">LinkedIn</a>
                                    <a href="https://x.com/intent/tweet?url={{ $shareUrl }}&text={{ $shareTitle }}" target="_blank" rel="noopener noreferrer" class="rounded-sm border border-rule px-3 py-1.5 text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">X</a>
                                    <a href="https://www.facebook.com/sharer/sharer.php?u={{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-sm border border-rule px-3 py-1.5 text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">Facebook</a>
                                    <a href="https://wa.me/?text={{ $shareTitle }}%20{{ $shareUrl }}" target="_blank" rel="noopener noreferrer" class="rounded-sm border border-rule px-3 py-1.5 text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">WhatsApp</a>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard?.writeText('{{ route('blog.show', $post->slug) }}'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="rounded-sm border border-forest bg-sage px-3 py-1.5 text-forest transition-colors hover:bg-forest hover:text-white"
                                    >
                                        <span x-text="copied ? 'Link Copied' : 'Copy Link'">Copy Link</span>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Article Metadata & Author Sidebar --}}
                    <aside class="space-y-6 lg:sticky lg:top-28 lg:col-span-4 lg:self-start">
                        <div class="sibhn-card p-6">
                            <p class="eyebrow text-gold-deep">Publication Details</p>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs uppercase tracking-wider text-muted">Published</dt>
                                    <dd class="mt-0.5 font-medium text-ink">
                                        <time datetime="{{ $publishedDate->toIso8601String() }}">{{ $publishedDate->format('j F Y') }}</time>
                                    </dd>
                                </div>
                                @if ($updatedDate->gt($publishedDate))
                                    <div>
                                        <dt class="text-xs uppercase tracking-wider text-muted">Last Updated</dt>
                                        <dd class="mt-0.5 font-medium text-ink">
                                            <time datetime="{{ $updatedDate->toIso8601String() }}">{{ $updatedDate->format('j F Y') }}</time>
                                        </dd>
                                    </div>
                                @endif
                                <div>
                                    <dt class="text-xs uppercase tracking-wider text-muted">Reading Time</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $post->reading_time_minutes }} minute read</dd>
                                </div>
                                @if ($post->programme && $post->programme->is_published)
                                    <div>
                                        <dt class="text-xs uppercase tracking-wider text-muted">Related Programme</dt>
                                        <dd class="mt-0.5 font-medium">
                                            <a href="{{ route('programmes.show', $post->programme->slug) }}" class="text-forest underline decoration-gold underline-offset-4 hover:text-gold-deep">
                                                {{ $post->programme->title }}
                                            </a>
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        </div>

                        @if ($post->primaryAuthor && $post->primaryAuthor->is_active)
                            <div class="sibhn-card border-t-4 border-t-forest p-6">
                                <p class="eyebrow text-gold-deep">Author</p>
                                <div class="mt-4 flex items-center gap-3.5">
                                    @if ($post->primaryAuthor->photo)
                                        <img src="{{ $post->primaryAuthor->photo->url() }}" alt="{{ $post->primaryAuthor->name }}" class="h-14 w-14 shrink-0 rounded-full object-cover">
                                    @endif
                                    <div>
                                        <h2 class="text-base font-bold text-forest">
                                            <a href="{{ route('blog.author', $post->primaryAuthor->slug) }}" class="hover:underline">
                                                {{ $post->primaryAuthor->name }}
                                            </a>
                                        </h2>
                                        @if ($post->primaryAuthor->role_title)
                                            <p class="text-xs font-medium text-muted">{{ $post->primaryAuthor->role_title }}</p>
                                        @endif
                                    </div>
                                </div>
                                @if ($post->primaryAuthor->bio)
                                    <p class="mt-4 text-sm leading-relaxed text-muted">{{ $post->primaryAuthor->bio }}</p>
                                @endif
                                <div class="mt-4">
                                    <a href="{{ route('blog.author', $post->primaryAuthor->slug) }}" class="text-xs font-semibold text-forest hover:text-gold-deep hover:underline">
                                        View all articles by {{ $post->primaryAuthor->name }} &rarr;
                                    </a>
                                </div>
                            </div>
                        @endif

                        @php $activeContributors = $post->contributors->filter(fn ($c) => $c->is_active); @endphp
                        @if ($activeContributors->isNotEmpty())
                            <div class="sibhn-card p-6">
                                <p class="eyebrow text-gold-deep">Contributors</p>
                                <ul class="mt-4 space-y-3">
                                    @foreach ($activeContributors as $contributor)
                                        <li class="flex items-center gap-3 text-sm">
                                            @if ($contributor->photo)
                                                <img src="{{ $contributor->photo->url() }}" alt="{{ $contributor->name }}" class="h-9 w-9 shrink-0 rounded-full object-cover">
                                            @endif
                                            <div>
                                                <a href="{{ route('blog.author', $contributor->slug) }}" class="font-semibold text-forest hover:text-gold-deep hover:underline">
                                                    {{ $contributor->name }}
                                                </a>
                                                @if ($contributor->role_title)
                                                    <p class="text-xs text-muted">{{ $contributor->role_title }}</p>
                                                @endif
                                            </div>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div class="sibhn-band-dark rounded-md border border-gold/25 p-6 text-white shadow-md">
                            <h2 class="text-base font-semibold text-white">Support SIBHN’s Mission</h2>
                            <p class="mt-2 text-sm leading-relaxed text-white/80">
                                Collaborate on humanitarian outreaches, community healthcare, girl-child education, and women’s empowerment.
                            </p>
                            <div class="mt-5 flex flex-col gap-2.5">
                                <x-button :href="route('get-involved')" variant="gold" size="sm" class="w-full justify-center">
                                    <span>Partner With Us</span>
                                    <span aria-hidden="true">&rarr;</span>
                                </x-button>
                                <x-button :href="route('contact')" variant="outline-light" size="sm" class="w-full justify-center">
                                    Contact SIBHN
                                </x-button>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </article>

    @if ($relatedPosts->isNotEmpty())
        <section class="sibhn-surface-sage border-t border-rule-sage">
            <div class="editorial-container py-14 sm:py-20">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading eyebrow="Continue Reading" title="Related Blog Articles" />
                    <x-button :href="route('blog.index')" variant="ghost">
                        <span>All articles</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </x-button>
                </div>

                <div class="mt-10 grid gap-8 md:grid-cols-3">
                    @foreach ($relatedPosts as $related)
                        <x-blog-card :post="$related" :delay="$loop->index * 75" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
