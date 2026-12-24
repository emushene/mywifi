<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#07162f">
    <title>Wi-Fi Packages | SwordTech Kenya</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-brand-50">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-3 py-3 sm:px-6">
            @include('partials.brand', ['href' => route('customer.portal')])
            <details class="relative shrink-0" data-mobile-menu>
                <summary class="flex min-h-11 cursor-pointer list-none items-center gap-2 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-brand-950 shadow-sm focus-visible:outline-brand-700 [&::-webkit-details-marker]:hidden">
                    <svg aria-hidden="true" class="size-5" fill="none" stroke="currentColor" stroke-linecap="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16"></path>
                    </svg>
                    <span class="sr-only sm:not-sr-only">Menu</span>
                </summary>
                <nav aria-label="More options" class="absolute right-0 top-full z-50 mt-2 flex w-64 max-w-[calc(100vw-1.5rem)] flex-col gap-1 rounded-2xl border border-slate-200 bg-white p-3 text-sm font-semibold text-slate-700 shadow-xl">
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('public.home') }}">SwordTech services</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="{{ route('portal.login') }}">Client portal sign in</a>
                    <a class="rounded-lg px-3 py-3 hover:bg-brand-50 hover:text-brand-800" href="tel:+254180516997">Call support</a>
                </nav>
            </details>
        </div>
    </header>

    <main>
        <section class="bg-brand-950 px-3 py-5 text-white sm:px-6 sm:py-7">
            <div class="mx-auto max-w-5xl">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h1 class="text-xl font-bold tracking-tight sm:text-2xl">Fast Wi-Fi, instant M-Pesa</h1>
                        <p class="mt-0.5 text-xs text-white/75 sm:text-sm">Pick a plan below or reconnect your active session.</p>
                    </div>
                    <form class="flex w-full flex-col gap-2 sm:w-auto sm:min-w-[340px]" id="reconnectForm">
                        <input
                            class="min-h-10 w-full rounded-xl border border-white/20 bg-white px-3 py-2 text-sm text-slate-950 placeholder:text-slate-400 focus:border-brand-100 focus:outline-none focus:ring-2 focus:ring-white/30"
                            type="tel"
                            id="reconnectPhoneNumber"
                            name="phone_number"
                            placeholder="Phone number used to pay"
                            autocomplete="tel"
                            required
                            maxlength="20"
                        >
                        <input
                            class="min-h-10 w-full rounded-xl border border-white/20 bg-white px-3 py-2 text-sm text-slate-950 placeholder:text-slate-400 focus:border-brand-100 focus:outline-none focus:ring-2 focus:ring-white/30"
                            type="text"
                            id="reconnectReceiptNumber"
                            name="mpesa_receipt_number"
                            placeholder="M-Pesa receipt code"
                            autocomplete="off"
                            required
                            maxlength="50"
                        >
                        <button
                            class="inline-flex min-h-10 w-full shrink-0 items-center justify-center rounded-xl border border-white/30 bg-white/10 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-white/20 disabled:opacity-60 sm:text-sm"
                            type="submit"
                            id="reconnectButton"
                        >
                            Reconnect
                        </button>
                    </form>
                </div>
                <div class="hidden mt-3 rounded-xl border px-3 py-2 text-xs leading-5 sm:text-sm" id="reconnectMessage" role="status" aria-live="polite"></div>
            </div>
        </section>

        <div class="mx-auto max-w-5xl px-3 py-4 sm:px-6 sm:py-8" id="packages-section">
            @if($packages->isEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white px-5 py-10 text-center shadow-sm">
                    <h2 class="text-base font-bold text-brand-950 sm:text-lg">No packages available right now</h2>
                    <p class="mt-2 text-sm text-slate-600">Please check again later or contact your local service provider.</p>
                </section>
            @else
                <section aria-labelledby="packages-heading">
                    <div class="mb-3 flex items-baseline justify-between gap-2 sm:mb-4">
                        <h2 class="text-base font-bold text-brand-950 sm:text-lg" id="packages-heading">Choose a package</h2>
                        <p class="text-[11px] text-slate-500 sm:text-xs">Tap any plan to pay</p>
                    </div>
                    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-4">
                        @foreach($packages as $package)
                            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-3 shadow-sm transition hover:border-brand-700 hover:shadow-md sm:p-5">
                                <div class="flex-1">
                                    <p class="truncate text-[10px] font-bold uppercase tracking-wider text-brand-700 sm:text-xs">{{ $package->location->name }}</p>
                                    <h3 class="mt-1 text-sm font-bold leading-snug text-brand-950 sm:text-base">{{ $package->name }}</h3>
                                    <p class="mt-2 text-2xl font-bold tracking-tight text-brand-950 sm:mt-3 sm:text-3xl">
                                        <span class="mr-0.5 text-[11px] font-semibold text-slate-500 sm:text-xs">KSh</span>{{ number_format($package->price, 0) }}
                                    </p>
                                    <dl class="mt-2.5 space-y-1 border-t border-slate-100 pt-2 text-[11px] sm:mt-3 sm:space-y-1.5 sm:pt-3 sm:text-xs">
                                        <div class="flex items-center justify-between gap-1">
                                            <dt class="text-slate-500">Time</dt>
                                            <dd class="font-semibold text-slate-800">{{ $package->formattedValidity() }}</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-1">
                                            <dt class="text-slate-500">Speed</dt>
                                            <dd class="font-semibold text-slate-800">{{ $package->download_speed }}/{{ $package->upload_speed }} Mbps</dd>
                                        </div>
                                    </dl>
                                </div>
                                <button
                                    class="button-primary mt-3 min-h-10 w-full px-3 py-2 text-xs sm:mt-4 sm:min-h-11 sm:text-sm"
                                    type="button"
                                    onclick="selectPackage({{ $package->id }}, @js($package->name), @js(number_format($package->price, 0)))"
                                >
                                    Buy now
                                </button>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </main>

    {{-- Instant Checkout Modal (no scrolling needed) --}}
    <div
        class="hidden fixed inset-0 z-50 flex items-center justify-center bg-brand-950/60 p-4 backdrop-blur-[2px]"
        id="paymentModal"
        role="dialog"
        aria-modal="true"
        aria-labelledby="payment-heading"
    >
        <section class="relative w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl sm:p-6">
            <button
                class="absolute right-3 top-3 inline-flex h-9 w-9 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100 hover:text-slate-900"
                type="button"
                aria-label="Close payment modal"
                onclick="closePaymentModal()"
            >
                <span aria-hidden="true" class="text-xl leading-none">&times;</span>
            </button>

            <p class="text-[11px] font-bold uppercase tracking-[0.18em] text-brand-700">M-Pesa checkout</p>
            <h2 class="mt-1 text-lg font-bold text-brand-950" id="payment-heading">Complete payment</h2>
            <p class="mt-1 text-sm font-semibold text-slate-700" id="selectedPackage"></p>

            <form class="mt-4 flex flex-col gap-3" id="paymentForm">
                <div>
                    <label class="form-label mb-1 text-xs sm:text-sm" for="phone">M-Pesa phone number</label>
                    <input
                        class="form-control min-h-12 text-base"
                        type="tel"
                        id="phone"
                        name="phone_number"
                        placeholder="0712 345 678"
                        autocomplete="tel"
                        inputmode="tel"
                        required
                        maxlength="13"
                    >
                </div>
                <input type="hidden" id="packageId" name="package_id">
                <input type="hidden" id="deviceMac" name="device_mac" value="{{ $deviceMac ?? '' }}">
                <button class="button-primary w-full" type="submit" id="payButton">Pay with M-Pesa</button>
            </form>

            <div class="hidden mt-3 rounded-xl border px-3.5 py-2.5 text-sm leading-6" id="paymentMessage" role="status" aria-live="polite"></div>
        </section>
    </div>

    <footer class="border-t border-slate-200 bg-white px-4 py-4 text-center text-xs text-slate-500">
        <p class="font-medium text-slate-700">SwordTech · Infrastructure Solutions Architects · Nairobi - Kenya</p>
        <div class="mt-1.5 flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
            <a class="font-medium text-brand-800 hover:underline" href="tel:+254180516997">+254 180516997</a>
            <span aria-hidden="true">·</span>
            <a class="font-medium text-brand-800 hover:underline" href="mailto:e.mushene@gmail.com">e.mushene@gmail.com</a>
        </div>
    </footer>

    <script>
        let paymentPolling = null;

        const messageStyles = {
            pending: 'border-brand-100 bg-brand-50 text-brand-900',
            success: 'border-emerald-200 bg-emerald-50 text-emerald-900',
            error: 'border-red-200 bg-red-50 text-red-800'
        };

        const bannerStyles = {
            pending: 'border-white/25 bg-white/10 text-white',
            success: 'border-emerald-300/60 bg-emerald-500/20 text-emerald-50',
            error: 'border-amber-300/60 bg-amber-500/20 text-amber-50'
        };

        function showPaymentMessage(message, status) {
            message.className = 'mt-3 rounded-xl border px-3.5 py-2.5 text-sm leading-6 ' + messageStyles[status];
        }

        function showReconnectMessage(message, status) {
            message.className = 'mt-3 rounded-xl border px-3 py-2 text-xs leading-5 sm:text-sm ' + bannerStyles[status];
        }

        function selectPackage(id, name, price) {
            document.getElementById('packageId').value = id;
            document.getElementById('selectedPackage').textContent = name + ' — KSh ' + price;

            const message = document.getElementById('paymentMessage');
            message.className = 'hidden mt-3 rounded-xl border px-3.5 py-2.5 text-sm leading-6';

            const modal = document.getElementById('paymentModal');
            modal.classList.remove('hidden');

            setTimeout(function () {
                document.getElementById('phone').focus();
            }, 50);
        }

        function closePaymentModal() {
            document.getElementById('paymentModal').classList.add('hidden');
        }

        document.getElementById('paymentModal').addEventListener('click', function (event) {
            if (event.target === this) {
                closePaymentModal();
            }
        });

        function submitHotspotLogin(session, hotspotLoginUrl, redirectAfterLoginUrl) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = hotspotLoginUrl;

            const fields = {
                username: session.username,
                password: session.password,
                dst: redirectAfterLoginUrl || 'https://www.google.com',
            };

            Object.entries(fields).forEach(([key, value]) => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = value;
                form.appendChild(input);
            });

            document.body.appendChild(form);
            form.submit();
        }

        async function checkPaymentStatus(reference) {
            const message = document.getElementById('paymentMessage');

            try {
                const deviceMac = document.getElementById('deviceMac').value;
                const statusUrl = '/payments/status/' + encodeURIComponent(reference)
                    + (deviceMac ? '?device_mac=' + encodeURIComponent(deviceMac) : '');
                const response = await fetch(
                    statusUrl,
                    { headers: { 'Accept': 'application/json' } }
                );

                if (!response.ok) {
                    throw new Error('Unable to check payment status.');
                }

                const result = await response.json();
                message.textContent = result.message;

                if (result.status === 'paid') {
                    if (result.provisioning_failed) {
                        showPaymentMessage(message, 'error');
                        clearInterval(paymentPolling);
                        paymentPolling = null;
                        return;
                    }

                    if (!result.ready_to_connect || !result.wifi_session) {
                        showPaymentMessage(message, 'pending');
                        return;
                    }

                    showPaymentMessage(message, 'success');
                    clearInterval(paymentPolling);
                    paymentPolling = null;

                    const hotspotLoginUrl = @js($hotspotLoginUrl);
                    const redirectAfterLoginUrl = @js($redirectAfterLoginUrl);

                    if (hotspotLoginUrl) {
                        const connectBtn = document.createElement('button');
                        connectBtn.type = 'button';
                        connectBtn.className = 'button-primary mt-3 w-full';
                        connectBtn.textContent = 'Connect to Wi-Fi now';
                        connectBtn.onclick = function () {
                            submitHotspotLogin(result.wifi_session, hotspotLoginUrl, redirectAfterLoginUrl);
                        };
                        message.appendChild(document.createElement('br'));
                        message.appendChild(connectBtn);

                        submitHotspotLogin(result.wifi_session, hotspotLoginUrl, redirectAfterLoginUrl);
                    } else {
                        message.textContent = 'Payment confirmed and your Wi-Fi access is active! Open the Wi-Fi sign-in popup or use Reconnect at the top.';
                    }

                    return;
                }

                if (result.status === 'failed') {
                    showPaymentMessage(message, 'error');
                    clearInterval(paymentPolling);
                    paymentPolling = null;
                    return;
                }

                showPaymentMessage(message, 'pending');
            } catch (error) {
                console.error(error);
            }
        }

        document.getElementById('paymentForm').addEventListener('submit', async function (event) {
            event.preventDefault();

            if (paymentPolling) {
                clearInterval(paymentPolling);
                paymentPolling = null;
            }

            const button = document.getElementById('payButton');
            const message = document.getElementById('paymentMessage');

            button.disabled = true;
            button.textContent = 'Sending STK Push...';
            showPaymentMessage(message, 'pending');
            message.textContent = 'Sending payment request to your phone...';

            try {
                const response = await fetch('{{ route("payments.stk-push") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        package_id: document.getElementById('packageId').value,
                        phone_number: document.getElementById('phone').value,
                        device_mac: document.getElementById('deviceMac').value || null
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.payment_reference) {
                    throw new Error(result.message || 'Unable to initiate payment.');
                }

                message.textContent = result.message;
                const reference = result.payment_reference;

                await checkPaymentStatus(reference);

                paymentPolling = setInterval(function () {
                    checkPaymentStatus(reference);
                }, 2000);
            } catch (error) {
                message.textContent = error.message;
                showPaymentMessage(message, 'error');
            } finally {
                button.disabled = false;
                button.textContent = 'Pay with M-Pesa';
            }
        });

        document.getElementById('reconnectForm').addEventListener('submit', async function (event) {
            event.preventDefault();

            const button = document.getElementById('reconnectButton');
            const message = document.getElementById('reconnectMessage');
            const phoneNumber = document.getElementById('reconnectPhoneNumber').value.trim();
            const receiptNumber = document.getElementById('reconnectReceiptNumber').value.trim();

            button.disabled = true;
            button.textContent = 'Checking...';
            showReconnectMessage(message, 'pending');
            message.textContent = 'Looking up your active Wi-Fi session...';

            try {
                const response = await fetch('{{ route("payments.reconnect") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                    },
                    body: JSON.stringify({
                        phone_number: phoneNumber,
                        mpesa_receipt_number: receiptNumber,
                        device_mac: document.getElementById('deviceMac').value || null
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.wifi_session) {
                    message.textContent = (result.message || 'No active session found.') + ' Please choose a package below.';
                    showReconnectMessage(message, 'error');
                    document.getElementById('packages-section').scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                message.textContent = result.message;
                showReconnectMessage(message, 'success');

                const hotspotLoginUrl = @js($hotspotLoginUrl);
                const redirectAfterLoginUrl = @js($redirectAfterLoginUrl);

                if (hotspotLoginUrl) {
                    submitHotspotLogin(result.wifi_session, hotspotLoginUrl, redirectAfterLoginUrl);
                } else {
                    message.textContent = 'Active session found! Connect from the Wi-Fi sign-in popup to finish logging in.';
                }
            } catch (error) {
                message.textContent = error.message;
                showReconnectMessage(message, 'error');
            } finally {
                button.disabled = false;
                button.textContent = 'Reconnect';
            }
        });
    </script>
</body>
</html>
