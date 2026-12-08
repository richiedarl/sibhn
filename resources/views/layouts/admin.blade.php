@php
    $user = auth()->user();
    $unreadInquiriesCount = \App\Models\ContactInquiry::query()
        ->where('status', \App\Models\ContactInquiry::STATUS_UNREAD)
        ->count();

    $navItems = [
        [
            'label' => 'Dashboard',
            'route' => 'admin.dashboard',
            'active' => request()->routeIs('admin.dashboard'),
            'visible' => true,
        ],
        [
            'label' => 'Programmes',
            'route' => 'admin.programmes.index',
            'active' => request()->routeIs('admin.programmes.*'),
            'visible' => true,
        ],
        [
            'label' => 'Stories & Updates',
            'route' => 'admin.stories.index',
            'active' => request()->routeIs('admin.stories.*'),
            'visible' => true,
        ],
        [
            'label' => 'Blog & Articles',
            'route' => 'admin.blog.posts.index',
            'active' => request()->routeIs('admin.blog.posts.*'),
            'visible' => true,
        ],
        [
            'label' => 'Blog Categories',
            'route' => 'admin.blog.categories.index',
            'active' => request()->routeIs('admin.blog.categories.*'),
            'visible' => true,
        ],
        [
            'label' => 'Blog Tags',
            'route' => 'admin.blog.tags.index',
            'active' => request()->routeIs('admin.blog.tags.*'),
            'visible' => true,
        ],
        [
            'label' => 'Blog Authors',
            'route' => 'admin.blog.authors.index',
            'active' => request()->routeIs('admin.blog.authors.*'),
            'visible' => true,
        ],
        [
            'label' => 'Impact Records',
            'route' => 'admin.impact.index',
            'active' => request()->routeIs('admin.impact.*'),
            'visible' => true,
        ],
        [
            'label' => 'Videos',
            'route' => 'admin.videos.index',
            'active' => request()->routeIs('admin.videos.*'),
            'visible' => true,
        ],
        [
            'label' => 'Field Galleries',
            'route' => 'admin.galleries.index',
            'active' => request()->routeIs('admin.galleries.*'),
            'visible' => true,
        ],
        [
            'label' => 'Media Library',
            'route' => 'admin.media.index',
            'active' => request()->routeIs('admin.media.*'),
            'visible' => true,
        ],
        [
            'label' => 'Contact Inquiries',
            'route' => 'admin.inquiries.index',
            'active' => request()->routeIs('admin.inquiries.*'),
            'badge' => $unreadInquiriesCount > 0 ? $unreadInquiriesCount : null,
            'visible' => true,
        ],
        [
            'label' => 'Website Settings',
            'route' => 'admin.settings.edit',
            'active' => request()->routeIs('admin.settings.*'),
            'visible' => $user?->can('manage-settings') ?? false,
        ],
        [
            'label' => 'Administrators',
            'route' => 'admin.users.index',
            'active' => request()->routeIs('admin.users.*'),
            'visible' => $user?->can('manage-users') ?? false,
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <title>@yield('title', 'Admin') | SIBHN CMS</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    x-data="{ sidebarOpen: false }"
    @keydown.escape.window="sidebarOpen = false"
    class="min-h-dvh bg-ivory text-ink font-sans antialiased"
>
    <a href="#admin-main" class="skip-link visually-hidden">Skip to admin content</a>

    <div class="flex min-h-dvh">
        {{-- Mobile Backdrop --}}
        <div
            x-show="sidebarOpen"
            x-cloak
            @click="sidebarOpen = false"
            aria-hidden="true"
            class="fixed inset-0 z-40 bg-forest-deep/65 lg:hidden"
        ></div>

        {{-- Sidebar Navigation --}}
        <aside
            :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-forest-deep bg-gradient-to-b from-forest via-forest-deep to-teal text-white transition-transform duration-200 lg:static lg:shrink-0"
        >
            <div class="flex h-20 items-center justify-between border-b border-white/10 px-6">
                <a href="{{ route('admin.dashboard') }}" class="inline-flex items-center gap-3">
                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-white p-0.5 ring-2 ring-gold/50 shadow-xs">
                        <img
                            src="{{ asset('images/logo.png') }}"
                            alt="Social Impact for Better Humanity Network Logo"
                            width="500"
                            height="500"
                            class="h-full w-full object-contain"
                        >
                    </span>
                    <span class="flex flex-col leading-tight">
                        <span class="text-base font-bold tracking-tight text-white">SIBHN CMS</span>
                        <span class="text-[11px] text-gold-soft">Administration</span>
                    </span>
                </a>
                <button
                    type="button"
                    @click="sidebarOpen = false"
                    class="inline-flex h-9 w-9 items-center justify-center border border-white/20 text-white lg:hidden"
                    aria-label="Close navigation menu"
                >
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>

            <nav aria-label="Admin Navigation" class="flex-1 overflow-y-auto px-4 py-6">
                <ul class="space-y-1">
                    @foreach ($navItems as $item)
                        @if ($item['visible'])
                            <li>
                                <a
                                    href="{{ route($item['route']) }}"
                                    @if ($item['active']) aria-current="page" @endif
                                    @class([
                                        'flex items-center justify-between px-3.5 py-2.5 text-sm font-medium transition-colors',
                                        'border-l-4 border-gold bg-white/10 font-semibold text-white' => $item['active'],
                                        'text-white/80 hover:bg-white/5 hover:text-white' => ! $item['active'],
                                    ])
                                >
                                    <span>{{ $item['label'] }}</span>
                                    @if (! empty($item['badge']))
                                        <span class="rounded-xs bg-gold px-2 py-0.5 text-xs font-bold text-forest-deep">
                                            {{ $item['badge'] }}
                                        </span>
                                    @endif
                                </a>
                            </li>
                        @endif
                    @endforeach
                </ul>

                <div class="mt-8 border-t border-white/10 pt-5">
                    <a
                        href="{{ route('home') }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="flex items-center justify-between px-3.5 py-2 text-xs font-semibold uppercase tracking-wider text-gold-soft hover:text-gold"
                    >
                        <span>View Public Website</span>
                        <span aria-hidden="true">&rarr;</span>
                    </a>
                </div>
            </nav>

            <div class="border-t border-white/10 p-5">
                <div class="text-xs">
                    <p class="font-semibold text-white">{{ $user?->name }}</p>
                    <p class="mt-0.5 text-white/70">{{ $user?->roleLabel() }}</p>
                </div>
                <form action="{{ route('admin.logout') }}" method="POST" class="mt-4">
                    @csrf
                    <button
                        type="submit"
                        class="w-full border border-white/25 px-3 py-2 text-left text-xs font-semibold uppercase tracking-wider text-white/90 transition-colors hover:border-gold hover:text-gold"
                    >
                        Logout
                    </button>
                </form>
            </div>
        </aside>

        {{-- Main Workspace --}}
        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-rule bg-white px-4 sm:px-8">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        class="inline-flex h-10 w-10 items-center justify-center border border-rule text-forest lg:hidden"
                        aria-label="Open navigation menu"
                    >
                        <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="square" d="M4 7h16M4 12h16M4 17h16" />
                        </svg>
                    </button>
                    <h1 class="text-base font-bold text-forest sm:text-lg">@yield('page_title', 'Dashboard')</h1>
                </div>
                <div class="flex items-center gap-4 text-xs text-muted">
                    <span class="hidden sm:inline">{{ $user?->email }}</span>
                    <span class="rounded-xs bg-sage px-2.5 py-1 font-semibold text-forest">{{ $user?->roleLabel() }}</span>
                </div>
            </header>

            <main id="admin-main" tabindex="-1" class="flex-1 p-4 focus:outline-none sm:p-8">
                @if (session('status'))
                    <div role="status" class="mb-6 border-l-4 border-forest bg-white px-5 py-4 text-sm font-medium text-forest shadow-xs">
                        {{ session('status') }}
                    </div>
                @endif

                @if (session('error'))
                    <div role="alert" class="mb-6 border-l-4 border-[#b42318] bg-[#fef3f2] px-5 py-4 text-sm font-medium text-[#7a271a] shadow-xs">
                        {{ session('error') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div role="alert" class="mb-6 border-l-4 border-[#b42318] bg-[#fef3f2] px-5 py-4 text-sm text-[#7a271a]">
                        <p class="font-semibold">Please correct the following:</p>
                        <ul class="mt-2 list-disc space-y-1 pl-5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @yield('content')
            </main>
        </div>
    </div>
</body>
</html>
