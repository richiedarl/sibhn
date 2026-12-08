@extends('layouts.app')

@section('title', 'About Us | Social Impact for Better Humanity Network (SIBHN)')
@section('meta_description', 'Learn about Social Impact for Better Humanity Network (SIBHN), established in 2019 (Reg. No. 8543930), our vision, mission, philosophy, core values, and community development approach.')

@section('content')
    {{-- Split Editorial Hero with Organisational Photography --}}
    <section class="sibhn-hero-backdrop relative overflow-hidden border-b-4 border-gold text-white">
        <div class="editorial-container relative pb-12 pt-10 sm:pb-16 sm:pt-14">
            <x-breadcrumbs
                tone="light"
                :items="[
                    ['label' => 'Home', 'url' => route('home')],
                    ['label' => 'About Us'],
                ]"
            />
            <div class="mt-6 grid items-center gap-10 lg:grid-cols-12 lg:gap-14">
                <div class="lg:col-span-6">
                    <p class="hero-enter eyebrow text-gold" style="--hero-delay: 0ms;">About SIBHN</p>
                    <h1 class="hero-enter heading-display mt-3 text-white" style="--hero-delay: 60ms;">
                        Leaving a Lasting Legacy Through Service to Humanity.
                    </h1>
                    <p class="hero-enter mt-5 max-w-xl text-base leading-relaxed text-white/85 sm:text-lg" style="--hero-delay: 110ms;">
                        A registered Nigerian non-governmental organisation grounded in Umuahia, Abia State—uniting immediate humanitarian relief with lasting community capacity.
                    </p>
                    <dl class="hero-enter mt-8 grid grid-cols-2 gap-6 border-t border-white/20 pt-5" style="--hero-delay: 160ms;">
                        <div>
                            <dt class="text-xs uppercase tracking-wider text-white/65">Established</dt>
                            <dd class="font-editorial mt-1 text-2xl font-bold text-gold">{{ $organisation['established'] }}</dd>
                        </div>
                        <div class="border-l border-white/20 pl-6">
                            <dt class="text-xs uppercase tracking-wider text-white/65">Registration No.</dt>
                            <dd class="font-editorial mt-1 text-2xl font-bold text-white">{{ $organisation['registration_number'] }}</dd>
                        </div>
                    </dl>
                </div>

                <div class="lg:col-span-6">
                    <x-media-frame
                        :media="$media['community_development']"
                        aspect="aspect-[4/3]"
                        :priority="true"
                        rounded="rounded-sm"
                        class="border border-white/20 shadow-2xl"
                    />
                </div>
            </div>
        </div>
    </section>

    {{-- Organisation Overview & History (Unboxed Editorial Prose on Warm Ivory) --}}
    <section class="sibhn-surface-ivory sibhn-dot-surface border-b border-rule">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid items-start gap-12 lg:grid-cols-12">
                <div class="lg:col-span-5">
                    <x-section-heading
                        eyebrow="Organisation Overview"
                        title="Grounded in Nigeria, dedicated to human dignity."
                    />
                    <dl data-reveal="up" data-reveal-delay="80" class="mt-8 grid grid-cols-3 gap-4 border-y border-forest/20 py-5">
                        <div>
                            <dt class="text-[11px] uppercase tracking-wider text-muted">Founded</dt>
                            <dd class="font-editorial mt-1 text-xl font-bold text-forest">{{ $organisation['established'] }}</dd>
                        </div>
                        <div class="border-l border-rule pl-4">
                            <dt class="text-[11px] uppercase tracking-wider text-muted">CAC Reg.</dt>
                            <dd class="font-editorial mt-1 text-xl font-bold text-teal">{{ $organisation['registration_number'] }}</dd>
                        </div>
                        <div class="border-l border-rule pl-4">
                            <dt class="text-[11px] uppercase tracking-wider text-muted">Pillars</dt>
                            <dd class="font-editorial mt-1 text-xl font-bold text-gold-deep" data-counter="{{ $programmesCount }}" data-counter-start="1" data-counter-suffix=" Areas">{{ $programmesCount }} Areas</dd>
                        </div>
                    </dl>
                </div>

                <div data-reveal="up" data-reveal-delay="80" class="prose-editorial space-y-5 text-base leading-relaxed text-ink sm:text-lg lg:col-span-7">
                    <p class="font-editorial text-xl font-medium leading-relaxed text-forest sm:text-2xl">
                        <strong>Social Impact for Better Humanity Network (SIBHN)</strong> is a Nigerian non-governmental organisation established in <strong>{{ $organisation['established'] }}</strong> and duly registered with Registration Number <strong>{{ $organisation['registration_number'] }}</strong>.
                    </p>
                    <p class="text-muted">
                        We work to uplift vulnerable and underserved individuals and communities through practical humanitarian assistance, social development, social justice advocacy, education, community healthcare, menstrual health awareness, and women’s economic empowerment.
                    </p>
                    <p class="text-muted">
                        Operating from our offices in Umuahia, Abia State, SIBHN bridges immediate grassroots relief with long-term community capacity building, civic literacy, and institutional engagement.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Vision, Mission & Philosophy (Unboxed 3-Column Editorial Strip on Soft Sage) --}}
    <section class="sibhn-surface-sage border-b border-rule-sage">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-10 lg:grid-cols-3 lg:gap-12">
                <div data-reveal="up" data-reveal-delay="0" class="border-t-2 border-t-forest pt-6">
                    <p class="eyebrow text-forest">Our Vision</p>
                    <h2 class="heading-sub mt-3 text-forest">A Just, Compassionate Society</h2>
                    <p class="mt-4 text-sm leading-relaxed text-muted sm:text-base">
                        A society in which vulnerable and underserved people live in dignity, enjoy equal access to justice, education, and healthcare, and possess the economic and civic capacity to thrive.
                    </p>
                </div>
                <div data-reveal="up" data-reveal-delay="75" class="border-t-2 border-t-gold pt-6">
                    <p class="eyebrow text-gold-deep">Our Mission</p>
                    <h2 class="heading-sub mt-3 text-forest">Service That Empowers</h2>
                    <p class="mt-4 text-sm leading-relaxed text-muted sm:text-base">
                        To improve the quality of life of vulnerable populations through responsive humanitarian relief, women’s skills acquisition, girl-child and menstrual health education, community healthcare, and rights-based advocacy.
                    </p>
                </div>
                <div data-reveal="up" data-reveal-delay="150" class="border-t-2 border-t-teal pt-6">
                    <p class="eyebrow text-teal">Our Philosophy</p>
                    <h2 class="heading-sub mt-3 text-forest">Humanity First</h2>
                    <p class="mt-4 text-sm leading-relaxed text-muted sm:text-base">
                        Guided by our motto, <em>"{{ $organisation['motto'] }}"</em>, we believe charitable outreach must respect human dignity, pair immediate care with capability, and remain accountable to the communities we serve.
                    </p>
                </div>
            </div>
        </div>
    </section>

    {{-- Core Values & Core Objectives (Unboxed Divided Ledger on Warm Sand) --}}
    <section class="sibhn-surface-sand border-b border-rule">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-12 lg:grid-cols-12 lg:gap-14">
                <div data-reveal="up" class="lg:col-span-5">
                    <x-section-heading
                        eyebrow="Core Values"
                        title="Principles guiding every intervention."
                        :reveal="false"
                    />
                    <ul class="mt-8 divide-y divide-forest/15 border-y border-forest/20">
                        <li class="py-4">
                            <h3 class="text-base font-semibold text-forest">Compassion &amp; Service</h3>
                            <p class="mt-1 text-sm text-muted">Responding to human hardship with empathy, presence, and respect.</p>
                        </li>
                        <li class="py-4">
                            <h3 class="text-base font-semibold text-forest">Dignity &amp; Inclusion</h3>
                            <p class="mt-1 text-sm text-muted">Treating every beneficiary as an active partner rather than a passive recipient.</p>
                        </li>
                        <li class="py-4">
                            <h3 class="text-base font-semibold text-forest">Justice &amp; Equity</h3>
                            <p class="mt-1 text-sm text-muted">Defending human rights, gender equality, and fair access to legal protection.</p>
                        </li>
                        <li class="py-4">
                            <h3 class="text-base font-semibold text-forest">Accountability &amp; Stewardship</h3>
                            <p class="mt-1 text-sm text-muted">Honouring community trust through transparent, documented fieldwork.</p>
                        </li>
                        <li class="py-4">
                            <h3 class="text-base font-semibold text-forest">Partnership</h3>
                            <p class="mt-1 text-sm text-muted">Working alongside communities, schools, professionals, and public institutions.</p>
                        </li>
                    </ul>
                </div>

                <div data-reveal="up" data-reveal-delay="80" class="lg:col-span-7">
                    <x-section-heading
                        eyebrow="Core Objectives"
                        title="What SIBHN exists to achieve."
                        :reveal="false"
                    />
                    <ol class="mt-8 divide-y divide-forest/15 border-y border-forest/20">
                        @foreach ([
                            'Provide timely humanitarian relief and social welfare support to vulnerable households and communities.',
                            'Equip women with practical vocational and enterprise skills that foster economic independence.',
                            'Promote girl-child education and dignified menstrual health and hygiene awareness in schools.',
                            'Expand community access to free primary medical outreaches and preventive healthcare guidance.',
                            'Champion social justice, human rights, gender equality, prison decongestion, and civic participation.',
                            'Advance grassroots sustainable development aligned with the United Nations Sustainable Development Goals.',
                        ] as $idx => $objectiveText)
                            <li class="flex items-start gap-5 py-5 text-sm leading-relaxed text-ink sm:text-base">
                                <span class="font-editorial mt-0.5 text-lg font-bold text-gold-deep">
                                    {{ str_pad($idx + 1, 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <span>{{ $objectiveText }}</span>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    {{-- Our Approach, Beneficiaries & Commitment to the Future (Warm Ivory) --}}
    <section class="sibhn-surface-ivory sibhn-dot-surface">
        <div class="editorial-container py-16 sm:py-20">
            <div class="grid gap-10 lg:grid-cols-3">
                <div data-reveal="up" data-reveal-delay="0" class="border-l-2 border-gold pl-5">
                    <p class="eyebrow text-gold-deep">How We Work</p>
                    <h2 class="heading-sub mt-2 text-forest">Our Approach to Development</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">
                        SIBHN combines direct community outreach with capability building and institutional advocacy. Rather than treating humanitarian relief and long-term empowerment as separate efforts, we integrate immediate welfare support with practical skills training, health education, and rights awareness.
                    </p>
                </div>
                <div data-reveal="up" data-reveal-delay="80" class="border-l-2 border-forest pl-5">
                    <p class="eyebrow text-forest">Who We Serve</p>
                    <h2 class="heading-sub mt-2 text-forest">Our Beneficiaries</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">
                        Our programmes serve vulnerable rural and urban families, women seeking livelihood skills, adolescent schoolgirls, older residents with limited medical access, indigent persons in the justice system, and local communities working toward resilient development.
                    </p>
                </div>
                <div data-reveal="up" data-reveal-delay="160" class="border-l-2 border-teal pl-5">
                    <p class="eyebrow text-teal">Looking Ahead</p>
                    <h2 class="heading-sub mt-2 text-forest">Commitment to the Future</h2>
                    <p class="mt-3 text-sm leading-relaxed text-muted sm:text-base">
                        Building on our documented outreach trajectory from 2021 through 2026, SIBHN remains committed to deepening community partnerships across Abia State and Nigeria, expanding school health and women’s empowerment programmes, and upholding transparent impact reporting.
                    </p>
                </div>
            </div>

            {{-- Offices & Contact Strip (Soft Sage Directory) --}}
            <div data-reveal="up" class="mt-16 border-y border-rule-sage border-t-4 border-t-forest bg-sage px-6 py-8 sm:px-10 sm:py-10">
                <div class="grid gap-8 md:grid-cols-3">
                    @foreach ($organisation['offices'] as $office)
                        <div>
                            <p class="eyebrow text-forest">{{ $office['label'] }}</p>
                            <p class="mt-2 text-sm leading-relaxed text-ink">{{ $office['address'] }}</p>
                        </div>
                    @endforeach
                    <div>
                        <p class="eyebrow text-gold-deep">Direct Telephone</p>
                        <ul class="mt-2 space-y-1 text-sm font-semibold text-forest">
                            @foreach ($organisation['phones'] as $phone)
                                <li><a href="{{ $phone['href'] }}" class="underline decoration-gold underline-offset-4 hover:text-gold-deep">{{ $phone['display'] }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <x-cta-band
        primary-label="Explore Our Programmes"
        :primary-href="route('programmes.index')"
        secondary-label="Partner With Us"
        :secondary-href="route('get-involved')"
    />
@endsection
