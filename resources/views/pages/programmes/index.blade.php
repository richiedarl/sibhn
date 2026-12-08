@extends('layouts.app')

@section('title', 'Our Programmes | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Explore SIBHN’s eight areas of intervention across humanitarian assistance, women’s empowerment, girl-child education, healthcare, menstrual hygiene, social justice, civic education, and sustainable development.')

@section('content')
    {{-- Connected Architectural Introduction + Lead Intervention Index --}}
    <section class="sibhn-band-teal relative overflow-hidden border-b-4 border-gold text-white">
        <div class="editorial-container relative pb-12 pt-10 sm:pb-16 sm:pt-14">
            <x-breadcrumbs
                tone="light"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Programmes'],
                ]"
            />
            <div class="mt-6 grid items-end gap-10 lg:grid-cols-12">
                <div class="lg:col-span-7">
                    <p class="hero-enter eyebrow text-gold" style="--hero-delay: 0ms;">Our Programmes</p>
                    <h1 class="hero-enter heading-display mt-3 text-white" style="--hero-delay: 60ms;">
                        Eight Areas of Intervention Serving Human Dignity.
                    </h1>
                    <p class="hero-enter mt-5 max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 120ms;">
                        SIBHN’s work spans immediate humanitarian welfare, economic skills training, school-based health education, community medical care, justice-sector reform, and participatory development.
                    </p>
                </div>

                {{-- Direct Quick-Jump Pillar Index connecting hero directly to intervention areas --}}
                <div class="hero-enter lg:col-span-5" style="--hero-delay: 160ms;">
                    <div class="border-t border-white/20 pt-4">
                        <p class="text-[11px] font-bold uppercase tracking-widest text-gold">Jump to Intervention Area</p>
                        <ol class="mt-3 grid grid-cols-1 gap-x-6 gap-y-2 text-xs text-white/85 sm:grid-cols-2">
                            @foreach ($programmes as $pillar)
                                <li>
                                    <a href="{{ route('programmes.show', $pillar['slug']) }}" class="group inline-flex items-baseline gap-2 transition-colors hover:text-gold">
                                        <span class="font-bold text-gold">{{ $pillar['number'] }}</span>
                                        <span class="truncate group-hover:underline underline-offset-4">{{ $pillar['short_title'] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Featured Lead Programmes (01 & 02) on Warm Ivory --}}
    @php
        $featuredProgrammes = array_slice($programmes, 0, 2);
        $coreProgrammes = array_slice($programmes, 2);
    @endphp
    <section class="sibhn-surface-ivory sibhn-dot-surface border-b border-rule">
        <div class="editorial-container space-y-12 py-14 sm:py-18 lg:py-20">
            @foreach ($featuredProgrammes as $index => $programme)
                <x-programme-card
                    :programme="$programme"
                    layout="split"
                    :reverse="$index % 2 === 1"
                    :reveal="true"
                    :delay="$index === 0 ? 0 : 60"
                />
            @endforeach
        </div>
    </section>

    {{-- Interventions 03–08 Editorial Alternating Feature Rows on Warm Sand --}}
    @if (count($coreProgrammes) > 0)
        <section class="sibhn-surface-sand">
            <div class="editorial-container py-14 sm:py-18 lg:py-20">
                <x-section-heading
                    eyebrow="Core Interventions"
                    title="Education, Healthcare, Justice & Civic Empowerment."
                    description="Every pillar integrates direct community access with long-term institutional and civic resilience."
                />

                <div class="mt-12 divide-y divide-forest/15 border-y border-forest/20">
                    @foreach ($coreProgrammes as $index => $programme)
                        <article
                            data-reveal="up"
                            data-reveal-delay="40"
                            class="group grid items-center gap-8 py-10 lg:grid-cols-12 lg:gap-12"
                        >
                            <div @class(['lg:col-span-5', 'lg:order-2' => $index % 2 === 0])>
                                <a href="{{ route('programmes.show', $programme['slug']) }}" class="block overflow-hidden rounded-sm border border-forest/15 shadow-sm">
                                    <x-media-frame :media="$programme['image']" aspect="aspect-[16/10]" rounded="rounded-none" />
                                </a>
                            </div>
                            <div @class(['lg:col-span-7', 'lg:order-1' => $index % 2 === 0])>
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-bold uppercase tracking-widest text-gold-deep">
                                        Pillar {{ $programme['number'] }}
                                    </span>
                                    <span class="h-px w-8 bg-forest/25" aria-hidden="true"></span>
                                    <span class="text-xs font-medium text-muted">{{ implode(' · ', $programme['sdgs']) }}</span>
                                </div>
                                <h2 class="heading-sub mt-3 text-forest">
                                    <a href="{{ route('programmes.show', $programme['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                                        {{ $programme['title'] }}
                                    </a>
                                </h2>
                                <p class="mt-3 text-base leading-relaxed text-ink/85">
                                    {{ $programme['overview'] }}
                                </p>
                                <div class="mt-5">
                                    <a href="{{ route('programmes.show', $programme['slug']) }}" class="inline-flex items-center gap-2 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
                                        <span>Explore programme details</span>
                                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    @if (! empty($programmesVideos))
        <section class="sibhn-surface-sage border-t border-rule-sage">
            <div class="editorial-container py-16 sm:py-20">
                <x-section-heading
                    eyebrow="Programme Videos"
                    title="Field Recordings Across Our Programmes"
                    description="Explore video highlights documenting SIBHN interventions in action."
                />
                <div class="mt-10">
                    <x-video-gallery :videos="$programmesVideos" />
                </div>
            </div>
        </section>
    @endif

    <x-cta-band
        eyebrow="Collaborate With Us"
        title="Support or Partner on Any SIBHN Programme."
        description="Institutional partners, healthcare volunteers, educators, and community donors can collaborate directly on programme delivery."
        primary-label="Get Involved"
        :primary-href="route('get-involved')"
        secondary-label="Contact Our Team"
        :secondary-href="route('contact')"
    />
@endsection
