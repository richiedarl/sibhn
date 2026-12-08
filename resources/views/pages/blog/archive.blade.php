@extends('layouts.app')

@section('title', $metaTitle)
@section('meta_description', $metaDescription)

@section('content')
    <section class="sibhn-surface-sand border-b-2 border-forest">
        <div class="editorial-container pb-10 pt-10 sm:pb-12 sm:pt-14">
            <x-breadcrumbs
                tone="dark"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Blog', 'url' => route('blog.index')],
                    ['label' => $heading],
                ]"
            />

            <div class="mt-6 max-w-4xl border-t border-forest/20 pt-7">
                @if ($archiveType === 'author' && ! empty($author))
                    <div class="flex flex-col gap-6 sm:flex-row sm:items-center">
                        @if ($author->photo)
                            <img src="{{ $author->photo->url() }}" alt="{{ $author->name }}" class="h-24 w-24 shrink-0 rounded-full border-2 border-gold object-cover">
                        @endif
                        <div>
                            <p class="eyebrow text-gold-deep">{{ $eyebrow }}</p>
                            <h1 class="heading-display mt-2 text-forest">{{ $author->name }}</h1>
                            @if ($author->role_title)
                                <p class="mt-1 text-sm font-medium text-teal">{{ $author->role_title }}</p>
                            @endif
                            @if ($author->bio)
                                <p class="mt-4 text-base leading-relaxed text-ink/80">{{ $author->bio }}</p>
                            @endif
                            @php $socials = $author->safeSocialLinks(); @endphp
                            @if ($author->website_url || $socials !== [])
                                <div class="mt-4 flex flex-wrap gap-3 text-xs font-semibold text-forest">
                                    @if ($author->website_url)
                                        <a href="{{ $author->website_url }}" target="_blank" rel="noopener noreferrer" class="underline hover:text-gold-deep">Website &rarr;</a>
                                    @endif
                                    @foreach ($socials as $label => $socialUrl)
                                        <a href="{{ $socialUrl }}" target="_blank" rel="noopener noreferrer" class="underline hover:text-gold-deep">{{ $label }} &rarr;</a>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    <p class="eyebrow text-gold-deep">{{ $eyebrow }}</p>
                    <h1 class="heading-display mt-3 text-forest">{{ $heading }}</h1>
                    @if ($description)
                        <p class="mt-4 text-base leading-relaxed text-ink/80 sm:text-lg">{{ $description }}</p>
                    @endif
                    @if ($archiveType === 'category' && ! empty($category) && $category->children->where('is_active', true)->isNotEmpty())
                        <div class="mt-5 flex flex-wrap gap-2 text-xs font-semibold">
                            @foreach ($category->children->where('is_active', true) as $child)
                                <a href="{{ route('blog.category', $child->slug) }}" class="border border-forest/25 bg-white px-3 py-1 text-forest hover:border-forest hover:bg-forest hover:text-white">
                                    {{ $child->name }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                @endif
            </div>
        </div>
    </section>

    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-14 sm:py-20">
            @if ($articles->isNotEmpty())
                <div class="grid gap-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($articles as $article)
                        <x-blog-card :post="$article" :delay="($loop->index % 3) * 70" />
                    @endforeach
                </div>

                @if ($articles->hasPages())
                    <div class="mt-12 border-t border-rule pt-8">
                        {{ $articles->links() }}
                    </div>
                @endif
            @else
                <div class="rounded-md border border-rule bg-white p-12 text-center shadow-xs">
                    <h2 class="heading-sub text-forest">No Published Articles Here Yet</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm text-muted">
                        Browse the full SIBHN blog archive or explore other topics below.
                    </p>
                    <div class="mt-6">
                        <x-button :href="route('blog.index')" variant="forest" size="sm">Back to All Articles</x-button>
                    </div>
                </div>
            @endif

            @if ($categories->isNotEmpty() || $tags->isNotEmpty())
                <div class="mt-16 grid gap-8 border-t border-rule pt-10 md:grid-cols-2">
                    @if ($categories->isNotEmpty())
                        <div>
                            <h2 class="eyebrow text-gold-deep">Categories</h2>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($categories as $cat)
                                    <a href="{{ route('blog.category', $cat->slug) }}" class="rounded-sm border border-rule bg-white px-3 py-1.5 text-xs font-semibold text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">
                                        {{ $cat->name }} ({{ $cat->posts_count }})
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($tags->isNotEmpty())
                        <div>
                            <h2 class="eyebrow text-gold-deep">Topics</h2>
                            <div class="mt-4 flex flex-wrap gap-2">
                                @foreach ($tags as $t)
                                    <a href="{{ route('blog.tag', $t->slug) }}" class="rounded-sm border border-rule bg-white px-3 py-1.5 text-xs font-medium text-forest transition-colors hover:border-forest hover:bg-forest hover:text-white">
                                        #{{ $t->name }} ({{ $t->posts_count }})
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection
