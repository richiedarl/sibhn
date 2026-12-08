@extends('layouts.app')

@section('title', (($programme['seo_title'] ?? null) ?: $programme['title'].' | SIBHN Programmes'))
@section('meta_description', (($programme['seo_description'] ?? null) ?: $programme['summary']))

@section('content')
    <section class="sibhn-hero-backdrop relative overflow-hidden border-b-4 border-gold text-white">
        <div class="editorial-container relative pb-12 pt-10 sm:pb-16 sm:pt-14">
            <x-breadcrumbs
                tone="light"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Programmes', 'url' => route('programmes.index')],
                    ['label' => $programme['short_title']],
                ]"
            />
            <div class="mt-6 grid items-center gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <div class="hero-enter flex flex-wrap items-center gap-3 text-xs font-semibold uppercase tracking-widest text-gold" style="--hero-delay: 0ms;">
                        <span class="rounded-xs bg-gold px-2.5 py-0.5 font-bold text-forest-deep">Programme {{ $programme['number'] }}</span>
                        <span class="text-white/85">{{ implode(' · ', $programme['sdgs']) }}</span>
                    </div>
                    <h1 class="hero-enter heading-display mt-4 text-white" style="--hero-delay: 60ms;">
                        {{ $programme['title'] }}
                    </h1>
                    <p class="hero-enter mt-5 text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 120ms;">
                        {{ $programme['summary'] }}
                    </p>
                </div>
                <div class="relative lg:col-span-5">
                    <div aria-hidden="true" class="absolute -bottom-3 -right-3 hidden h-full w-full rounded-md border border-gold/35 bg-forest-deep/50 sm:block"></div>
                    <x-media-frame
                        :media="$programme['image']"
                        aspect="aspect-[4/3]"
                        :priority="true"
                        :ambient="true"
                        rounded="rounded-md"
                        class="relative border border-white/20 shadow-xl"
                    />
                </div>
            </div>
        </div>
    </section>

    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-12 lg:grid-cols-12">
                {{-- Main narrative --}}
                <div class="space-y-12 lg:col-span-8">
                    <div data-reveal="up" class="sibhn-card border-t-4 border-t-forest p-7 sm:p-9">
                        <p class="eyebrow text-gold-deep">Programme Overview</p>
                        <h2 class="heading-section mt-2 text-forest">Purpose &amp; Context</h2>
                        <div class="sibhn-accent-rule mt-4 h-[2px] w-16" aria-hidden="true"></div>
                        <p class="mt-5 text-base leading-relaxed text-ink sm:text-lg">
                            {{ $programme['overview'] }}
                        </p>
                    </div>

                    <div data-reveal="up">
                        <p class="eyebrow text-gold-deep">Objectives</p>
                        <h2 class="heading-sub mt-2 text-forest">What This Programme Aims to Achieve</h2>
                        <div class="mt-6 grid gap-x-8 gap-y-6 border-t border-forest/20 pt-6 sm:grid-cols-2">
                            @foreach ($programme['objectives'] as $index => $objective)
                                <div class="border-b border-rule pb-5">
                                    <span class="font-editorial text-sm font-bold text-gold-deep">{{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}</span>
                                    <p class="mt-1.5 text-sm leading-relaxed text-ink sm:text-base">{{ $objective }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div data-reveal="up" class="pt-4">
                        <p class="eyebrow text-gold-deep">Core Activities</p>
                        <h2 class="heading-sub mt-2 text-forest">How We Deliver Impact</h2>
                        <ul class="mt-5 divide-y divide-forest/15 border-y border-forest/20">
                            @foreach ($programme['activities'] as $activity)
                                <li class="flex items-start gap-3.5 py-4 text-base leading-relaxed text-ink">
                                    <span class="mt-2 h-2 w-2 shrink-0 bg-gold" aria-hidden="true"></span>
                                    <span>{{ $activity }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div data-reveal="up" class="rounded-r-sm border border-rule border-l-4 border-l-forest bg-sand p-7 shadow-xs sm:p-8">
                        <p class="eyebrow text-gold-deep">Beneficiaries</p>
                        <h2 class="heading-sub mt-2 text-forest">Who This Intervention Reaches</h2>
                        <p class="mt-3 text-base leading-relaxed text-ink/85">
                            {{ $programme['beneficiaries'] }}
                        </p>
                    </div>

                    @if (! empty($programmeVideos))
                        <div data-reveal="up" class="border-t border-rule pt-10">
                            <p class="eyebrow text-gold-deep">Field Videos</p>
                            <h2 class="heading-sub mt-2 text-forest">Programme Documentation</h2>
                            <div class="mt-6 space-y-8">
                                <x-video-player :video="$programmeVideos[0]" />
                                @if (count($programmeVideos) > 1)
                                    <x-video-gallery :videos="array_slice($programmeVideos, 1)" columns="sm:grid-cols-2" />
                                @endif
                            </div>
                        </div>
                    @endif
                </div>

                {{-- Sidebar --}}
                <aside class="space-y-8 lg:sticky lg:top-28 lg:col-span-4 lg:self-start">
                    <div data-reveal="up" class="sibhn-band-dark rounded-md border border-gold/25 p-7 text-white shadow-md">
                        <p class="eyebrow text-gold">Partner on This Programme</p>
                        <h2 class="font-editorial mt-3 text-xl font-semibold text-white">
                            Collaborate With SIBHN
                        </h2>
                        <p class="mt-3 text-sm leading-relaxed text-white/85">
                            Support field activities, co-sponsor training materials, or volunteer professional expertise for {{ $programme['title'] }}.
                        </p>
                        <div class="mt-6 flex flex-col gap-3">
                            <x-button :href="route('contact', ['subject' => 'Programme Support'])" variant="gold" class="w-full justify-center">
                                <span>Enquire About Support</span>
                                <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                            </x-button>
                            <x-button :href="route('get-involved')" variant="outline-light" class="w-full justify-center">
                                Get Involved
                            </x-button>
                        </div>
                    </div>

                    <div data-reveal="up" data-reveal-delay="80" class="sibhn-card p-7">
                        <h2 class="font-editorial text-base font-semibold text-forest">Other Intervention Areas</h2>
                        <ul class="mt-4 divide-y divide-rule">
                            @foreach ($otherProgrammes as $other)
                                <li class="py-2.5 text-sm">
                                    <a href="{{ route('programmes.show', $other['slug']) }}" class="group flex items-baseline justify-between gap-2 text-ink transition-colors hover:text-forest">
                                        <span class="group-hover:underline decoration-gold underline-offset-4">{{ $other['title'] }}</span>
                                        <span class="text-xs font-semibold text-gold-deep">{{ $other['number'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </aside>
            </div>
        </div>
    </section>

    {{-- Programme Outreach Photo & Video Gallery --}}
    @if (! empty($programmeGalleryFolders))
        <x-field-gallery
            section-id="programme-gallery"
            :folders="$programmeGalleryFolders"
            :per-page="8"
            eyebrow="Outreach Album"
            title="Field Documentation for This Programme"
            :description="'Browse photographs and video clips captured during field activities under '.$programme['short_title'].'.'"
            tone="sage"
        />
    @endif

    {{-- Related Stories --}}
    @if (count($relatedStories) > 0)
        <section class="sibhn-surface-sage border-t border-rule-sage">
            <div class="editorial-container py-16 sm:py-20">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                    <x-section-heading
                        eyebrow="Field Updates"
                        title="Related Impact Stories"
                    />
                    <x-button :href="route('stories.index')" variant="ghost">
                        <span>All stories</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </x-button>
                </div>

                <div class="mt-10 grid gap-8 md:grid-cols-3">
                    @foreach ($relatedStories as $story)
                        <x-story-card :story="$story" :reveal="true" :delay="$loop->index * 80" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif
@endsection
