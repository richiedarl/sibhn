<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <link rel="icon" type="image/png" href="{{ asset('images/logo.png') }}">
    <title>Administrator Sign In | SIBHN CMS</title>

    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=dm-sans:400,500,600,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh bg-ivory text-ink font-sans antialiased">
    <main class="flex min-h-dvh items-center justify-center p-4 sm:p-8">
        <div class="w-full max-w-md rounded-md border border-rule border-t-4 border-t-forest bg-white p-8 shadow-sm sm:p-10">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center">
                    <img
                        src="{{ asset('images/logo.png') }}"
                        alt="Social Impact for Better Humanity Network Logo"
                        width="500"
                        height="500"
                        class="h-full w-full object-contain"
                    >
                </span>
                <div>
                    <p class="text-base font-bold text-forest">SIBHN CMS</p>
                    <p class="text-xs text-muted">Social Impact for Better Humanity Network</p>
                </div>
            </div>

            <h1 class="heading-sub mt-7 text-forest">Administrator Sign In</h1>
            <p class="mt-2 text-sm text-muted">
                Sign in with your authorised SIBHN administrator credentials to manage website content.
            </p>

            @if (session('status'))
                <div role="status" class="mt-5 border-l-4 border-forest bg-sage px-4 py-3 text-xs font-medium text-forest">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mt-5 border-l-4 border-[#b42318] bg-[#fef3f2] px-4 py-3 text-xs text-[#7a271a]">
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form action="{{ route('admin.login.store') }}" method="POST" class="mt-6 space-y-5">
                @csrf

                <div class="flex flex-col gap-1.5">
                    <label for="email" class="text-sm font-semibold text-forest">Email address</label>
                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        class="min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink focus:border-forest focus:bg-white"
                    >
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="password" class="text-sm font-semibold text-forest">Password</label>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        required
                        autocomplete="current-password"
                        class="min-h-12 w-full rounded-sm border border-rule bg-ivory/45 px-3.5 py-2.5 text-ink focus:border-forest focus:bg-white"
                    >
                </div>

                <div class="flex items-center gap-2.5">
                    <input
                        type="checkbox"
                        id="remember"
                        name="remember"
                        value="1"
                        class="h-4 w-4 accent-forest"
                    >
                    <label for="remember" class="text-sm text-muted">Keep me signed in on this device</label>
                </div>

                <button
                    type="submit"
                    class="min-h-12 w-full rounded-sm bg-forest px-5 py-3 text-sm font-semibold text-white transition-colors hover:bg-forest-deep"
                >
                    Sign In to Dashboard
                </button>
            </form>

            <div class="mt-8 border-t border-rule pt-5 text-center text-xs text-muted">
                <a href="{{ route('home') }}" class="font-medium text-forest hover:text-gold-deep hover:underline">&larr; Return to SIBHN public website</a>
            </div>
        </div>
    </main>
</body>
</html>
