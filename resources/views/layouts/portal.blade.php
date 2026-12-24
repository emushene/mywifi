<!DOCTYPE html>
<html lang="en-KE">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07162f">
    <title>@yield('title', 'Client portal') · SwordTech</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <a class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-brand-950" href="#main-content">Skip to content</a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            @include('partials.brand', ['href' => route('portal.dashboard')])

            <details class="relative shrink-0 xl:hidden" data-mobile-menu>
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-brand-950 shadow-sm focus-visible:outline-brand-700 [&::-webkit-details-marker]:hidden">
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                    <span>Menu</span>
                </summary>
                <nav aria-label="Client portal" class="absolute right-0 top-full z-50 mt-2 flex w-72 max-w-[calc(100vw-2rem)] flex-col gap-1 rounded-2xl border border-slate-200 bg-white p-3 text-sm font-semibold text-slate-700 shadow-xl">
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.dashboard') }}">Overview</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.locations.index') }}">Locations</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.routers.index') }}">Routers</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.packages.index') }}">Packages</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.sessions.index') }}">Sessions</a>
                    @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
                        <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.payments.index') }}">Payments</a>
                    @endif
                    @if(auth()->user()->hasOrganizationRole('owner'))
                        <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.team.index') }}">Team</a>
                    @endif
                    <div class="mt-1 border-t border-slate-100 pt-2">
                        <p class="truncate px-3 py-2 text-xs font-medium text-slate-500">{{ auth()->user()->name }}</p>
                        <form method="POST" action="{{ route('portal.logout') }}">
                            @csrf
                            <button class="button-secondary w-full" type="submit">Sign out</button>
                        </form>
                    </div>
                </nav>
            </details>

            <div class="hidden items-center gap-5 xl:flex">
                <nav aria-label="Client portal" class="flex items-center gap-x-4 text-sm font-semibold text-slate-700">
                    <a class="hover:text-brand-800" href="{{ route('portal.dashboard') }}">Overview</a>
                    <a class="hover:text-brand-800" href="{{ route('portal.locations.index') }}">Locations</a>
                    <a class="hover:text-brand-800" href="{{ route('portal.routers.index') }}">Routers</a>
                    <a class="hover:text-brand-800" href="{{ route('portal.packages.index') }}">Packages</a>
                    <a class="hover:text-brand-800" href="{{ route('portal.sessions.index') }}">Sessions</a>
                    @if(auth()->user()->hasOrganizationRole('owner', 'manager'))
                        <a class="hover:text-brand-800" href="{{ route('portal.payments.index') }}">Payments</a>
                    @endif
                    @if(auth()->user()->hasOrganizationRole('owner'))
                        <a class="hover:text-brand-800" href="{{ route('portal.team.index') }}">Team</a>
                    @endif
                </nav>
                <div class="flex items-center gap-3 border-l border-slate-200 pl-5">
                    <span class="max-w-40 truncate text-sm text-slate-500">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('portal.logout') }}">
                        @csrf
                        <button class="button-secondary min-h-9 px-3 py-2 text-xs" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </header>

    <main id="main-content" class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
        @if(session('success'))
            <div class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" role="status">{{ session('success') }}</div>
        @endif
        @if($errors->any())
            <div class="mb-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">
                <p class="font-semibold">Please review the highlighted information.</p>
                <ul class="mt-2 list-inside list-disc">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        @yield('content')
    </main>
</body>
</html>
