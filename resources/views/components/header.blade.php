@php
    $organisation = \App\Services\PublicContentService::organisation();
    $primaryPhone = $organisation['phones'][0] ?? null;
    $logoSrc = ! empty($organisation['logo']) ? asset($organisation['logo']['src']) : asset('images/logo.png');
    $logoAlt = ! empty($organisation['logo']['alt']) ? $organisation['logo']['alt'] : $organisation['name'].' Logo';
    $navItems = [
        ['label' => 'Home', 'route' => 'home', 'active' => request()->routeIs('home')],
        ['label' => 'About Us', 'route' => 'about', 'active' => request()->routeIs('about')],
        ['label' => 'Programmes', 'route' => 'programmes.index', 'active' => request()->routeIs('programmes.*')],
        ['label' => 'Our Impact', 'route' => 'impact', 'active' => request()->routeIs('impact')],
        ['label' => 'Gallery', 'route' => 'gallery', 'active' => request()->routeIs('gallery')],
        ['label' => 'Stories', 'route' => 'stories.index', 'active' => request()->routeIs('stories.*')],
        ['label' => 'Blog', 'route' => 'blog.index', 'active' => request()->routeIs('blog.*')],
        ['label' => 'Get Involved', 'route' => 'get-involved', 'active' => request()->routeIs('get-involved')],
        ['label' => 'Contact', 'route' => 'contact', 'active' => request()->routeIs('contact')],
    ];
@endphp

<header
    x-data="{ mobileOpen: false, scrolled: false }"
    x-init="scrolled = window.scrollY > 16"
    @scroll.window.passive="scrolled = window.scrollY > 16"
    @keydown.escape.window="mobileOpen = false"
    :class="scrolled ? 'shadow-[0_10px_28px_-18px_rgba(18,59,50,0.22)] border-rule bg-ivory/95' : 'border-rule/80 bg-ivory/92'"
    class="sticky top-0 z-40 border-b backdrop-blur-md transition-[box-shadow,background-color,border-color] duration-250"
