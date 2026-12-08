@extends('layouts.app')

@section('title', 'Get Involved | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Partner with SIBHN, volunteer your professional skills, support humanitarian programmes, or collaborate on community initiatives in Nigeria.')

@section('content')
    @php
        $heroPhoto = \App\Services\PublicContentService::mediaDefaults()['girl_child_education'];
    @endphp
    {{-- Human-Centred Photographic Split Hero --}}
    <section class="sibhn-hero-backdrop relative overflow-hidden border-b-4 border-gold text-white">
        <div class="editorial-container relative pb-12 pt-10 sm:pb-16 sm:pt-14">
            <x-breadcrumbs
                tone="light"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'Get Involved'],
                ]"
            />
            <div class="mt-6 grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                <div class="lg:col-span-6">
                    <p class="hero-enter eyebrow text-gold" style="--hero-delay: 0ms;">Get Involved</p>
                    <h1 class="hero-enter heading-display mt-3 text-white" style="--hero-delay: 60ms;">
                        Impact Is Stronger When Communities and Partners Stand Together.
                    </h1>
                    <p class="hero-enter mt-5 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 120ms;">
                        Whether you represent an institution, healthcare practice, civil society group, or wish to contribute personally, there are clear pathways to collaborate with SIBHN.
                    </p>
                    <div class="hero-enter mt-7 flex flex-wrap gap-x-6 gap-y-2.5 text-xs font-semibold uppercase tracking-wider text-gold-soft" style="--hero-delay: 160ms;">
                        <a href="#pathways" class="border-b border-gold pb-1 transition-colors hover:text-white">01 Partnerships</a>
                        <a href="#pathways" class="border-b border-gold/50 pb-1 transition-colors hover:border-gold hover:text-white">02 Volunteering</a>
                        <a href="#community-support" class="border-b border-gold/50 pb-1 transition-colors hover:border-gold hover:text-white">03 Programme Support</a>
                    </div>
                </div>
                <div class="lg:col-span-6">
                    <x-media-frame
                        :media="$heroPhoto"
                        aspect="aspect-[4/3]"
                        :priority="true"
                        rounded="rounded-sm"
                        class="border border-white/20 shadow-2xl"
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- Primary Participation Pathways (Warm Ivory) --}}
    <section id="pathways" class="sibhn-surface-ivory sibhn-dot-surface border-b border-rule">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-10 lg:grid-cols-2 lg:gap-12">
                {{-- Become a Partner --}}
                <article data-reveal="up" data-reveal-delay="0" class="sibhn-card flex flex-col justify-between border-t-4 border-t-forest p-8 motion-safe:hover:-translate-y-0.5 sm:p-10">
                    <div>
                        <p class="eyebrow text-forest">01 · Institutional &amp; Corporate</p>
                        <h2 class="heading-sub mt-3 text-forest">Become a Partner</h2>
                        <p class="mt-3 text-base leading-relaxed text-muted">
                            SIBHN collaborates with government agencies, development organisations, civil society peers, educational institutions, and private businesses to co-design and deliver high-trust community interventions.
                        </p>
                        <ul class="mt-5 space-y-2 text-sm text-ink">
                            <li class="border-l-2 border-forest pl-3">Co-host rural medical or skills acquisition outreaches</li>
                            <li class="border-l-2 border-forest pl-3">Support justice-sector and civic education dialogues</li>
                            <li class="border-l-2 border-forest pl-3">Sponsor school-based menstrual hygiene sensitisation</li>
                        </ul>
                    </div>
                    <div class="mt-8">
                        <x-button :href="route('contact', ['subject' => 'Partnership & Institutional Collaboration'])" variant="forest">
                            <span>Discuss a Partnership</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    </div>
                </article>

                {{-- Volunteer --}}
                <article data-reveal="up" data-reveal-delay="75" class="sibhn-card flex flex-col justify-between border-t-4 border-t-gold p-8 motion-safe:hover:-translate-y-0.5 sm:p-10">
                    <div>
                        <p class="eyebrow text-gold-deep">02 · Skills &amp; Field Service</p>
                        <h2 class="heading-sub mt-3 text-forest">Volunteer With SIBHN</h2>
                        <p class="mt-3 text-base leading-relaxed text-muted">
                            Dedicated volunteers make our field outreaches possible. We welcome medical personnel, educators, legal practitioners, vocational trainers, and community organisers.
                        </p>
                        <ul class="mt-5 space-y-2 text-sm text-ink">
                            <li class="border-l-2 border-gold pl-3">Healthcare practitioners for free community medical outreaches</li>
                            <li class="border-l-2 border-gold pl-3">Facilitators for vocational skills and youth sensitisation</li>
                            <li class="border-l-2 border-gold pl-3">Legal and civic advocates supporting rights education</li>
                        </ul>
                    </div>
                    <div class="mt-8">
                        <x-button :href="route('contact', ['subject' => 'Volunteering'])" variant="outline">
                            <span>Express Interest to Volunteer</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- Supporting Pathways (Unboxed Editorial 2-Column Band on Soft Sage) --}}
    <section id="community-support" class="sibhn-surface-sage border-b border-rule-sage">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-12 border-t border-forest/20 pt-10 md:grid-cols-2 md:gap-16">
                <article data-reveal="up" data-reveal-delay="0" class="flex flex-col justify-between">
                    <div>
                        <p class="eyebrow text-teal">03 · Programme Support</p>
                        <h2 class="heading-sub mt-3 text-forest">Support Humanitarian Programmes</h2>
                        <p class="mt-3 text-base leading-relaxed text-ink/85">
                            Philanthropists, diaspora networks, and community supporters can strengthen direct relief supplies, training starter materials, and school health kits through verified direct coordination with our office.
                        </p>
                        <p class="mt-4 text-sm leading-relaxed text-muted">
                            All programme support enquiries are handled directly through our Umuahia offices and verified telephone lines for accountability.
                        </p>
                    </div>
                    <div class="mt-7">
                        <x-button :href="route('contact', ['subject' => 'Programme Support'])" variant="teal">
                            <span>Contact Office About Support</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    </div>
                </article>

                <article data-reveal="up" data-reveal-delay="75" class="flex flex-col justify-between border-t border-rule-sage pt-8 md:border-l md:border-t-0 md:pl-12 md:pt-0">
                    <div>
                        <p class="eyebrow text-gold-deep">04 · Grassroots Coordination</p>
                        <h2 class="heading-sub mt-3 text-forest">Collaborate on Community Initiatives</h2>
                        <p class="mt-3 text-base leading-relaxed text-ink/85">
                            Community associations, traditional councils, and school administrators can invite SIBHN to co-ordinate needs assessments, health outreaches, or women’s empowerment workshops in their locality.
                        </p>
                        <p class="mt-4 text-sm leading-relaxed text-muted">
                            Share your community context and proposed dates with our coordination team.
                        </p>
                    </div>
                    <div class="mt-7">
                        <x-button :href="route('contact', ['subject' => 'Community Intervention Enquiry'])" variant="outline-teal">
                            <span>Propose a Community Initiative</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </x-button>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- Direct Coordination Band on Warm Sand --}}
    <section class="sibhn-surface-sand">
        <div class="editorial-container py-14 sm:py-16">
            <div data-reveal="up" class="border-y border-forest/20 py-8">
                <div class="grid gap-8 lg:grid-cols-12 lg:items-center">
                    <div class="lg:col-span-7">
                        <p class="eyebrow text-gold-deep">Direct Coordination</p>
                        <h2 class="heading-sub mt-2 text-forest">Speak Directly With Our Team</h2>
                        <p class="mt-3 text-sm leading-relaxed text-ink/80 sm:text-base">
                            For partnership letters, programme collaboration, or community outreach requests, you may visit either of our Umuahia offices or telephone us directly.
                        </p>
                    </div>
                    <div class="space-y-3 border-l-2 border-gold pl-5 text-sm lg:col-span-5">
                        <p class="font-semibold text-forest">
                            Telephone:
                            @foreach ($organisation['phones'] as $phone)
                                <a href="{{ $phone['href'] }}" class="text-forest underline decoration-gold underline-offset-4 hover:text-gold-deep">{{ $phone['display'] }}</a>@if (! $loop->last), @endif
                            @endforeach
                        </p>
                        @foreach ($organisation['offices'] as $office)
                            <p class="text-ink/80">{{ $office['address'] }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
