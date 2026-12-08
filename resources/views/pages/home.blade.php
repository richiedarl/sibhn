@extends('layouts.app')

@section('title', 'Social Impact for Better Humanity Network (SIBHN) | Leaving a Lasting Legacy')
@section('meta_description', 'Social Impact for Better Humanity Network (SIBHN) is a Nigerian non-governmental organisation empowering vulnerable communities through humanitarian service, women’s empowerment, education, healthcare, and social justice.')

@section('content')
    @php
        $typewriterPhrases = [
            'Building stronger communities.',
            'Empowering women and girls.',
            'Defending dignity and human rights.',
            'Bringing hope through humanitarian service.',
            'Creating lasting social impact.',
        ];
    @endphp

    {{-- Section 2: Hero (Authoritative Forest Green, Deep Teal & Warm Gold) --}}
    <section class="sibhn-hero-backdrop relative overflow-hidden border-b-4 border-gold text-white">
        <div aria-hidden="true" class="sibhn-dot-surface-dark pointer-events-none absolute inset-0 opacity-30"></div>

        <div class="editorial-container relative pb-12 pt-10 sm:pb-16 sm:pt-14 lg:pb-20 lg:pt-16">
            <div class="grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                <div class="lg:col-span-6">
                    <p class="hero-enter eyebrow inline-flex items-center gap-2 text-gold" style="--hero-delay: 0ms;">
                        <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                        <span>Est. {{ $organisation['established'] }} · Reg. No. {{ $organisation['registration_number'] }} · Nigeria</span>
                    </p>

                    <h1 class="hero-enter heading-display mt-4 text-white" style="--hero-delay: 50ms;">
                        Building a Better Humanity, One Community at a Time.
                    </h1>

                    {{-- Subtle editorial typewriter line with static fallback & discreet pause control --}}
                    <div
                        x-data="sibhnTypewriter(@js($typewriterPhrases), 'Building stronger communities.')"
                        class="hero-enter mt-5 flex items-center justify-between gap-3 border-l-2 border-gold pl-4"
                        style="--hero-delay: 95ms;"
                    >
                        <p class="font-editorial min-h-[1.75rem] text-lg font-medium italic text-gold-soft sm:text-xl" aria-live="off">
                            <span x-text="displayText">Building stronger communities.</span><span
                                x-show="!prefersReducedMotion && !isPaused"
                                class="typewriter-cursor"
                                aria-hidden="true"
                            ></span>
                        </p>
                        <button
                            type="button"
                            x-show="!prefersReducedMotion"
                            x-cloak
                            @click="togglePause()"
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-xs border border-white/20 text-white/70 transition-colors hover:border-gold hover:text-gold"
                            :aria-label="isPaused ? 'Resume rotating focus phrases' : 'Pause rotating focus phrases'"
                        >
                            <svg x-show="!isPaused" aria-hidden="true" class="h-3 w-3" viewBox="0 0 16 16" fill="currentColor">
                                <rect x="3" y="2.5" width="3.5" height="11" />
                                <rect x="9.5" y="2.5" width="3.5" height="11" />
                            </svg>
                            <svg x-show="isPaused" x-cloak aria-hidden="true" class="h-3 w-3" viewBox="0 0 16 16" fill="currentColor">
                                <path d="M4 2.5v11l9-5.5-9-5.5z" />
                            </svg>
                        </button>
                    </div>

                    <p class="hero-enter mt-5 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 120ms;">
                        Empowering vulnerable communities through humanitarian service, social justice, education, healthcare and sustainable development.
                    </p>

                    <div class="hero-enter mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center sm:gap-4" style="--hero-delay: 170ms;">
                        <x-button :href="route('programmes.index')" variant="gold" size="lg" class="w-full justify-center sm:w-auto">
                            <span>Explore Our Work</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                        <x-button :href="route('get-involved')" variant="outline-light" size="lg" class="w-full justify-center sm:w-auto">
                            Partner With Us
                        </x-button>
                    </div>

                    <p class="hero-enter mt-8 border-t border-white/15 pt-4 text-sm italic text-gold-soft/90" style="--hero-delay: 220ms;">
                        "{{ $organisation['motto'] }}"
                    </p>
                </div>

                {{-- Layered Hero Visual Composition --}}
                <div class="relative lg:col-span-6">
                    <div class="relative">
                        <x-media-frame
                            :media="$media['hero']"
                            aspect="aspect-[16/10]"
                            :priority="true"
                            :ambient="true"
                            rounded="rounded-sm"
                            class="border border-white/20 shadow-2xl"
                        />

                        {{-- Overlapping editorial caption panel --}}
                        <div class="sibhn-parallax-item -bottom-5 left-5 hidden max-w-sm rounded-xs border-l-4 border-l-gold bg-ivory px-5 py-3.5 text-ink shadow-xl sm:absolute sm:block" data-parallax data-parallax-speed="14">
                            <p class="eyebrow text-gold-deep">Field Commitment</p>
                            <p class="mt-1 text-xs font-medium leading-relaxed text-forest">
                                Direct community outreach, healthcare, education &amp; rights advocacy across Abia State, Nigeria.
                            </p>
                        </div>
                    </div>
                    <p class="mt-3 border-l-2 border-gold pl-3 text-xs text-white/80 sm:hidden">
                        Direct community outreach, healthcare, education &amp; rights advocacy across Abia State, Nigeria.
                    </p>
                </div>
            </div>

            {{-- Restrained hero scroll cue --}}
            <div class="mt-12 hidden items-center justify-between border-t border-white/15 pt-5 sm:flex lg:mt-16">
                <a href="#introduction" class="group inline-flex items-center gap-3 text-xs font-medium uppercase tracking-widest text-white/80 transition-colors hover:text-gold">
                    <span class="scroll-cue-arrow inline-flex h-6 w-6 items-center justify-center rounded-full border border-gold/45 transition-colors group-hover:border-gold" aria-hidden="true">
                        &darr;
                    </span>
                    <span>Scroll to explore our mission</span>
                </a>
                <span class="text-xs text-white/65">Umuahia · Bende · Ikwano — Abia State</span>
            </div>
        </div>
    </section>

    {{-- Section 3: Open Editorial Introduction (Unboxed directly on Warm Ivory) --}}
    <section id="introduction" class="sibhn-surface-ivory sibhn-dot-surface border-b border-rule">
        <div class="editorial-container py-16 sm:py-20 lg:py-24">
            <div class="grid gap-10 lg:grid-cols-12 lg:gap-16">
                <div data-reveal="up" class="relative lg:col-span-5">
                    <span aria-hidden="true" class="font-editorial pointer-events-none block text-6xl font-bold leading-none text-forest/[0.08] sm:text-7xl">
                        2019
                    </span>
                    <p class="eyebrow mt-2 inline-flex items-center gap-2 text-gold-deep">
                        <span class="h-1.5 w-1.5 rounded-full bg-forest" aria-hidden="true"></span>
                        <span>Who We Are</span>
                    </p>
                    <h2 class="heading-section mt-3 text-forest">
                        Humanity First. Dignity for All.
                    </h2>
                    <div data-reveal="line" class="sibhn-accent-rule mt-6 h-[2px] w-20"></div>
                </div>

                <div data-reveal="up" data-reveal-delay="80" class="lg:col-span-7">
                    <p class="font-editorial text-xl font-medium leading-relaxed text-forest sm:text-2xl">
                        Social Impact for Better Humanity Network (SIBHN) is a Nigerian non-governmental organisation established in 2019 to improve the quality of life of vulnerable and underserved populations through sustainable, community-centred interventions.
                    </p>
                    <p class="mt-5 text-base leading-relaxed text-muted sm:text-lg">
                        From grassroots welfare relief and rural medical outreaches to women’s economic skills acquisition, menstrual health sensitisation, and justice-sector advocacy, our work responds to immediate human needs while building long-term local dignity.
                    </p>

                    <dl class="mt-9 grid gap-6 border-y border-forest/20 py-6 sm:grid-cols-3 sm:divide-x sm:divide-rule">
                        <div class="sm:pr-6">
                            <dd class="font-editorial text-3xl font-bold text-forest">2019</dd>
                            <dt class="mt-1 text-xs font-semibold uppercase tracking-wider text-muted">Year Established</dt>
                        </div>
                        <div class="sm:px-6">
                            <dd class="font-editorial text-3xl font-bold text-teal" data-counter="8" data-counter-start="1">8</dd>
                            <dt class="mt-1 text-xs font-semibold uppercase tracking-wider text-muted">Intervention Areas</dt>
                        </div>
                        <div class="sm:pl-6">
                            <dd class="font-editorial text-3xl font-bold text-gold-deep">2021–2026</dd>
                            <dt class="mt-1 text-xs font-semibold uppercase tracking-wider text-muted">Documented Outreaches</dt>
                        </div>
                    </dl>

                    <div class="mt-7">
                        <x-button :href="route('about')" variant="ghost">
                            <span>Read our full story &amp; governance</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 4: Areas of Intervention (Soft Sage) --}}
    <section class="sibhn-surface-sage border-b border-rule-sage">
        <div class="editorial-container py-16 sm:py-20 lg:py-24">
            <div class="flex flex-col justify-between gap-6 border-b border-forest/20 pb-8 md:flex-row md:items-end">
                <x-section-heading
                    eyebrow="Areas of Intervention"
                    title="Eight interconnected pillars of community transformation."
                    description="Our programmes address both immediate humanitarian hardship and the structural barriers that limit health, education, livelihoods, and justice."
                />
                <div data-reveal="up" data-reveal-delay="80" class="shrink-0">
                    <x-button :href="route('programmes.index')" variant="outline">
                        <span>All Programmes</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </x-button>
                </div>
            </div>

            @if (count($programmes) > 0)
                <div class="mt-12 grid gap-8 lg:grid-cols-12">
                    @php
                        $leadFirst = $programmes[0];
                        $leadSecond = $programmes[1] ?? null;
                    @endphp
                    <article data-reveal="up" @class([
                        'sibhn-card group flex flex-col justify-between overflow-hidden',
                        'lg:col-span-7' => $leadSecond !== null,
                        'lg:col-span-12' => $leadSecond === null,
                    ])>
                        <div>
                            <a href="{{ route('programmes.show', $leadFirst['slug']) }}" class="block overflow-hidden">
                                <x-media-frame :media="$leadFirst['image']" aspect="aspect-[16/9]" rounded="rounded-none" />
                            </a>
                            <div class="p-7 sm:p-8">
                                <div class="flex items-center gap-3 text-xs font-semibold uppercase tracking-wider text-forest">
                                    <span class="rounded-xs bg-forest px-2.5 py-0.5 text-gold">{{ $leadFirst['number'] }}</span>
                                    <span>Core Mandate</span>
                                </div>
                                <h3 class="heading-sub mt-3 text-forest">
                                    <a href="{{ route('programmes.show', $leadFirst['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                                        {{ $leadFirst['title'] }}
                                    </a>
                                </h3>
                                <p class="mt-3 text-base leading-relaxed text-muted">
                                    {{ $leadFirst['overview'] }}
                                </p>
                            </div>
                        </div>
                        <div class="border-t border-rule px-7 py-4 sm:px-8">
                            <a href="{{ route('programmes.show', $leadFirst['slug']) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
                                <span>Programme details</span>
                                <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                            </a>
                        </div>
                    </article>

                    @if ($leadSecond)
                        <article data-reveal="up" data-reveal-delay="100" class="sibhn-card group flex flex-col justify-between overflow-hidden lg:col-span-5">
                            <div>
                                <a href="{{ route('programmes.show', $leadSecond['slug']) }}" class="block overflow-hidden">
                                    <x-media-frame :media="$leadSecond['image']" aspect="aspect-[4/3]" rounded="rounded-none" />
                                </a>
                                <div class="p-7">
                                    <div class="flex items-center gap-3 text-xs font-semibold uppercase tracking-wider text-gold-deep">
                                        <span class="rounded-xs bg-gold px-2.5 py-0.5 text-forest-deep">{{ $leadSecond['number'] }}</span>
                                        <span>Livelihoods</span>
                                    </div>
                                    <h3 class="heading-sub mt-3 text-forest">
                                        <a href="{{ route('programmes.show', $leadSecond['slug']) }}" class="hover:text-teal hover:underline decoration-gold underline-offset-4">
                                            {{ $leadSecond['title'] }}
                                        </a>
                                    </h3>
                                    <p class="mt-3 text-base leading-relaxed text-muted">
                                        {{ $leadSecond['overview'] }}
                                    </p>
                                </div>
                            </div>
                            <div class="border-t border-rule px-7 py-4">
                                <a href="{{ route('programmes.show', $leadSecond['slug']) }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-forest transition-colors hover:text-gold-deep">
                                    <span>Programme details</span>
                                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                </a>
                            </div>
                        </article>
                    @endif
                </div>
            @endif

            @if (count($programmes) > 2)
                <div class="mt-14 grid gap-x-10 gap-y-8 md:grid-cols-2 lg:grid-cols-3">
                    @foreach (array_slice($programmes, 2) as $programme)
                        <x-programme-card
                            :programme="$programme"
                            layout="index"
                            :reveal="true"
                            :delay="($loop->index % 3) * 60"
                        />
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    {{-- Section 5: Featured Impact (Full-Bleed Edge Showcase on Desktop) --}}
    @php
        $ndoruIsIllustrative = ! empty($media['womens_empowerment']['is_placeholder'])
            || str_contains((string) ($media['womens_empowerment']['src'] ?? ''), 'images/placeholders/');
    @endphp
    <section class="sibhn-band-dark relative overflow-hidden text-white">
        <div class="relative aspect-[16/10] w-full overflow-hidden lg:absolute lg:inset-y-0 lg:right-0 lg:aspect-auto lg:w-[54%]">
            <img
                src="{{ asset($media['womens_empowerment']['src']) }}"
                alt="{{ $media['womens_empowerment']['alt'] }}"
                width="{{ $media['womens_empowerment']['width'] ?? 1200 }}"
                height="{{ $media['womens_empowerment']['height'] ?? 896 }}"
                loading="lazy"
                decoding="async"
                class="h-full w-full object-cover object-center"
            >
            <div class="hidden h-full w-full lg:block lg:absolute lg:inset-0 bg-gradient-to-r from-[#123B32] via-[#123B32]/70 to-transparent" aria-hidden="true"></div>
            <div class="absolute inset-x-0 bottom-0 h-20 bg-gradient-to-t from-[#123B32] to-transparent lg:hidden" aria-hidden="true"></div>
            @if ($ndoruIsIllustrative)
                <span class="pointer-events-none absolute bottom-3 right-3 z-10 inline-flex items-center rounded-xs border border-white/20 bg-forest-deep/85 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-gold-soft backdrop-blur-xs">
                    Illustrative Visual
                </span>
            @endif
        </div>

        <div class="editorial-container relative py-12 sm:py-16 lg:py-24">
            <div data-reveal="up" class="max-w-xl lg:max-w-[34rem]">
                <p class="eyebrow inline-flex items-center gap-2 text-gold">
                    <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                    <span>Featured Impact · 2025</span>
                </p>
                <h2 class="heading-section mt-3 text-white">
                    Women’s Empowerment and Humanitarian Outreach in Ndoru, Ikwano LGA
                </h2>
                <p class="mt-4 text-base leading-relaxed text-white/90 sm:text-lg">
                    In 2025, SIBHN convened women across Ndoru in Ikwano Local Government Area, Abia State for a flagship empowerment and humanitarian outreach designed around lasting household self-reliance.
                </p>
                <p class="mt-4 text-base leading-relaxed text-white/75">
                    The intervention delivered practical skills acquisition training in liquid soap production and custard production alongside community welfare support, reaching over 100 women with transferable livelihood skills.
                </p>

                <dl class="mt-8 grid grid-cols-2 gap-6 border-y border-white/20 py-5">
                    <div>
                        <dt class="text-xs uppercase tracking-wider text-white/70">Documented Reach</dt>
                        <dd
                            class="font-editorial mt-1 text-2xl font-bold text-gold sm:text-3xl"
                            data-counter="100"
                            data-counter-start="20"
                            data-counter-suffix="+ Women"
                        >100+ Women</dd>
                    </div>
                    <div class="border-l border-white/20 pl-6">
                        <dt class="text-xs uppercase tracking-wider text-white/70">Location</dt>
                        <dd class="font-editorial mt-1 text-xl font-bold text-white sm:text-2xl">Ndoru, Abia State</dd>
                    </div>
                </dl>

                <div class="mt-8 flex flex-wrap gap-4">
                    @if (! empty($ndoruStorySlug))
                        <x-button :href="route('stories.show', $ndoruStorySlug)" variant="gold">
                            <span>Read the Ndoru Story</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    @endif
                    <x-button :href="route('impact')" variant="outline-light">
                        Explore Full Impact
                    </x-button>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 6: Our Track Record (Unboxed Architectural Ledger on Warm Sand + Deep Teal Justice Panel) --}}
    <section class="sibhn-surface-sand sibhn-geo-grid border-y border-rule">
        <div class="editorial-container py-16 sm:py-20 lg:py-24">
            <div class="flex flex-col justify-between gap-6 md:flex-row md:items-end">
                <x-section-heading
                    eyebrow="Our Track Record"
                    title="Consistent community presence from 2021 to 2026."
                    description="Every outreach is rooted in direct local engagement across Umuahia, Bende, and Ikwano Local Government Areas of Abia State."
                />
                <div data-reveal="up" data-reveal-delay="80" class="shrink-0">
                    <x-button :href="route('impact')" variant="ghost">
                        <span>View detailed timeline</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </x-button>
                </div>
            </div>

            <div class="relative mt-12">
                {{-- Restrained vertical timeline progress rail on desktop/tablet --}}
                <div aria-hidden="true" class="pointer-events-none absolute bottom-6 left-4 top-6 hidden w-[2px] bg-forest/15 sm:block">
                    <div class="timeline-track-fill sibhn-accent-rule h-full w-full"></div>
                </div>

                <ol class="divide-y divide-forest/15 border-y border-forest/20 sm:pl-10">
                    @foreach ($timeline as $entry)
                        <li
                            data-reveal="up"
                            data-reveal-delay="{{ min($loop->index * 55, 220) }}"
                            class="group relative grid gap-4 px-2 py-6 transition-colors hover:bg-ivory/50 sm:grid-cols-12 sm:items-center sm:gap-8 sm:px-4"
                        >
                            <span
                                aria-hidden="true"
                                class="timeline-marker absolute -left-[2.25rem] top-8 hidden h-3.5 w-3.5 rounded-full border-2 border-forest/40 bg-ivory sm:block"
                            ></span>
                            <div class="sm:col-span-2">
                                <span class="inline-block rounded-xs border border-forest/25 bg-ivory px-3 py-1 text-sm font-bold tracking-wide text-forest transition-colors group-hover:border-gold group-hover:bg-gold group-hover:text-forest-deep">
                                    {{ $entry['year'] }}
                                </span>
                            </div>
                            <div class="sm:col-span-6">
                                <h3 class="font-editorial text-lg font-semibold text-forest">
                                    {{ $entry['title'] }}
                                </h3>
                                <p class="mt-1.5 text-sm leading-relaxed text-muted">
                                    {{ $entry['summary'] }}
                                </p>
                            </div>
                            <div class="sm:col-span-4 sm:text-right">
                                <p class="text-sm font-medium text-ink">{{ $entry['location'] }}</p>
                                @if (! empty($entry['beneficiaries']))
                                    <p class="mt-1.5 inline-block text-xs font-semibold uppercase tracking-wider text-gold-deep">
                                        {{ $entry['beneficiaries'] }}
                                    </p>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>

            {{-- Featured Justice-Sector Intervention (Deep Teal Complementary Panel) --}}
            @if ($justiceIntervention)
                <div data-reveal="up" class="sibhn-band-teal relative mt-14 grid items-center gap-8 overflow-hidden rounded-sm border border-gold/25 p-8 text-white shadow-lg sm:p-10 lg:grid-cols-12">
                    <div class="relative lg:col-span-7">
                        <p class="eyebrow inline-flex items-center gap-2 text-gold">
                            <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                            <span>{{ $justiceIntervention['eyebrow'] }}</span>
                        </p>
                        <h3 class="heading-sub mt-3 text-white">
                            {{ $justiceIntervention['title'] }}
                        </h3>
                        <p class="mt-3 text-base leading-relaxed text-white/85">
                            {{ $justiceIntervention['summary'] }}
                        </p>
                        <div class="mt-6 flex flex-wrap gap-4">
                            @if (! empty($justiceIntervention['story_slug']))
                                <x-button :href="route('stories.show', $justiceIntervention['story_slug'])" variant="gold" size="sm">
                                    <span>Read Justice Brief</span>
                                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                                </x-button>
                            @endif
                            @if (! empty($justiceIntervention['programme_slug']))
                                <x-button :href="route('programmes.show', $justiceIntervention['programme_slug'])" variant="outline-light" size="sm">
                                    Social Justice Programme
                                </x-button>
                            @endif
                        </div>
                    </div>
                    <div class="relative lg:col-span-5">
                        <x-media-frame :media="$justiceIntervention['image']" aspect="aspect-[4/3]" rounded="rounded-sm" class="border border-white/20 shadow-md" />
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- Featured Field Videos (Soft Sage) --}}
    @if (! empty($homeVideos))
        <section class="sibhn-surface-sage border-b border-rule-sage">
            <div class="editorial-container py-16 sm:py-20 lg:py-24">
                <div class="flex flex-col justify-between gap-6 border-b border-rule-sage pb-8 md:flex-row md:items-end">
                    <x-section-heading
                        eyebrow="Field Documentation"
                        title="See Our Community Work in Motion."
                        description="Watch recorded outreach highlights and community engagements directly from the field."
                    />
                    <div data-reveal="up" data-reveal-delay="80" class="flex shrink-0 flex-wrap gap-3">
                        <x-button :href="route('gallery')" variant="forest">
                            <span>Explore Full Gallery</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                        <x-button :href="route('impact').'#impact-gallery'" variant="outline">
                            <span>View Impact Gallery</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    </div>
                </div>

                @if (count($homeVideos) === 1)
                    <div data-reveal="up" class="mt-10">
                        <x-video-player :video="$homeVideos[0]" layout="spotlight" />
                    </div>
                @else
                    <div data-reveal="up" class="mt-10">
                        <x-video-player :video="$homeVideos[0]" layout="spotlight" />
                    </div>
                    <div class="mt-10 border-t border-rule-sage pt-10">
                        <p class="mb-6 text-xs font-semibold uppercase tracking-wider text-gold-deep">More From the Field</p>
                        <x-video-gallery :videos="array_slice($homeVideos, 1)" columns="md:grid-cols-2 lg:grid-cols-3" />
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- Section 7: Sustainable Development Goals (Unboxed Editorial Index with Official Markers on Warm Ivory) --}}
    <section class="sibhn-surface-ivory border-b border-rule">
        <div class="editorial-container py-16 sm:py-20 lg:py-24">
            <x-sdg-index :sdgs="$sdgs" />
        </div>
    </section>

    {{-- Section 8: Partnerships (Unboxed Architectural Collaboration Matrix on Warm Sand) --}}
    <section class="sibhn-surface-sand sibhn-dot-surface">
        <div class="editorial-container py-16 sm:py-20 lg:py-24">
            <div class="grid items-start gap-12 lg:grid-cols-12">
                <div data-reveal="up" class="lg:col-span-6">
                    <p class="eyebrow inline-flex items-center gap-2 text-gold-deep">
                        <span class="h-1.5 w-1.5 rounded-full bg-forest" aria-hidden="true"></span>
                        <span>Collaboration</span>
                    </p>
                    <h2 class="heading-section mt-3 text-forest">
                        Impact is Stronger Together.
                    </h2>
                    <p class="mt-4 text-base leading-relaxed text-ink sm:text-lg">
                        SIBHN welcomes structured collaboration with government institutions, development agencies, civil society organisations, educational institutions, healthcare professionals, businesses, and committed individuals.
                    </p>
                    <p class="mt-4 text-base leading-relaxed text-muted">
                        Whether co-hosting a rural medical outreach, sponsoring vocational materials for women’s groups, or supporting school-based menstrual hygiene sensitisation, your partnership reaches communities directly.
                    </p>
                    <div class="mt-8 flex flex-wrap gap-4">
                        <x-button :href="route('get-involved')" variant="forest">
                            <span>Explore Partnership Ways</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                        <x-button :href="route('contact', ['subject' => 'Partnership & Institutional Collaboration'])" variant="outline">
                            Initiate a Conversation
                        </x-button>
                    </div>
                </div>
                <div data-reveal="up" data-reveal-delay="80" class="lg:col-span-6">
                    <div class="sibhn-accent-rule mb-5 h-[2px] w-16" aria-hidden="true"></div>
                    <h3 class="font-editorial text-xl font-semibold text-forest">Who We Collaborate With</h3>
                    <ul class="mt-5 grid divide-y divide-forest/15 border-y border-forest/20 text-sm text-ink sm:grid-cols-2 sm:gap-x-8 sm:divide-y-0">
                        @foreach ([
                            'Government institutions & agencies',
                            'Development & donor agencies',
                            'Civil society organisations',
                            'Schools & educational bodies',
                            'Healthcare professionals',
                            'Private businesses & philanthropists',
                        ] as $partnerType)
                            <li class="flex items-center gap-3 border-b border-forest/15 py-4 font-medium text-ink last:border-b-0 sm:[&:nth-last-child(-n+2)]:border-b-0">
                                <span class="h-2 w-2 shrink-0 bg-gold" aria-hidden="true"></span>
                                <span>{{ $partnerType }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <p class="mt-5 text-xs leading-relaxed text-muted">
                        SIBHN publishes only verified institutional partnerships and documented field outcomes. Reach our offices in Umuahia to discuss formal collaboration.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Section 9: Final Call to Action --}}
    <x-cta-band
        eyebrow="Take Action"
        title="Be Part of Something That Matters."
        description="Support our ongoing community programmes, volunteer your professional skills, or partner with SIBHN to build lasting humanitarian impact."
        primary-label="Get Involved"
        :primary-href="route('get-involved')"
        secondary-label="Contact Us"
        :secondary-href="route('contact')"
    />
@endsection
