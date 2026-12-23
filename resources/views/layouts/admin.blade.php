<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07162f">
    <title>@yield('title') | SwordTech</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen">
    <header class="bg-brand-950 text-white shadow-lg shadow-brand-950/10">
        <div class="mx-auto flex max-w-7xl flex-col gap-5 px-4 py-5 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4">
                @include('partials.brand', ['dark' => true, 'href' => route('admin.dashboard')])

                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button class="inline-flex min-h-11 items-center rounded-xl border border-white/20 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/10" type="submit">
                        Sign out
                    </button>
                </form>
            </div>

            <nav aria-label="Administration" class="-mx-1 flex gap-2 overflow-x-auto pb-1">
                <a class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white" href="{{ route('admin.dashboard') }}">Overview</a>
                <a class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white" href="{{ route('admin.locations.index') }}">Locations</a>
                <a class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white" href="{{ route('admin.routers.index') }}">Routers</a>
                <a class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white" href="{{ route('admin.packages.index') }}">Packages</a>
                <a class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white" href="{{ route('admin.payments.index') }}">Payments</a>
                <a class="shrink-0 rounded-lg px-3 py-2 text-sm font-medium text-white/75 transition hover:bg-white/10 hover:text-white" href="{{ route('admin.sessions.index') }}">Sessions</a>
            </nav>
        </div>
    </header>

    <main class="mx-auto flex w-full max-w-7xl flex-col gap-6 px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="mb-2 text-xs font-bold uppercase tracking-[0.18em] text-brand-700">SwordTech · Kenya</p>
                <h1 class="text-2xl font-bold tracking-tight text-brand-950 sm:text-3xl">@yield('heading')</h1>
                @hasSection('description')
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 sm:text-base">@yield('description')</p>
                @endif
            </div>
            @yield('actions')
        </div>

        @if(session('success'))
            <div class="rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm font-medium text-brand-900 shadow-sm" role="status">
                {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800" role="alert">
                {{ session('error') }}
            </div>
        @endif

        @yield('content')
    </main>
</body>
</html>
