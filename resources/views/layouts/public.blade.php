<!DOCTYPE html>
<html lang="en-KE">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07162f">
    <meta name="description" content="{{ $metadata['description'] }}">
    <meta name="robots" content="index,follow,max-image-preview:large">
    <link rel="canonical" href="{{ $metadata['canonical'] }}">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="en_KE">
    <meta property="og:site_name" content="SwordTech">
    <meta property="og:title" content="{{ $metadata['title'] }}">
    <meta property="og:description" content="{{ $metadata['description'] }}">
    <meta property="og:url" content="{{ $metadata['canonical'] }}">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="{{ $metadata['title'] }}">
    <meta name="twitter:description" content="{{ $metadata['description'] }}">
    <title>{{ $metadata['title'] }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script type="application/ld+json">{!! $schemaJson !!}</script>
</head>
<body class="min-h-screen">
    <a class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-4 focus:py-3 focus:text-brand-950" href="#main-content">Skip to content</a>

    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
            @include('partials.brand', ['href' => route('public.home')])

            <details class="relative shrink-0 lg:hidden" data-mobile-menu>
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-brand-950 shadow-sm focus-visible:outline-brand-700 [&::-webkit-details-marker]:hidden">
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                    <span>Menu</span>
                </summary>
                <nav aria-label="Main navigation" class="absolute right-0 top-full z-50 mt-2 flex w-72 max-w-[calc(100vw-2rem)] flex-col gap-1 rounded-2xl border border-slate-200 bg-white p-3 text-sm font-semibold text-slate-700 shadow-xl">
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('public.home') }}">Home</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('public.home') }}#services">Services</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('public.hotspot-billing') }}">Hotspot billing</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('public.home') }}#approach">Our approach</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('public.home') }}#contact">Contact</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.login') }}">Client portal</a>
                    <a class="button-primary mt-1 w-full" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Discuss a project</a>
                </nav>
            </details>

            <nav aria-label="Main navigation" class="hidden items-center gap-x-4 gap-y-2 text-sm font-semibold text-slate-700 lg:flex">
                <a class="transition hover:text-brand-800" href="{{ route('public.home') }}">Home</a>
                <a class="transition hover:text-brand-800" href="{{ route('public.home') }}#services">Services</a>
                <a class="transition hover:text-brand-800" href="{{ route('public.hotspot-billing') }}">Hotspot billing</a>
                <a class="transition hover:text-brand-800" href="{{ route('public.home') }}#approach">Our approach</a>
                <a class="transition hover:text-brand-800" href="{{ route('public.home') }}#contact">Contact</a>
                <a class="transition hover:text-brand-800" href="{{ route('portal.login') }}">Client portal</a>
                <a class="button-primary min-h-10 px-4 py-2 text-xs sm:text-sm" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Discuss a project</a>
            </nav>
        </div>
    </header>

    <main id="main-content">
        @yield('content')
    </main>

    <footer class="bg-brand-950 text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-10 sm:px-6 md:grid-cols-2 lg:px-8">
            <div>
                @include('partials.brand', ['dark' => true, 'href' => route('public.home')])
                <p class="mt-4 max-w-xl text-sm leading-6 text-white/75">Network, MikroTik, fibre and public Wi-Fi project support. Based in Nairobi, Kenya; share your location and project scope to discuss availability.</p>
            </div>
            <div class="grid gap-6 sm:grid-cols-2">
                <div>
                    <h2 class="text-sm font-bold text-white">Talk to SwordTech</h2>
                    <ul class="mt-3 space-y-2 text-sm text-white/75">
                        <li><a class="hover:text-white" href="tel:+254180516997">+254 180 516 997</a></li>
                        <li><a class="break-all hover:text-white" href="mailto:e.mushene@gmail.com">e.mushene@gmail.com</a></li>
                        <li><a class="hover:text-white" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp about a project</a></li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-bold text-white">Explore</h2>
                    <ul class="mt-3 space-y-2 text-sm text-white/75">
                        <li><a class="hover:text-white" href="{{ route('public.home') }}#services">Services</a></li>
                        <li><a class="hover:text-white" href="{{ route('public.hotspot-billing') }}">MikroTik hotspot billing</a></li>
                        <li><a class="hover:text-white" href="{{ route('customer.portal') }}">Customer Wi-Fi packages</a></li>
                        <li><a class="hover:text-white" href="{{ route('portal.login') }}">Client portal sign in</a></li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10">
            <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-4 text-xs text-white/60 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                <p>&copy; {{ now()->year }} SwordTech. Infrastructure Solutions Architects · Nairobi, Kenya.</p>
                <a class="hover:text-white" href="{{ route('public.sitemap') }}">XML sitemap</a>
            </div>
        </div>
    </footer>
</body>
</html>
