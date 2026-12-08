@php
    $siteOrganisation = \App\Services\PublicContentService::organisation();
    $defaultSeoTitle = $siteOrganisation['seo_default_title'] ?? 'Social Impact for Better Humanity Network (SIBHN)';
    $defaultSeoDescription = $siteOrganisation['seo_default_description'] ?? 'Social Impact for Better Humanity Network (SIBHN) is a Nigerian non-governmental organisation committed to humanitarian service, social justice, education, healthcare, women’s empowerment, and community development.';
    $orgSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'NGO',
        'name' => $siteOrganisation['name'],
        'alternateName' => $siteOrganisation['acronym'],
        'url' => url('/'),
        'logo' => asset('images/logo.png'),
        'foundingDate' => (string) ($siteOrganisation['established'] ?? '2019'),
        'identifier' => 'CAC Registration No. '.($siteOrganisation['registration_number'] ?? '8543930'),
        'description' => $defaultSeoDescription,
        'telephone' => array_values(array_map(static fn (array $p): string => $p['href'], $siteOrganisation['phones'] ?? [])),
        'address' => array_values(array_map(static fn (array $o): array => [
            '@type' => 'PostalAddress',
            'streetAddress' => $o['address'],
            'addressLocality' => 'Umuahia',
            'addressRegion' => 'Abia State',
            'addressCountry' => 'NG',
        ], $siteOrganisation['offices'] ?? [])),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <title>@yield('title', $defaultSeoTitle)</title>
    <meta name="description" content="@yield('meta_description', $defaultSeoDescription)">
    @hasSection('meta_robots')
        @yield('meta_robots')
    @else
        <meta name="robots" content="index,follow">
    @endif
    @hasSection('canonical')
        @yield('canonical')
    @else
        <link rel="canonical" href="{{ url()->current() }}">
    @endif
    @if (! View::hasSection('canonical'))
        <meta property="og:site_name" content="{{ $siteOrganisation['name'] }}">
        <meta property="og:type" content="website">
        <meta property="og:title" content="@yield('title', $defaultSeoTitle)">
        <meta property="og:description" content="@yield('meta_description', $defaultSeoDescription)">
        <meta property="og:url" content="{{ url()->current() }}">
        <meta property="og:image" content="{{ asset('images/logo.png') }}">
        <meta name="twitter:card" content="summary_large_image">
    @endif
    <script type="application/ld+json">{!! json_encode($orgSchema, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @stack('meta')

    {{-- Progressive-enhancement motion guard: only hides reveal targets when JS + IntersectionObserver + no-preference are active --}}
    <script>
        if ('IntersectionObserver' in window && window.matchMedia('(prefers-reduced-motion: no-preference)').matches) {
            document.documentElement.classList.add('js-motion');
        }
    </script>

    {{-- Typography: Fraunces (editorial display serif) + DM Sans (clean body sans) --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700|fraunces:500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-ivory text-ink font-sans antialiased overflow-x-clip selection:bg-sage selection:text-forest">
    <a href="#main-content" class="skip-link visually-hidden">Skip to main content</a>

    <x-header />

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
        @yield('content')
    </main>

    <x-footer />
</body>
</html>
