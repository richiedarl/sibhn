@extends('layouts.app')

@section('title', 'Our Impact | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Explore SIBHN’s documented community impact from 2021 to 2026 across Abia State, including humanitarian relief, free medical care, women’s skills acquisition, menstrual hygiene sensitisation, and justice-sector reform.')

@section('content')
    {{-- Atmospheric Dark Photographic Impact Hero with Integrated Headline Statistics --}}
    <section class="sibhn-band-dark relative overflow-hidden border-b-4 border-gold text-white">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0">
            <img
                src="{{ asset($media['community_health']['src']) }}"
                alt=""
                width="{{ $media['community_health']['width'] ?? 1200 }}"
                height="{{ $media['community_health']['height'] ?? 896 }}"
                class="h-full w-full object-cover object-center opacity-30"
            >
            <div class="absolute inset-0 bg-gradient-to-r from-[#0C2A23]/95 via-[#123B32]/85 to-[#133034]/75"></div>
        </div>

        <div class="editorial-container relative pb-12 pt-12 sm:pb-16 sm:pt-16">
            <x-breadcrumbs
                tone="light"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Our Impact'],
                ]"
            />
            <div class="mt-6 max-w-3xl">
                <p class="hero-enter eyebrow text-gold" style="--hero-delay: 0ms;">Documented Impact · 2021–2026</p>
                <h1 class="hero-enter heading-display mt-3 text-white" style="--hero-delay: 60ms;">
                    Real Communities. Verified Field Engagements.
                </h1>
                <p class="hero-enter mt-5 text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 120ms;">
                    Our record reflects consistent grassroots work across Abia State from 2021 to 2026, paired with ongoing justice-sector advocacy.
                </p>
            </div>

            <dl class="hero-enter mt-10 grid gap-6 border-t border-white/20 pt-8 sm:grid-cols-3" style="--hero-delay: 140ms;">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-white/70">2025 Ndoru Outreach</dt>
                    <dd
                        class="font-editorial mt-1.5 text-2xl font-bold text-gold sm:text-3xl"
                        data-counter="100"
                        data-counter-start="20"
                        data-counter-suffix="+ Women Trained"
                    >100+ Women Trained</dd>
                    <dd class="mt-1 text-sm text-white/75">Liquid soap and custard production in Ikwano LGA</dd>
                </div>
                <div class="sm:border-l sm:border-white/20 sm:pl-6">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-white/70">2023 Awoja Medical Outreach</dt>
                    <dd
                        class="font-editorial mt-1.5 text-2xl font-bold text-white sm:text-3xl"
                        data-counter="200"
                        data-counter-start="40"
                        data-counter-suffix="+ Beneficiaries"
                    >200+ Beneficiaries</dd>
                    <dd class="mt-1 text-sm text-white/75">Free medical and humanitarian outreach in Bende LGA</dd>
                </div>
                <div class="sm:border-l sm:border-white/20 sm:pl-6">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-white/70">2022 Ohokobe Afara Outreach</dt>
                    <dd
                        class="font-editorial mt-1.5 text-2xl font-bold text-gold-soft sm:text-3xl"
                        data-counter="60"
                        data-counter-start="10"
                        data-counter-suffix="+ Beneficiaries"
                    >60+ Beneficiaries</dd>
                    <dd class="mt-1 text-sm text-white/75">Christmas humanitarian relief in Umuahia</dd>
                </div>
            </dl>
        </div>
    </section>

    {{-- Chronological Programme Timeline (Unboxed Editorial Alternating Spreads on Warm Ivory) --}}
    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-16 sm:py-20">
            <x-section-heading
                eyebrow="Chronological Timeline"
                title="2021–2026 Community Interventions"
                description="Documented community outreaches listed chronologically with locations, scope, and verified beneficiary records."
            />

            <div class="relative mt-12">
                {{-- Vertical progress rail --}}
                <div aria-hidden="true" class="pointer-events-none absolute bottom-10 left-3 top-10 hidden w-[2px] bg-forest/15 lg:block">
                    <div class="timeline-track-fill sibhn-accent-rule h-full w-full"></div>
                </div>

                <div class="divide-y divide-forest/15 border-y border-forest/20 lg:pl-10">
                    @foreach ($timeline as $index => $entry)
                        <article
                            data-reveal="up"
                            data-reveal-delay="40"
                            class="group relative grid items-center gap-8 py-10 lg:grid-cols-12 lg:gap-12"
                        >
                            <span
                                aria-hidden="true"
                                class="timeline-marker absolute -left-[2.2rem] top-12 hidden h-3.5 w-3.5 rounded-full border-2 border-forest/40 bg-ivory lg:block"
                            ></span>
                            <div class="lg:col-span-5 {{ $index % 2 === 1 ? 'lg:order-2' : '' }}">
                                <x-media-frame :media="$entry['image']" aspect="aspect-[4/3]" :show-caption="true" rounded="rounded-sm" class="shadow-md" />
                            </div>
                            <div class="lg:col-span-7 {{ $index % 2 === 1 ? 'lg:order-1' : '' }}">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="rounded-xs bg-forest px-3 py-1 text-sm font-bold text-gold transition-transform duration-200 group-hover:scale-[1.03]">
                                        {{ $entry['year'] }}
                                    </span>
                                    <span class="text-sm font-medium text-muted">{{ $entry['location'] }}</span>
                                    @if (! empty($entry['beneficiaries']))
                                        <span class="text-xs font-bold uppercase tracking-wider text-gold-deep">
                                            · {{ $entry['beneficiaries'] }}
                                        </span>
                                    @endif
                                </div>
                                <h2 class="heading-sub mt-4 text-forest">{{ $entry['title'] }}</h2>
                                <p class="mt-3 text-base leading-relaxed text-ink/85">
                                    {{ $entry['summary'] }}
                                </p>
                                <div class="mt-6 flex flex-wrap gap-5 text-sm font-semibold">
                                    @if (! empty($entry['story_slug']))
                                        <a href="{{ route('stories.show', $entry['story_slug']) }}" class="inline-flex items-center gap-1.5 text-forest hover:text-gold-deep hover:underline underline-offset-4">
                                            <span>Read outreach report</span>
                                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                        </a>
                                    @endif
                                    @if (! empty($entry['programme_slug']))
                                        <a href="{{ route('programmes.show', $entry['programme_slug']) }}" class="text-muted transition-colors hover:text-forest hover:underline underline-offset-4">
                                            Related programme
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    {{-- Justice-Sector Intervention (Deep Teal Band) --}}
    @if ($justiceIntervention)
        <section class="sibhn-band-teal relative overflow-hidden border-t border-white/10 text-white">
            <div aria-hidden="true" class="sibhn-dot-surface-dark pointer-events-none absolute inset-0 opacity-40"></div>
            <div class="editorial-container relative py-16 sm:py-20">
                <div class="grid items-center gap-10 lg:grid-cols-12">
                    <div data-reveal="up" class="lg:col-span-7">
                        <p class="eyebrow inline-flex items-center gap-2 text-gold">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                            <span>{{ $justiceIntervention['eyebrow'] }}</span>
                        </p>
                        <h2 class="heading-section mt-3 text-white">
                            {{ $justiceIntervention['title'] }}
                        </h2>
                        <p class="mt-4 text-base leading-relaxed text-white/85 sm:text-lg">
                            {{ $justiceIntervention['summary'] }}
                        </p>
                        <ul class="mt-6 space-y-3">
                            @foreach ($justiceIntervention['highlights'] as $highlight)
                                <li class="flex items-start gap-3 text-sm leading-relaxed text-white/90 sm:text-base">
                                    <span class="mt-2 h-2 w-2 shrink-0 rounded-full bg-gold" aria-hidden="true"></span>
                                    <span>{{ $highlight }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <div class="mt-8 flex flex-wrap gap-4">
                            @if (! empty($justiceIntervention['story_slug']))
                                <x-button :href="route('stories.show', $justiceIntervention['story_slug'])" variant="gold">
                                    <span>Read Justice Intervention Update</span>
                                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                </x-button>
                            @endif
                            @if (! empty($justiceIntervention['programme_slug']))
                                <x-button :href="route('programmes.show', $justiceIntervention['programme_slug'])" variant="outline-light">
                                    Explore Social Justice Programme
                                </x-button>
                            @endif
                        </div>
                    </div>
                    <div data-reveal="right" data-reveal-delay="80" class="lg:col-span-5">
                        <x-media-frame :media="$justiceIntervention['image']" aspect="aspect-[4/3]" rounded="rounded-lg" class="border border-white/25 shadow-xl" />
                    </div>
                </div>
            </div>
        </section>
    @endif

    {{-- Interactive Field Photo & Video Archive --}}
    @if (! empty($impactGalleryFolders))
        <x-field-gallery
            section-id="impact-gallery"
            :folders="$impactGalleryFolders"
            :per-page="12"
            eyebrow="Field Photography & Documentation"
            title="Our Impact in Pictures & Video"
            description="Browse authentic outreach photographs and video reels across Imenyi, Amuzuku Girls Secondary School, Awoja, Ohokobe Afara, and Ohiya. Switch between folders, grid or list layouts, and open any item to zoom and inspect."
            tone="sage"
        />
    @endif

    {{-- Impact Video Gallery --}}
    @if (! empty($impactVideos))
        @php
            $featuredImpactVideos = array_values(array_filter($impactVideos, static fn (array $v): bool => ! empty($v['is_featured'])));
            $standardImpactVideos = array_values(array_filter($impactVideos, static fn (array $v): bool => empty($v['is_featured'])));

            $groupedByYear = [];
            foreach ($standardImpactVideos as $videoItem) {
                $yearKey = ! empty($videoItem['year']) ? (string) $videoItem['year'] : 'Field Archive';
                $groupedByYear[$yearKey][] = $videoItem;
            }
            $hasMultipleYearGroups = count($groupedByYear) > 1;
        @endphp
        <section id="impact-videos" class="sibhn-surface-sand border-t border-rule">
            <div class="editorial-container py-16 sm:py-20">
                <x-section-heading
                    eyebrow="Video Documentation"
                    title="Outreaches in Motion"
                    description="Watch documented community interventions, skills workshops, and field visits organised across SIBHN's years of community action."
                />

                @if (! empty($featuredImpactVideos))
                    <div class="mt-12 space-y-8">
                        @if (count($featuredImpactVideos) === 1)
                            <div data-reveal="up">
                                <x-video-player :video="$featuredImpactVideos[0]" layout="spotlight" />
                            </div>
                        @else
                            <x-video-gallery :videos="$featuredImpactVideos" columns="md:grid-cols-2" />
                        @endif
                    </div>
                @endif

                @if (! empty($standardImpactVideos))
                    @if ($hasMultipleYearGroups)
                        <div class="mt-14 space-y-12 border-t border-rule pt-12">
                            @foreach ($groupedByYear as $yearHeading => $yearVideos)
                                <div>
                                    <div class="mb-6 flex items-baseline justify-between border-b border-rule pb-3">
                                        <h3 class="font-editorial text-xl font-bold text-forest">{{ $yearHeading }} Interventions</h3>
                                        <span class="text-xs font-semibold uppercase tracking-wider text-gold-deep">
                                            {{ count($yearVideos) }} {{ count($yearVideos) === 1 ? 'Video' : 'Videos' }}
                                        </span>
                                    </div>
                                    <x-video-gallery :videos="$yearVideos" />
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="{{ ! empty($featuredImpactVideos) ? 'mt-12 border-t border-rule pt-12' : 'mt-12' }}">
                            @if (count($standardImpactVideos) === 1)
                                <x-video-player :video="$standardImpactVideos[0]" layout="spotlight" />
                            @else
                                <x-video-gallery :videos="$standardImpactVideos" />
                            @endif
                        </div>
                    @endif
                @endif
            </div>
        </section>
    @endif

    {{-- SDG Contribution Summary (Unboxed Official-Colour Index on Soft Sage) --}}
    <section class="sibhn-surface-sage border-t border-rule-sage">
        <div class="editorial-container py-16 sm:py-20">
            <x-sdg-index
                :sdgs="$sdgs"
                eyebrow="Sustainable Development Alignment"
                title="Contributing to Nine UN Sustainable Development Goals."
            />
        </div>
    </section>
@endsection
