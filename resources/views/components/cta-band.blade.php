@props([
    'eyebrow' => 'Get Involved',
    'title' => 'Be Part of Something That Matters.',
    'description' => 'Support community-led programmes, volunteer your skills, or partner with SIBHN to expand humanitarian relief, education, healthcare, and social justice across communities.',
    'primaryLabel' => 'Partner With Us',
    'primaryHref' => null,
    'secondaryLabel' => 'Contact SIBHN',
    'secondaryHref' => null,
])

@php
    $primaryHref = $primaryHref ?? route('get-involved');
    $secondaryHref = $secondaryHref ?? route('contact');
@endphp

<section class="sibhn-band-dark relative overflow-hidden text-white">
    <div aria-hidden="true" class="sibhn-dot-surface-dark pointer-events-none absolute inset-0 opacity-35"></div>

    <div class="editorial-container relative py-16 sm:py-20 lg:py-24">
        <div data-reveal="line" class="sibhn-accent-rule h-[2px] w-full opacity-90"></div>

        <div class="grid items-center gap-10 pt-10 lg:grid-cols-12">
            <div data-reveal="up" class="lg:col-span-7">
                <p class="eyebrow inline-flex items-center gap-2 text-gold">
                    <span class="h-1.5 w-1.5 rounded-full bg-gold" aria-hidden="true"></span>
                    <span>{{ $eyebrow }}</span>
                </p>
                <h2 class="heading-section mt-3 text-white">{{ $title }}</h2>
                <p class="mt-4 max-w-2xl text-base leading-relaxed text-white/85 sm:text-lg">
                    {{ $description }}
                </p>
            </div>
            <div data-reveal="up" data-reveal-delay="100" class="flex flex-wrap items-center gap-4 lg:col-span-5 lg:justify-end">
                <x-button :href="$primaryHref" variant="gold" size="lg">
                    <span>{{ $primaryLabel }}</span>
                    <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                </x-button>
                <x-button :href="$secondaryHref" variant="outline-light" size="lg">
                    {{ $secondaryLabel }}
                </x-button>
            </div>
        </div>
    </div>
</section>
