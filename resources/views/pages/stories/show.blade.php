@extends('layouts.app')

@section('title', (($story['seo_title'] ?? null) ?: $story['title'].' | SIBHN Stories'))
@section('meta_description', (($story['seo_description'] ?? null) ?: $story['summary']))

@section('content')
    {{-- Publication Article Masthead on Warm Sand --}}
    <section class="sibhn-surface-sand border-b-2 border-forest">
        <div class="editorial-container pb-10 pt-10 sm:pb-12 sm:pt-14">
            <x-breadcrumbs
                tone="dark"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Stories', 'url' => route('stories.index')],
                    ['label' => $story['published_label']],
                ]"
            />
            <div class="mt-6 max-w-4xl border-t border-forest/20 pt-7">
                <div class="hero-enter flex flex-wrap items-center gap-3 text-xs font-semibold uppercase tracking-wider text-gold-deep" style="--hero-delay: 0ms;">
                    <span class="rounded-xs bg-forest px-2.5 py-0.5 font-bold text-gold">{{ $story['category'] }}</span>
                    <time datetime="{{ $story['published_at'] }}">{{ $story['published_label'] }}</time>
                    <span aria-hidden="true">&middot;</span>
                    <span class="text-muted">{{ $story['location'] }}</span>
                </div>
                <h1 class="hero-enter heading-display mt-4 text-forest" style="--hero-delay: 60ms;">
                    {{ $story['title'] }}
                </h1>
            </div>
        </div>
    </section>

    <article class="sibhn-surface-ivory">
        <div class="editorial-container py-12 sm:py-16">
            <div class="mx-auto max-w-4xl">
                <div class="rounded-md border border-rule bg-white p-2 shadow-md">
                    <x-media-frame
                        :media="$story['image']"
                        aspect="aspect-[16/9]"
                        :priority="true"
                        :show-caption="true"
                        rounded="rounded-sm"
                    />
                </div>

                <div class="mt-10 grid gap-10 lg:grid-cols-12">
                    <div data-reveal="up" class="prose-editorial space-y-5 text-base leading-relaxed text-ink sm:text-lg lg:col-span-8">
                        <p class="rounded-r-sm border-l-4 border-gold bg-sand px-5 py-4 text-lg font-medium text-forest shadow-xs">
                            {{ $story['summary'] }}
                        </p>
                        @foreach ($story['paragraphs'] as $paragraph)
                            <p>{{ $paragraph }}</p>
                        @endforeach

                        @if (! empty($storyVideos))
                            <div class="border-t border-rule pt-8">
                                <p class="eyebrow text-gold-deep">Related Video</p>
                                <h2 class="heading-sub mt-2 text-forest">Watch Outreach Documentation</h2>
                                <div class="mt-5 space-y-6">
                                    <x-video-player :video="$storyVideos[0]" />
                                    @if (count($storyVideos) > 1)
                                        <x-video-gallery :videos="array_slice($storyVideos, 1)" columns="sm:grid-cols-2" />
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>

                    <aside data-reveal="up" data-reveal-delay="80" class="space-y-6 lg:sticky lg:top-28 lg:col-span-4 lg:self-start">
                        <div class="sibhn-card p-6">
                            <p class="eyebrow text-gold-deep">Outreach Record</p>
                            <dl class="mt-4 space-y-3 text-sm">
                                <div>
                                    <dt class="text-xs uppercase tracking-wider text-muted">Location</dt>
                                    <dd class="mt-0.5 font-medium text-ink">{{ $story['location'] }}</dd>
                                </div>
                                <div>
                                    <dt class="text-xs uppercase tracking-wider text-muted">Period</dt>
                                    <dd class="mt-0.5 font-medium text-ink">
                                        <time datetime="{{ $story['published_at'] }}">{{ $story['published_label'] }}</time>
                                    </dd>
                                </div>
                                @if ($programme)
                                    <div>
                                        <dt class="text-xs uppercase tracking-wider text-muted">Programme Area</dt>
                                        <dd class="mt-0.5 font-medium">
                                            <a href="{{ route('programmes.show', $programme['slug']) }}" class="text-forest underline decoration-gold underline-offset-4 hover:text-gold-deep">
                                                {{ $programme['title'] }}
                                            </a>
                                        </dd>
                                    </div>
                                @endif
                            </dl>
                        </div>

                        <div class="sibhn-band-dark rounded-md border border-gold/25 p-6 text-white shadow-md">
                            <h2 class="text-base font-semibold text-white">Support Similar Outreaches</h2>
                            <p class="mt-2 text-sm leading-relaxed text-white/80">
                                Partner with SIBHN to expand community outreach programmes across Abia State.
                            </p>
                            <div class="mt-5">
                                <x-button :href="route('get-involved')" variant="gold" size="sm" class="w-full justify-center">
                                    <span>Partner With Us</span>
                                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                </x-button>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>
        </div>
    </article>

    @if (! empty($storyGalleryFolders))
        <x-field-gallery
            section-id="story-gallery"
            :folders="$storyGalleryFolders"
            :per-page="12"
            eyebrow="Outreach Album"
            title="More Photographs & Clips From This Outreach"
            description="Switch to list view, browse every frame in this outreach folder, or zoom in to inspect details."
            tone="ivory"
        />
    @endif

    @if (count($relatedStories) > 0)
        <section class="sibhn-surface-sage border-t border-rule-sage">
            <div class="editorial-container py-14 sm:py-20">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading
                        eyebrow="Continue Reading"
                        title="Related Stories & Updates"
                    />
                    <x-button :href="route('stories.index')" variant="ghost">
                        <span>All stories</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </x-button>
                </div>

                <div class="mt-10 grid gap-8 md:grid-cols-3">
                    @foreach ($relatedStories as $related)
                        <x-story-card :story="$related" :reveal="true" :delay="$loop->index * 75" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
