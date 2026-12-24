@extends('layouts.public')

@section('content')
    <section class="relative overflow-hidden bg-brand-950 text-white">
        <div class="pointer-events-none absolute inset-0 opacity-30" aria-hidden="true">
            <div class="absolute -right-24 -top-32 size-96 rounded-full border border-sky-200/30"></div>
            <div class="absolute -right-8 -top-16 size-64 rounded-full border border-sky-200/20"></div>
            <div class="absolute bottom-0 right-1/4 h-px w-2/3 bg-gradient-to-r from-transparent via-sky-200/40 to-transparent"></div>
        </div>
        <div class="relative mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1.1fr_0.9fr] lg:px-8 lg:py-24">
            <div>
                <p class="mb-5 inline-flex items-center gap-2 rounded-full border border-sky-200/20 bg-white/5 px-3 py-1.5 text-xs font-bold uppercase tracking-[0.16em] text-sky-100">
                    <span class="size-2 rounded-full bg-emerald-400"></span>
                    Network &amp; Wi-Fi solutions · Kenya
                </p>
                <h1 class="max-w-3xl text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">Build a network your business can grow on.</h1>
                <p class="mt-6 max-w-2xl text-base leading-7 text-slate-200 sm:text-lg sm:leading-8">SwordTech helps businesses, venues and aspiring operators plan and deploy reliable networks, MikroTik systems, fibre connections and public Wi-Fi in Kenya.</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a class="inline-flex min-h-12 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 shadow-lg shadow-black/10 transition hover:bg-sky-50" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Discuss your project <span aria-hidden="true" class="ml-2">↗</span></a>
                    <a class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/25 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10" href="#services">Explore services</a>
                </div>
                <p class="mt-5 text-xs text-white/60">Based in Nairobi. Tell us where your project is and what you need to connect.</p>
            </div>

            <div class="rounded-3xl border border-white/10 bg-white/[0.06] p-5 shadow-2xl shadow-black/20 backdrop-blur-sm sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-200">From idea to handover</p>
                        <h2 class="mt-2 text-xl font-bold sm:text-2xl">One connected plan.</h2>
                    </div>
                    <span class="rounded-xl bg-sky-300/10 px-3 py-2 text-xs font-semibold text-sky-100">Nairobi · Kenya</span>
                </div>
                <div class="mt-7 grid grid-cols-2 gap-3">
                    <div class="rounded-2xl border border-white/10 bg-brand-900/80 p-4">
                        <span class="text-xs font-bold text-sky-200">01</span>
                        <h3 class="mt-3 text-sm font-bold">Plan the site</h3>
                        <p class="mt-1 text-xs leading-5 text-white/65">Coverage, capacity and connectivity needs.</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-brand-900/80 p-4">
                        <span class="text-xs font-bold text-sky-200">02</span>
                        <h3 class="mt-3 text-sm font-bold">Build the network</h3>
                        <p class="mt-1 text-xs leading-5 text-white/65">Routing, Wi-Fi, MikroTik and cabling.</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-brand-900/80 p-4">
                        <span class="text-xs font-bold text-sky-200">03</span>
                        <h3 class="mt-3 text-sm font-bold">Provision access</h3>
                        <p class="mt-1 text-xs leading-5 text-white/65">Guest Wi-Fi, hotspot packages and users.</p>
                    </div>
                    <div class="rounded-2xl border border-white/10 bg-brand-900/80 p-4">
                        <span class="text-xs font-bold text-sky-200">04</span>
                        <h3 class="mt-3 text-sm font-bold">Test &amp; hand over</h3>
                        <p class="mt-1 text-xs leading-5 text-white/65">Verify the setup and explain what comes next.</p>
                    </div>
                </div>
                <div class="mt-5 flex items-center gap-3 rounded-xl border border-emerald-200/15 bg-emerald-300/5 px-4 py-3">
                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-300/10 text-emerald-200" aria-hidden="true">✓</span>
                    <p class="text-xs leading-5 text-white/75">Practical scope, clear next steps and support matched to your project.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="border-b border-slate-200 bg-white">
        <div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-800" aria-hidden="true">01</span>
                <p class="text-sm font-semibold text-slate-700">Business network design</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-800" aria-hidden="true">02</span>
                <p class="text-sm font-semibold text-slate-700">MikroTik &amp; RouterOS</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-800" aria-hidden="true">03</span>
                <p class="text-sm font-semibold text-slate-700">Public Wi-Fi &amp; hotspots</p>
            </div>
            <div class="flex items-center gap-3">
                <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-brand-50 text-brand-800" aria-hidden="true">04</span>
                <p class="text-sm font-semibold text-slate-700">Fibre &amp; IT support</p>
            </div>
        </div>
    </section>

    <section class="border-b border-sky-100 bg-sky-50">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 sm:py-12 lg:grid-cols-[1fr_auto] lg:items-center lg:px-8">
            <div class="max-w-3xl">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">For public Wi-Fi operators</p>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-brand-950 sm:text-3xl">M-Pesa hotspot billing for MikroTik networks</h2>
                <p class="mt-3 text-sm leading-6 text-slate-600 sm:text-base">Let customers choose a Wi-Fi package, pay through an M-Pesa prompt and receive access after payment confirmation. Manage routers, packages and session activity through your client portal.</p>
            </div>
            <a class="button-primary w-full sm:w-auto" href="{{ route('public.hotspot-billing') }}">Explore hotspot billing <span aria-hidden="true">→</span></a>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" id="services">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Services</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950 sm:text-4xl">Technology support for connected businesses</h2>
            <p class="mt-4 text-base leading-7 text-slate-600">Whether you are improving an office network or exploring a public Wi-Fi business, start with the service that fits your next step.</p>
        </div>

        <div class="mt-9 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($services as $slug => $service)
                <article class="group flex h-full flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:-translate-y-1 hover:border-brand-100 hover:shadow-lg sm:p-6">
                    <div class="flex size-11 items-center justify-center rounded-xl bg-brand-50 text-sm font-extrabold text-brand-800" aria-hidden="true">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</div>
                    <h3 class="mt-5 text-lg font-bold text-brand-950">{{ $service['name'] }}</h3>
                    <p class="mt-2 flex-1 text-sm leading-6 text-slate-600">{{ $service['summary'] }}</p>
                    <a class="mt-5 inline-flex items-center gap-2 text-sm font-bold text-brand-800 group-hover:text-brand-950" href="{{ route('public.services.show', ['slug' => $slug]) }}">Explore service <span aria-hidden="true">→</span></a>
                </article>
            @endforeach
        </div>
    </section>

    <section class="bg-white py-16 sm:py-20" id="approach">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.85fr_1.15fr] lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">A clear way forward</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950 sm:text-4xl">From first conversation to a working setup</h2>
                <p class="mt-4 text-base leading-7 text-slate-600">Good network projects start by understanding the place, the people using it and what success looks like. We shape the technical work around those details.</p>
                <a class="button-secondary mt-6" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Tell us about your site <span aria-hidden="true">↗</span></a>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <article class="rounded-2xl bg-brand-50 p-5">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Step 01</p>
                    <h3 class="mt-3 font-bold text-brand-950">Understand your requirements</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Discuss location, users, devices, existing internet and current challenges.</p>
                </article>
                <article class="rounded-2xl bg-brand-50 p-5">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Step 02</p>
                    <h3 class="mt-3 font-bold text-brand-950">Agree on the scope</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Set priorities, dependencies and a practical plan before implementation.</p>
                </article>
                <article class="rounded-2xl bg-brand-50 p-5">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Step 03</p>
                    <h3 class="mt-3 font-bold text-brand-950">Configure and test</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Deploy the agreed network or access setup and verify the important paths.</p>
                </article>
                <article class="rounded-2xl bg-brand-50 p-5">
                    <p class="text-xs font-extrabold uppercase tracking-wider text-brand-700">Step 04</p>
                    <h3 class="mt-3 font-bold text-brand-950">Hand over with clarity</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Review the completed work, operating notes and recommended next steps.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8">
        <div class="grid gap-8 rounded-3xl bg-brand-50 p-6 sm:p-9 lg:grid-cols-[0.8fr_1.2fr] lg:p-12">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Who we help</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">Networks for real places and real teams</h2>
                <p class="mt-4 text-sm leading-6 text-slate-600">We work with organizations that need dependable connectivity for staff, guests, tenants or customers.</p>
            </div>
            <ul class="grid gap-3 sm:grid-cols-2">
                <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-700">Offices &amp; small businesses</li>
                <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-700">Hotels, cafes &amp; restaurants</li>
                <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-700">Apartments &amp; shared spaces</li>
                <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-700">Schools, venues &amp; events</li>
                <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-700">Internet &amp; hotspot entrepreneurs</li>
                <li class="rounded-xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-700">Teams needing computer &amp; IT support</li>
            </ul>
        </div>
    </section>

    <section class="bg-white py-16 sm:py-20">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Common questions</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950">Planning a network or Wi-Fi project?</h2>
            </div>
            <div class="divide-y divide-slate-200">
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Can SwordTech help me start a public Wi-Fi business?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">We can discuss the technical plan, hotspot access, MikroTik setup and operating workflow. Business and regulatory requirements should be confirmed for your specific model.</p>
                </details>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Can you work with equipment we already have?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">Yes. Share the router and network details you know; we can assess whether to troubleshoot, improve or expand the existing setup.</p>
                </details>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Where does SwordTech provide services?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">SwordTech is based in Nairobi, Kenya. Contact us with your project location so we can confirm availability and the right delivery approach.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 sm:py-20 lg:px-8" id="contact">
        <div class="overflow-hidden rounded-3xl bg-brand-950 p-7 text-white sm:p-10 lg:flex lg:items-center lg:justify-between lg:gap-10 lg:p-12">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-200">Let’s plan your next connection</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Tell us what you’re trying to connect.</h2>
                <p class="mt-4 text-sm leading-6 text-white/70">Share your location, the kind of site and the challenge you want to solve. We’ll take it from there.</p>
            </div>
            <div class="mt-7 flex shrink-0 flex-col gap-3 sm:flex-row lg:mt-0 lg:flex-col">
                <a class="inline-flex min-h-12 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 transition hover:bg-sky-50" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Start on WhatsApp <span aria-hidden="true" class="ml-2">↗</span></a>
                <a class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/25 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10" href="mailto:e.mushene@gmail.com">Send an email</a>
            </div>
        </div>
    </section>
@endsection