>
    {{-- Top civic strip: Forest Green to Deep Teal with Warm Gold accent rule --}}
    <div class="hidden bg-gradient-to-r from-forest via-forest-deep to-teal text-white/95 sm:block">
        <div class="editorial-container flex items-center justify-between py-1.5 text-xs tracking-wide">
            <p class="font-medium text-gold-soft">
                {{ $organisation['motto'] }}
            </p>
            <div class="flex items-center gap-4 text-white/85">
                <span>Umuahia, Abia State, {{ $organisation['country'] }}</span>
                @if ($primaryPhone)
                    <span aria-hidden="true" class="text-white/35">|</span>
                    <a href="{{ $primaryPhone['href'] }}" class="font-medium transition-colors hover:text-gold">{{ $primaryPhone['display'] }}</a>
                @endif
            </div>
        </div>
        <div class="sibhn-accent-rule h-[2px] w-full" aria-hidden="true"></div>
    </div>

    <div class="editorial-container">
        <div
            :class="scrolled ? 'h-[4.25rem]' : 'h-20'"
            class="flex items-center justify-between gap-4 transition-[height] duration-250"
        >
            {{-- Official SIBHN Brand Mark --}}
            <a href="{{ route('home') }}" class="group inline-flex min-w-0 items-center gap-3 focus-visible:outline-gold">
                <span class="flex h-11 w-11 shrink-0 items-center justify-center transition-transform duration-200 sm:h-12 sm:w-12 motion-safe:group-hover:scale-105">
                    <img
                        src="{{ $logoSrc }}"
                        alt="{{ $logoAlt }}"
                        width="500"
                        height="500"
                        class="h-full w-full object-contain"
                    >
                </span>
                <span class="flex min-w-0 flex-col leading-tight">
                    <span class="whitespace-nowrap text-base font-bold tracking-tight text-forest sm:text-lg">{{ $organisation['acronym'] }}</span>
                    <span class="hidden max-w-[13rem] truncate text-[10px] font-medium tracking-wide text-muted 2xl:block">
                        {{ $organisation['name'] }}
                    </span>
                </span>
            </a>

            {{-- Single semantic <nav> landmark --}}
            <nav aria-label="Primary" class="flex shrink-0 items-center gap-3 xl:gap-4">
                <ul class="hidden items-center gap-0.5 lg:flex">
                    @foreach ($navItems as $item)
                        <li>
                            <a
                                href="{{ route($item['route']) }}"
                                @if ($item['active']) aria-current="page" @endif
                                @class([
                                    'relative inline-flex items-center whitespace-nowrap rounded-sm px-2.5 py-2 text-[13px] xl:px-3 xl:text-sm font-medium transition-colors duration-150 after:absolute after:inset-x-2.5 xl:after:inset-x-3 after:bottom-1 after:h-0.5 after:origin-left after:transition-transform after:duration-200',
                                    'bg-sage text-forest font-semibold after:bg-gold after:scale-x-100' => $item['active'],
                                    'text-ink/85 hover:bg-sage/65 hover:text-forest after:bg-gold after:scale-x-0 hover:after:scale-x-100' => ! $item['active'],
                                ])
                            >
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>

                <div class="hidden shrink-0 lg:block">
                    <x-button :href="route('get-involved')" variant="forest" size="sm" class="whitespace-nowrap">
                        <span>Partner With Us</span>
                        <span aria-hidden="true" class="motion-arrow">&rarr;</span>
                    </x-button>
                </div>

                {{-- Mobile menu toggle --}}
                <button
                    type="button"
                    class="inline-flex min-h-11 items-center gap-2 rounded-sm border border-rule bg-white px-3.5 py-2 text-sm font-semibold text-forest shadow-xs transition-colors duration-150 hover:border-forest lg:hidden"
                    @click="mobileOpen = !mobileOpen"
                    :aria-expanded="mobileOpen.toString()"
                    aria-controls="primary-mobile-menu"
                >
                    <svg x-show="!mobileOpen" aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="square" stroke-linejoin="miter" d="M4 7h16M4 12h16M4 17h16" />
                    </svg>
                    <svg x-show="mobileOpen" x-cloak aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                        <path stroke-linecap="square" stroke-linejoin="miter" d="M6 6l12 12M18 6L6 18" />
                    </svg>
                    <span x-text="mobileOpen ? 'Close' : 'Menu'">Menu</span>
                </button>
            </nav>
        </div>

        {{-- Mobile Navigation Drawer --}}
        <div
            id="primary-mobile-menu"
            x-show="mobileOpen"
            x-cloak
            x-transition:enter="transition ease-out duration-200"
            x-transition:enter-start="opacity-0 -translate-y-2"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 -translate-y-2"
            class="border-t border-rule pb-6 pt-4 lg:hidden"
        >
            <ul class="flex flex-col divide-y divide-rule/70">
                @foreach ($navItems as $item)
                    <li>
                        <a
                            href="{{ route($item['route']) }}"
                            @if ($item['active']) aria-current="page" @endif
                            @click="mobileOpen = false"
                            @class([
                                'flex min-h-12 items-center justify-between py-2.5 text-base font-medium transition-colors',
                                'border-l-4 border-gold bg-sage pl-3 font-semibold text-forest' => $item['active'],
                                'text-ink hover:text-forest hover:pl-1.5' => ! $item['active'],
                            ])
                        >
                            <span>{{ $item['label'] }}</span>
                            @if ($item['active'])
                                <span class="text-xs font-semibold uppercase tracking-wider text-gold-deep">Current</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
            <div class="mt-5 flex flex-col gap-3">
                <x-button :href="route('get-involved')" variant="forest" class="w-full justify-center">
                    Partner With Us
                </x-button>
                <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs text-muted">
                    @foreach ($organisation['phones'] as $phone)
                        <a href="{{ $phone['href'] }}" class="font-medium text-forest underline decoration-gold underline-offset-4">{{ $phone['display'] }}</a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</header>
