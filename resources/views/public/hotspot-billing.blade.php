@extends('layouts.public')

@section('content')
    <section class="bg-brand-950 text-white">
        <div class="mx-auto grid max-w-7xl items-center gap-10 px-4 py-14 sm:px-6 sm:py-18 lg:grid-cols-[1.1fr_0.9fr] lg:px-8 lg:py-24">
            <div>
                <p class="inline-flex items-center gap-2 rounded-full border border-sky-200/20 bg-white/5 px-3 py-1.5 text-xs font-bold uppercase tracking-[0.16em] text-sky-100">
                    <span class="size-2 rounded-full bg-emerald-400"></span>
                    MikroTik hotspot billing · Kenya
                </p>
                <h1 class="mt-5 max-w-3xl text-4xl font-extrabold leading-tight tracking-tight sm:text-5xl lg:text-6xl">Automate M-Pesa payments for your MikroTik Wi-Fi hotspot.</h1>
                <p class="mt-5 max-w-2xl text-base leading-7 text-slate-200 sm:text-lg sm:leading-8">Offer paid public Wi-Fi with package selection, M-Pesa STK Push and router provisioning after payment confirmation. Customer payments settle directly to your M-Pesa account, while locations, routers, packages and session activity stay together in your client portal.</p>
                <div class="mt-8 flex flex-col gap-3 sm:flex-row">
                    <a class="inline-flex min-h-12 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 transition hover:bg-sky-50" href="{{ route('portal.register') }}">Create your account <span aria-hidden="true" class="ml-2">→</span></a>
                    <a class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/25 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Discuss setup on WhatsApp <span aria-hidden="true" class="ml-2">↗</span></a>
                </div>
                <p class="mt-4 text-xs leading-5 text-white/65">Start with a 15-day free trial. No payment card is required.</p>
            </div>

            <div class="grid gap-3 sm:grid-cols-3 lg:grid-cols-1">
                <div class="rounded-2xl border border-white/10 bg-white/[0.06] p-5">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-200">Sales commission</p>
                    <p class="mt-2 text-3xl font-extrabold">0%</p>
                    <p class="mt-1 text-sm leading-6 text-white/70">Monthly platform pricing is based on your router tier, not hotspot turnover.</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.06] p-5">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-200">Monthly plans</p>
                    <p class="mt-2 text-3xl font-extrabold">From KES 250</p>
                    <p class="mt-1 text-sm leading-6 text-white/70">One router, with lower combined rates as you add routers.</p>
                </div>
                <div class="rounded-2xl border border-white/10 bg-white/[0.06] p-5">
                    <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-200">Designed for</p>
                    <p class="mt-2 text-xl font-extrabold">Local Wi-Fi operators</p>
                    <p class="mt-1 text-sm leading-6 text-white/70">MikroTik networks serving customers at venues and public spaces.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-18 lg:px-8" id="how-it-works">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Customer payment flow</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950 sm:text-4xl">From joining Wi-Fi to paid access</h2>
            <p class="mt-4 text-base leading-7 text-slate-600">Give customers a clear self-service path while your connected router handles the access package.</p>
        </div>
        <ol class="mt-8 grid gap-4 md:grid-cols-3">
            <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-sm font-extrabold text-brand-800" aria-hidden="true">01</span>
                <h3 class="mt-4 text-lg font-bold text-brand-950">Choose a Wi-Fi package</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">A guest joins the hotspot, views available time and speed options, and selects a package.</p>
            </li>
            <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-sm font-extrabold text-brand-800" aria-hidden="true">02</span>
                <h3 class="mt-4 text-lg font-bold text-brand-950">Approve the M-Pesa prompt</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">They enter their Kenyan mobile number and approve the STK Push payment. The payment settles directly to your M-Pesa account.</p>
            </li>
            <li class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <span class="flex size-10 items-center justify-center rounded-xl bg-brand-50 text-sm font-extrabold text-brand-800" aria-hidden="true">03</span>
                <h3 class="mt-4 text-lg font-bold text-brand-950">Provision the access</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">After payment confirmation, the system provisions the matching Wi-Fi access on the connected router.</p>
            </li>
        </ol>
    </section>

    <section class="bg-white py-14 sm:py-18">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-[0.8fr_1.2fr] lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Manage your operation</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950 sm:text-4xl">Your routers and Wi-Fi activity in one portal</h2>
                <p class="mt-4 text-base leading-7 text-slate-600">Organize sites, configure packages and review the activity tied to your network. Invite your team to help manage the operation.</p>
                <a class="button-secondary mt-6" href="{{ route('portal.register') }}">Set up a client account <span aria-hidden="true">→</span></a>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <article class="rounded-2xl bg-brand-50 p-5">
                    <h3 class="font-bold text-brand-950">Router provisioning</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Connect MikroTik routers and track their connection and onboarding status.</p>
                </article>
                <article class="rounded-2xl bg-brand-50 p-5">
                    <h3 class="font-bold text-brand-950">Wi-Fi packages</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Set package prices, access duration and speed limits for each location.</p>
                </article>
                <article class="rounded-2xl bg-brand-50 p-5">
                    <h3 class="font-bold text-brand-950">Payment and session activity</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Review customer payments and hotspot sessions from the organization portal.</p>
                </article>
                <article class="rounded-2xl bg-brand-50 p-5">
                    <h3 class="font-bold text-brand-950">Locations and team access</h3>
                    <p class="mt-2 text-sm leading-6 text-slate-600">Keep multiple operating sites organized and invite team members with assigned roles.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-18 lg:px-8" id="pricing">
        <div class="max-w-2xl">
            <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Straightforward monthly rates</p>
            <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950 sm:text-4xl">Keep your hotspot sales. Pay by router tier.</h2>
            <p class="mt-4 text-base leading-7 text-slate-600">There is no percentage taken from hotspot sales. The monthly router plan stays the same whether your customers spend KES 5,000 or KES 100,000.</p>
        </div>

        <div class="mt-8 grid gap-6 lg:grid-cols-[0.9fr_1.1fr]">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <h3 class="border-b border-slate-200 px-5 py-4 font-bold text-brand-950">Router plan per month</h3>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[320px] text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3 font-semibold" scope="col">Connected routers</th>
                                <th class="px-5 py-3 text-right font-semibold" scope="col">Monthly price</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700">
                            <tr><th class="px-5 py-3 font-medium" scope="row">1 router</th><td class="px-5 py-3 text-right font-bold text-brand-950">KES 250</td></tr>
                            <tr><th class="px-5 py-3 font-medium" scope="row">2 routers</th><td class="px-5 py-3 text-right font-bold text-brand-950">KES 400</td></tr>
                            <tr><th class="px-5 py-3 font-medium" scope="row">3 routers</th><td class="px-5 py-3 text-right font-bold text-brand-950">KES 600</td></tr>
                            <tr><th class="px-5 py-3 font-medium" scope="row">4 routers</th><td class="px-5 py-3 text-right font-bold text-brand-950">KES 700</td></tr>
                            <tr><th class="px-5 py-3 font-medium" scope="row">5+ routers</th><td class="px-5 py-3 text-right font-bold text-brand-950">KES 1,000</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="border-t border-slate-100 px-5 py-4 text-sm leading-6 text-slate-600">Five or more routers cost KES 1,000/month total.</p>
            </div>

            <div class="rounded-2xl border border-brand-100 bg-brand-50 p-5 sm:p-7" data-pricing-calculator>
                <h3 class="text-xl font-bold text-brand-950">Estimate your monthly total</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">Choose a router tier and optional customer counts. Hotspot sales do not add a commission.</p>
                <div class="mt-5 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="form-label" for="pricingRouters">Routers</label>
                        <input class="form-control" id="pricingRouters" type="number" min="1" step="1" value="1" inputmode="numeric" data-pricing-routers>
                    </div>
                    <div>
                        <label class="form-label" for="pricingPppoe">PPPoE customers</label>
                        <input class="form-control" id="pricingPppoe" type="number" min="0" step="1" value="0" inputmode="numeric" data-pricing-pppoe>
                    </div>
                    <div>
                        <label class="form-label" for="pricingStaticIps">Static IPs</label>
                        <input class="form-control" id="pricingStaticIps" type="number" min="0" step="1" value="0" inputmode="numeric" data-pricing-static>
                    </div>
                </div>
                <dl class="mt-6 space-y-3 border-t border-brand-100 pt-5 text-sm">
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Router plan</dt><dd class="font-semibold text-brand-950" data-pricing-base>KES 250</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-600">Optional customer services</dt><dd class="font-semibold text-brand-950" data-pricing-addons>KES 0</dd></div>
                    <div class="flex justify-between gap-4 border-t border-brand-100 pt-3 text-base"><dt class="font-bold text-brand-950">Estimated monthly total</dt><dd class="font-extrabold text-brand-950" aria-live="polite" data-pricing-total>KES 250</dd></div>
                </dl>
                <p class="mt-4 text-xs leading-5 text-slate-500">PPPoE: KES 15 per customer/month · Static IP: KES 25 each/month · Optional SMS from KES 0.75/message, billed by usage. One-time installation is not included.</p>
            </div>
        </div>

        <div class="mt-5 grid gap-4 sm:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="font-bold text-brand-950">Optional installation support</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600"><strong class="text-brand-950">KES 1,000 one time.</strong> We can help configure the router, prepare hotspot access, connect payment settings and test the customer flow. You can also set it up yourself.</p>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-white p-5">
                <h3 class="font-bold text-brand-950">What you need to get started</h3>
                <p class="mt-2 text-sm leading-6 text-slate-600">A compatible MikroTik router, an internet connection and M-Pesa Daraja merchant configuration for the deployment. Router and payment setup requirements are confirmed during onboarding.</p>
            </article>
        </div>
    </section>

    <section class="bg-white py-14 sm:py-18">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Common questions</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight text-brand-950 sm:text-4xl">Before you launch your hotspot</h2>
            </div>
            <div class="divide-y divide-slate-200">
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Is there a commission on Wi-Fi sales?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">No sales percentage is included in the monthly router plan. Hotspot sales commission is 0%.</p>
                </details>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Where do customer M-Pesa payments go?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">Customer payments settle directly to your configured M-Pesa merchant account. SwordTech does not take a percentage of hotspot sales.</p>
                </details>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Which equipment is supported?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">The hotspot workflow is designed around MikroTik RouterOS. We confirm router model, network layout and connection mode before setup.</p>
                </details>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Can I manage more than one location?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">Yes. The client portal organizes locations, routers and Wi-Fi packages under your organization, with team access for day-to-day management.</p>
                </details>
                <details class="group py-4">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold text-brand-950"><span>Can you help me configure the router?</span><span class="text-brand-700 transition group-open:rotate-45" aria-hidden="true">+</span></summary>
                    <p class="mt-3 pr-7 text-sm leading-6 text-slate-600">Optional setup assistance is available for KES 1,000 one time. Contact us with your router model and location to confirm the scope.</p>
                </details>
            </div>
        </div>
    </section>

    <section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 sm:py-18 lg:px-8" id="contact">
        <div class="rounded-3xl bg-brand-950 p-7 text-white sm:p-10 lg:flex lg:items-center lg:justify-between lg:gap-10 lg:p-12">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-sky-200">Ready to plan your hotspot?</p>
                <h2 class="mt-3 text-3xl font-extrabold tracking-tight sm:text-4xl">Start with your router, site and customer plan.</h2>
                <p class="mt-4 text-sm leading-6 text-white/70">Create an account to organize your network, or message SwordTech to discuss installation and payment setup.</p>
            </div>
            <div class="mt-7 flex shrink-0 flex-col gap-3 sm:flex-row lg:mt-0 lg:flex-col">
                <a class="inline-flex min-h-12 items-center justify-center rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 transition hover:bg-sky-50" href="{{ route('portal.register') }}">Create client account</a>
                <a class="inline-flex min-h-12 items-center justify-center rounded-xl border border-white/25 px-5 py-3 text-sm font-semibold text-white transition hover:bg-white/10" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Talk to SwordTech <span aria-hidden="true" class="ml-2">↗</span></a>
            </div>
        </div>
    </section>
@endsection
