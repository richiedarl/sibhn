@extends('layouts.app')

@section('title', 'Blog & Insights | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Read articles, field reflections, policy insights, and community impact commentary from Social Impact for Better Humanity Network (SIBHN).')
@section('canonical')
    <link rel="canonical" href="{{ route('blog.index') }}">
@endsection

@section('content')
    {{-- Editorial Publication Masthead on Warm Sand --}}
    <section class="sibhn-surface-sand border-b-2 border-forest">
        <div class="editorial-container pb-10 pt-10 sm:pb-12 sm:pt-14">
            <x-breadcrumbs
                tone="dark"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Blog'],
                ]"
            />
            <div class="mt-6 grid items-end gap-8 border-t border-forest/20 pt-8 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <p class="hero-enter eyebrow text-gold-deep" style="--hero-delay: 0ms;">SIBHN Journal &amp; Publishing</p>
                    <h1 class="hero-enter heading-display mt-3 text-forest" style="--hero-delay: 60ms;">
                        Perspectives, Research, and Community Voices.
                    </h1>
                    <p class="hero-enter mt-4 max-w-2xl text-base leading-relaxed text-ink/80 sm:text-lg" style="--hero-delay: 120ms;">
                        In-depth commentary, field learnings, educational notes, and policy reflections advancing human dignity across Nigeria.
                    </p>
                </div>

                {{-- Search & Monthly Archive Filter --}}
                <form method="GET" action="{{ route('blog.index') }}" class="flex flex-col gap-3 border border-forest/20 bg-white p-3.5 shadow-xs sm:flex-row lg:col-span-5">
                    <div class="flex-1">
                        <label for="blog-search" class="visually-hidden">Search blog articles</label>
                        <input
                            type="search"
                            id="blog-search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Search articles..."
                            class="min-h-11 w-full rounded-xs border border-rule bg-ivory/40 px-3.5 py-2 text-sm text-ink placeholder:text-muted focus:border-forest focus:bg-white"
                        >
                    </div>
                    @if ($archives !== [])
                        <div>
                            <label for="blog-archive" class="visually-hidden">Filter by month</label>
                            <select id="blog-archive" name="archive" class="min-h-11 w-full rounded-xs border border-rule bg-ivory/40 px-3 py-2 text-sm text-ink focus:border-forest focus:bg-white sm:w-44">
                                <option value="">All Months</option>
                                @foreach ($archives as $bucket)
                                    <option value="{{ $bucket['key'] }}" @selected($archive === $bucket['key'])>
                                        {{ $bucket['label'] }} ({{ $bucket['count'] }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <button type="submit" class="min-h-11 shrink-0 rounded-xs bg-forest px-5 py-2 text-sm font-bold text-white transition-colors hover:bg-forest-deep">
                        Search
                    </button>
                </form>
            </div>

            {{-- Category Navigation Bar --}}
            @if ($categories->isNotEmpty())
                <nav aria-label="Blog Categories" class="mt-8 flex flex-wrap items-center gap-2 border-t border-forest/15 pt-5 text-xs font-semibold">
                    <a
                        href="{{ route('blog.index') }}"
                        @class([
                            'rounded-xs px-3.5 py-1.5 transition-colors',
                            'bg-forest text-white' => $search === '' && $archive === '',
                            'border border-forest/25 bg-white text-forest hover:border-forest hover:bg-forest hover:text-white' => $search !== '' || $archive !== '',
                        ])
                    >
                        All Articles
                    </a>
                    @foreach ($categories as $category)
                        <a
                            href="{{ route('blog.category', $category->slug) }}"
                            class="rounded-xs border border-forest/25 bg-white px-3.5 py-1.5 text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white"
                        >
                            {{ $category->name }}
                            <span class="ml-1 text-gold-deep">({{ $category->posts_count }})</span>
                        </a>
                    @endforeach
                </nav>
            @endif
        </div>
    </section>

    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-14 sm:py-20">
            @if ($search !== '' || $archive !== '')
                <div class="mb-8 flex flex-wrap items-center justify-between gap-3 border border-rule bg-white px-5 py-4 text-sm">
                    <p class="text-ink">
                        Showing results
                        @if ($search !== '') for <strong>"{{ $search }}"</strong> @endif
                        @if ($archive !== '') in <strong>{{ \Carbon\Carbon::createFromFormat('Y-m', $archive)->format('F Y') }}</strong> @endif
                    </p>
                    <a href="{{ route('blog.index') }}" class="text-xs font-semibold text-forest underline hover:text-gold-deep">Clear filters</a>
                </div>
            @endif

            @if ($featuredPost)
                <div class="mb-14">
                    <x-blog-card :post="$featuredPost" :featured="true" />
                </div>
            @endif

            @if ($articles->isNotEmpty())
                <div>
                    @if ($featuredPost)
                        <x-section-heading eyebrow="Latest Publications" title="Recent Articles & Reflections" />
                    @endif
                    <div class="{{ $featuredPost ? 'mt-10 ' : '' }}grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                        @foreach ($articles as $article)
                            <x-blog-card :post="$article" :delay="($loop->index % 3) * 70" />
                        @endforeach
                    </div>

                    @if ($articles->hasPages())
                        <div class="mt-12 border-t border-rule pt-8">
                            {{ $articles->links() }}
                        </div>
                    @endif
                </div>
            @elseif (! $featuredPost)
                <div class="rounded-md border border-rule bg-white p-12 text-center shadow-xs">
                    <p class="eyebrow text-gold-deep">SIBHN Blog</p>
                    <h2 class="heading-sub mt-2 text-forest">
                        {{ $search !== '' || $archive !== '' ? 'No Matching Articles Found' : 'New Articles Coming Soon' }}
                    </h2>
                    <p class="mx-auto mt-3 max-w-lg text-sm leading-relaxed text-muted">
                        @if ($search !== '' || $archive !== '')
                            Try adjusting your search keywords or browsing another month or category.
                        @else
                            SIBHN editors are preparing upcoming articles and programme commentaries. Visit Stories &amp; Updates in the meantime.
                        @endif
                    </p>
                    <div class="mt-6 flex flex-wrap justify-center gap-3">
                        @if ($search !== '' || $archive !== '')
                            <x-button :href="route('blog.index')" variant="forest" size="sm">View All Blog Articles</x-button>
                        @endif
                        <x-button :href="route('stories.index')" variant="outline" size="sm">Explore Stories &amp; Updates</x-button>
                    </div>
                </div>
            @endif

            {{-- Topics Cloud & Archive Strip --}}
            @if ($tags->isNotEmpty())
                <div class="mt-16 border-t border-rule pt-10">
                    <h2 class="eyebrow text-gold-deep">Explore by Topic</h2>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($tags as $tag)
                            <a
                                href="{{ route('blog.tag', $tag->slug) }}"
                                class="rounded-sm border border-rule bg-white px-3.5 py-1.5 text-xs font-medium text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white"
                            >
                                #{{ $tag->name }} <span class="text-muted">({{ $tag->posts_count }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </section>

    <x-cta-band
        eyebrow="Collaborate With Us"
        title="Partner on Community Impact Across Nigeria."
        description="Connect with SIBHN’s offices in Umuahia to support grassroots interventions in education, healthcare, women’s empowerment, and social justice."
        primary-label="Get Involved"
        :primary-href="route('get-involved')"
        secondary-label="Contact Our Team"
        :secondary-href="route('contact')"
    />
@endsection
