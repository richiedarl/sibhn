@php
    $organisation = \App\Services\PublicContentService::organisation();
    $programmes = array_slice(\App\Services\PublicContentService::programmes(), 0, 6);
    $logoSrc = ! empty($organisation['logo']) ? asset($organisation['logo']['src']) : asset('images/logo.png');
    $logoAlt = ! empty($organisation['logo']['alt']) ? $organisation['logo']['alt'] : $organisation['name'].' Logo';
@endphp

<footer class="sibhn-band-dark relative overflow-hidden text-white">
    <div class="sibhn-accent-rule h-1 w-full" aria-hidden="true"></div>
    <div aria-hidden="true" class="sibhn-dot-surface-dark pointer-events-none absolute inset-0 opacity-35"></div>
    <div aria-hidden="true" class="pointer-events-none absolute -bottom-32 -right-32 h-96 w-96 rounded-full border border-gold/20"></div>

    <div class="editorial-container relative py-16 lg:py-20">
        <div class="grid gap-12 lg:grid-cols-12">
            {{-- Identity --}}
            <div class="lg:col-span-4">
                <div class="inline-flex items-center gap-3.5">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-white p-1 ring-2 ring-gold/50 shadow-sm">
                        <img
                            src="{{ $logoSrc }}"
                            alt="{{ $logoAlt }}"
                            width="500"
                            height="500"
                            loading="lazy"
                            class="h-full w-full object-contain"
                        >
                    </span>
                    <div>
                        <p class="text-lg font-bold tracking-tight text-white">{{ $organisation['acronym'] }}</p>
                        <p class="text-xs text-white/75">Est. {{ $organisation['established'] }} · Reg. No. {{ $organisation['registration_number'] }}</p>
                    </div>
                </div>
                <h2 class="font-editorial mt-5 text-lg font-semibold text-white">
                    {{ $organisation['name'] }}
                </h2>
                <p class="mt-3 rounded-r-md border-l-2 border-gold bg-white/[0.06] px-3.5 py-2.5 text-sm italic text-gold-soft">
                    "{{ $organisation['motto'] }}"
                </p>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/80">
                    {{ $organisation['footer_description'] ?? 'A Nigerian non-governmental organisation advancing humanitarian service, social justice, education, healthcare, women’s empowerment, and sustainable community development.' }}
                </p>

                @if (! empty($organisation['social_links']))
                    <ul class="mt-5 flex flex-wrap gap-3 text-xs font-medium text-gold-soft">
                        @foreach ($organisation['social_links'] as $network => $url)
                            <li>
                                <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="rounded-sm border border-gold/35 px-2.5 py-1 transition-colors hover:border-gold hover:text-gold">
                                    {{ $network }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Quick Navigation --}}
            <div class="sm:col-span-1 lg:col-span-2">
                <h3 class="eyebrow text-gold">Navigation</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    <li><a href="{{ route('home') }}" class="transition-colors hover:text-gold">Home</a></li>
                    <li><a href="{{ route('about') }}" class="transition-colors hover:text-gold">About Us</a></li>
                    <li><a href="{{ route('programmes.index') }}" class="transition-colors hover:text-gold">Programmes</a></li>
                    <li><a href="{{ route('impact') }}" class="transition-colors hover:text-gold">Our Impact</a></li>
                    <li><a href="{{ route('gallery') }}" class="transition-colors hover:text-gold">Field Gallery</a></li>
                    <li><a href="{{ route('stories.index') }}" class="transition-colors hover:text-gold">Stories &amp; Updates</a></li>
                    <li><a href="{{ route('blog.index') }}" class="transition-colors hover:text-gold">Blog &amp; Articles</a></li>
                    <li><a href="{{ route('get-involved') }}" class="transition-colors hover:text-gold">Get Involved</a></li>
                    <li><a href="{{ route('contact') }}" class="transition-colors hover:text-gold">Contact Us</a></li>
                </ul>
            </div>

            {{-- Programme Links --}}
            <div class="sm:col-span-1 lg:col-span-3">
                <h3 class="eyebrow text-gold">Focus Programmes</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-white/80">
                    @foreach ($programmes as $programme)
                        <li>
                            <a href="{{ route('programmes.show', $programme['slug']) }}" class="transition-colors hover:text-gold">
                                {{ $programme['short_title'] }}
                            </a>
                        </li>
                    @endforeach
                    <li class="pt-1">
                        <a href="{{ route('programmes.index') }}" class="inline-flex items-center gap-1.5 font-semibold text-gold hover:underline underline-offset-4">
                            <span>View all programmes</span>
                            <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                        </a>
                    </li>
                </ul>
            </div>

            {{-- Contact Details --}}
            <div class="lg:col-span-3">
                <h3 class="eyebrow text-gold">Contact &amp; Offices</h3>
                <div class="mt-4 space-y-4 text-sm text-white/80">
                    <div class="rounded-sm border border-gold/30 bg-white/[0.06] p-4">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-gold">Telephone</p>
                        <ul class="mt-1.5 space-y-1">
                            @foreach ($organisation['phones'] as $phone)
                                <li>
                                    <a href="{{ $phone['href'] }}" class="font-semibold text-white transition-colors hover:text-gold">
                                        {{ $phone['display'] }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-white/65">Offices (Umuahia, Abia State)</p>
                        <ul class="mt-1.5 space-y-2.5 leading-relaxed">
                            @foreach ($organisation['offices'] as $office)
                                <li>{{ $office['address'] }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-14 flex flex-col gap-3 border-t border-white/15 pt-8 text-xs text-white/70 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ $organisation['name'] }} ({{ $organisation['acronym'] }}). All rights reserved.</p>
            <p>Registration No. {{ $organisation['registration_number'] }} · Umuahia, Abia State, {{ $organisation['country'] }}</p>
        </div>
    </div>
</footer>
