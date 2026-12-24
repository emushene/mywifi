@extends('layouts.public')

@section('content')
    <section class="bg-brand-950 text-white">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 sm:py-16 lg:px-8 lg:py-20">
            <nav aria-label="Breadcrumb" class="mb-8 text-sm text-white/65">
                <ol class="flex flex-wrap items-center gap-2">
                    <li><a class="hover:text-white" href="{{ route('public.home') }}">Home</a></li>
                    <li aria-hidden="true">/</li>
                    <li><a class="hover:text-white" href="{{ route('public.home') }}#services">Services</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="text-white" aria-current="page">{{ $service['name'] }}</li>
                </ol>
            </nav>
            <div class="grid items-end gap-8 lg:grid-cols-[1fr_auto]">
                <div class="max-w-3xl">
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-200">SwordTech · Nairobi, Kenya</p>
                    <h1 class="mt-4 text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl">{{ $service['intro'] }}</h1>
                    <p class="mt-5 max-w-2xl text-base leading-7 text-slate-200 sm:text-lg">{{ $service['overview'] }}</p>
                </div>
                <a class="inline-flex min-h-12 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 transition hover:bg-sky-50" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Discuss this service <span aria-hidden="true" class="ml-2">↗</span></a>
            </div>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-12 px-4 py-12 sm:px-6 sm:py-16 lg:grid-cols-[1fr_0.42fr] lg:px-8">
        <div class="space-y-12">
            <section aria-labelledby="deliverables-heading">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">What we can help with</p>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-brand-950 sm:text-3xl" id="deliverables-heading">A practical scope for your project</h2>
                <p class="mt-4 text-base leading-7 text-slate-600">{{ $service['summary'] }}</p>
                <ul class="mt-6 grid gap-3 sm:grid-cols-2">
                    @foreach($service['deliverables'] as $deliverable)
                        <li class="flex gap-3 rounded-xl border border-slate-200 bg-white p-4 text-sm leading-6 text-slate-700">
                            <span class="mt-0.5 flex size-5 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-700" aria-hidden="true">✓</span>
                            <span>{{ $deliverable }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="fit-heading">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">A good fit for</p>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-brand-950 sm:text-3xl" id="fit-heading">Who this service supports</h2>
                <ul class="mt-5 space-y-3">
                    @foreach($service['ideal_for'] as $audience)
                        <li class="flex items-start gap-3 text-sm leading-6 text-slate-700">
                            <span class="mt-2 size-2 shrink-0 rounded-full bg-brand-700" aria-hidden="true"></span>
                            <span>{{ $audience }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            <section aria-labelledby="process-heading">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">How it works</p>
                <h2 class="mt-3 text-2xl font-extrabold tracking-tight text-brand-950 sm:text-3xl" id="process-heading">Clear steps, agreed before work begins</h2>
                <ol class="mt-6 grid gap-3">
                    @foreach($service['process'] as $step)
                        <li class="flex gap-4 rounded-2xl bg-brand-50 p-4 sm:p-5">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-xl bg-white text-xs font-extrabold text-brand-800 shadow-sm">{{ str_pad((string) $loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                            <p class="pt-1 text-sm leading-6 text-slate-700">{{ $step }}</p>
                        </li>
                    @endforeach
                </ol>
            </section>

            <section aria-labelledby="faq-heading">
                <h2 class="text-2xl font-extrabold tracking-tight text-brand-950 sm:text-3xl" id="faq-heading">Frequently asked questions</h2>
                <div class="mt-4 divide-y divide-slate-200 border-y border-slate-200">
                    @foreach($service['faqs'] as $faq)
                        <details class="group py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950">
                                <span>{{ $faq['question'] }}</span>
                                <span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span>
                            </summary>
                            <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">{{ $faq['answer'] }}</p>
                        </details>
                    @endforeach
                </div>
            </section>
        </div>

        <aside class="space-y-5 lg:sticky lg:top-8 lg:self-start">
            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-brand-700">Start a conversation</p>
                <h2 class="mt-3 text-xl font-bold text-brand-950">Tell us about your site.</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600">Share your project location, timeline and what you want the network to do.</p>
                <a class="button-primary mt-5 w-full" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Message on WhatsApp <span aria-hidden="true">↗</span></a>
                <a class="button-secondary mt-3 w-full" href="tel:+254180516997">Call +254 180 516 997</a>
                <p class="mt-4 text-xs leading-5 text-slate-500">Based in Nairobi, Kenya. Service availability depends on project scope and location.</p>
            </div>
            <div class="rounded-2xl bg-brand-50 p-5 sm:p-6">
                <h2 class="font-bold text-brand-950">Related services</h2>
                <ul class="mt-3 space-y-3">
                    @foreach($relatedServices as $relatedSlug => $relatedService)
                        <li><a class="text-sm font-semibold leading-5 text-brand-800 hover:text-brand-950 hover:underline" href="{{ route('public.services.show', ['slug' => $relatedSlug]) }}">{{ $relatedService['name'] }} <span aria-hidden="true">→</span></a></li>
                    @endforeach
                </ul>
            </div>
        </aside>
    </div>

    <section class="bg-white py-12 sm:py-16" id="contact">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-brand-950 p-7 text-white sm:p-10">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-200">Your next step</p>
                <div class="mt-3 flex flex-col gap-6 sm:flex-row sm:items-center sm:justify-between">
                    <div class="max-w-2xl">
                        <h2 class="text-2xl font-extrabold tracking-tight sm:text-3xl">Let’s scope the right solution.</h2>
                        <p class="mt-3 text-sm leading-6 text-white/70">A few details about your location and goals will help us start with the right questions.</p>
                    </div>
                    <a class="inline-flex min-h-12 shrink-0 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 transition hover:bg-sky-50" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Contact SwordTech <span aria-hidden="true" class="ml-2">↗</span></a>
                </div>
            </div>
        </div>
    </section>
@endsection
