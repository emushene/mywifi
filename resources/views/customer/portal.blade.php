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
                    <form class="flex w-full flex-col gap-2 sm:w-auto sm:min-w-[340px] sm:flex-row sm:items-center" id="reconnectForm">
                        <input
                            class="min-h-11 w-full min-w-0 rounded-xl border border-white/20 bg-white px-3 py-2 text-base text-slate-950 placeholder:text-slate-400 focus:border-brand-100 focus:outline-none focus:ring-2 focus:ring-white/30 sm:min-h-10 sm:flex-1 sm:text-sm"
                            type="text"
                            id="reconnectIdentifier"
                            name="identifier"
                            placeholder="Already paid? Phone or receipt"
                            autocapitalize="characters"
                            enterkeyhint="done"
                            required
                            maxlength="50"
                        >
                        <button
                            class="inline-flex min-h-11 w-full shrink-0 items-center justify-center rounded-xl border border-white/30 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/20 disabled:opacity-60 sm:min-h-10 sm:w-auto"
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
            @if(! empty($expiredNotice))
                <div class="mb-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-950" id="expiredNoticeBanner" role="status">
                    {{ $expiredNotice }}
                </div>
            @elseif(request()->boolean('connected'))
                <div class="mb-4 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-900" id="connectedNoticeBanner" role="status">
                    You are connected to Wi-Fi! <span id="sessionCountdown"></span>
                </div>
            @endif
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
                        enterkeyhint="send"
                        required
                        maxlength="20"
                    >
                </div>
                <input type="hidden" id="packageId" name="package_id">
                <input type="hidden" id="routerId" name="router_id" value="{{ $routerId ?? '' }}">
                <input type="hidden" id="deviceMac" name="device_mac" value="{{ $deviceMac ?? '' }}">
                <button class="button-primary w-full" type="submit" id="payButton">Pay with M-Pesa</button>
            </form>

            <div class="hidden mt-3 rounded-xl border px-3.5 py-2.5 text-sm leading-6" id="paymentMessage">
                <p id="paymentStatusText" role="status" aria-live="polite"></p>
                <div class="mt-2 empty:hidden" id="paymentActions"></div>
            </div>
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
        let activePaymentReference = null;
        let pollAttempts = 0;
        let lastTriggerButton = null;
        const MAX_POLL_ATTEMPTS = 45;
        const PENDING_STORAGE_KEY = 'mywifi_pending_payment';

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

        function setPaymentFeedback(text, status) {
            const box = document.getElementById('paymentMessage');
            const textEl = document.getElementById('paymentStatusText');
            textEl.textContent = text;
            box.className = 'mt-3 rounded-xl border px-3.5 py-2.5 text-sm leading-6 ' + messageStyles[status];
        }

        function clearPaymentActions() {
            document.getElementById('paymentActions').innerHTML = '';
        }

        function stopPaymentPolling() {
            if (paymentPolling) {
                clearInterval(paymentPolling);
                paymentPolling = null;
            }
        }

        function savePendingPayment(reference, packageLabel) {
            try {
                sessionStorage.setItem(PENDING_STORAGE_KEY, JSON.stringify({
                    reference: reference,
                    packageLabel: packageLabel,
                    deviceMac: document.getElementById('deviceMac').value || '',
                    savedAt: Date.now()
                }));
            } catch (e) {}
        }

        function clearPendingPayment() {
            try {
                sessionStorage.removeItem(PENDING_STORAGE_KEY);
            } catch (e) {}
        }

        function showReconnectMessage(message, status) {
            message.className = 'mt-3 rounded-xl border px-3 py-2 text-xs leading-5 sm:text-sm ' + bannerStyles[status];
        }

        function selectPackage(id, name, price) {
            lastTriggerButton = document.activeElement instanceof HTMLElement ? document.activeElement : null;
            document.getElementById('packageId').value = id;
            document.getElementById('selectedPackage').textContent = name + ' — KSh ' + price;

            const box = document.getElementById('paymentMessage');
            box.className = 'hidden mt-3 rounded-xl border px-3.5 py-2.5 text-sm leading-6';
            document.getElementById('paymentStatusText').textContent = '';
            clearPaymentActions();

            const modal = document.getElementById('paymentModal');
            modal.classList.remove('hidden');

            setTimeout(function () {
                document.getElementById('phone').focus();
            }, 50);
        }

        function closePaymentModal() {
            stopPaymentPolling();
            document.getElementById('paymentModal').classList.add('hidden');
            if (lastTriggerButton) {
                lastTriggerButton.focus();
                lastTriggerButton = null;
            }
        }

        document.getElementById('paymentModal').addEventListener('click', function (event) {
            if (event.target === this) {
                closePaymentModal();
            }
        });

        document.addEventListener('keydown', function (event) {
            const modal = document.getElementById('paymentModal');
            if (modal.classList.contains('hidden')) {
                return;
            }

            if (event.key === 'Escape') {
                closePaymentModal();
                return;
            }

            if (event.key === 'Tab') {
                const focusables = modal.querySelectorAll('button:not([disabled]), input:not([type="hidden"]):not([disabled])');
                if (focusables.length === 0) {
                    return;
                }
                const first = focusables[0];
                const last = focusables[focusables.length - 1];
                if (event.shiftKey && document.activeElement === first) {
                    event.preventDefault();
                    last.focus();
                } else if (!event.shiftKey && document.activeElement === last) {
                    event.preventDefault();
                    first.focus();
                }
            }
        });

        function submitHotspotLogin(session, hotspotLoginUrl, redirectAfterLoginUrl) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = hotspotLoginUrl;

            const fallbackSuccessUrl = window.location.origin + '/wifi?connected=1';

            const fields = {
                username: session.username,
                password: session.password,
                dst: redirectAfterLoginUrl || fallbackSuccessUrl,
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

        function startPolling(reference) {
            stopPaymentPolling();
            activePaymentReference = reference;
            pollAttempts = 0;

            checkPaymentStatus(reference);

            paymentPolling = setInterval(function () {
                if (document.hidden) {
                    return;
                }

                pollAttempts += 1;
                if (pollAttempts >= MAX_POLL_ATTEMPTS) {
                    stopPaymentPolling();
                    setPaymentFeedback('Still waiting for M-Pesa confirmation. If you already entered your PIN, tap Check status again.', 'pending');
                    const actions = document.getElementById('paymentActions');
                    clearPaymentActions();
                    const retryBtn = document.createElement('button');
                    retryBtn.type = 'button';
                    retryBtn.className = 'button-secondary w-full';
                    retryBtn.textContent = 'Check status again';
                    retryBtn.onclick = function () {
                        startPolling(reference);
                    };
                    actions.appendChild(retryBtn);
                    return;
                }

                checkPaymentStatus(reference);
            }, 2000);
        }

        document.addEventListener('visibilitychange', function () {
            if (!document.hidden && activePaymentReference && paymentPolling) {
                checkPaymentStatus(activePaymentReference);
            }
        });

        async function checkPaymentStatus(reference) {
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

                if (result.status === 'paid') {
                    if (result.provisioning_failed) {
                        clearPendingPayment();
                        stopPaymentPolling();
                        clearPaymentActions();
                        setPaymentFeedback(result.message, 'error');
                        return;
                    }

                    if (!result.ready_to_connect || !result.wifi_session) {
                        clearPaymentActions();
                        setPaymentFeedback(result.message, 'pending');
                        return;
                    }

                    clearPendingPayment();
                    stopPaymentPolling();
                    clearPaymentActions();
                    setPaymentFeedback(result.message, 'success');

                    const hotspotLoginUrl = @js($hotspotLoginUrl);
                    const redirectAfterLoginUrl = @js($redirectAfterLoginUrl);

                    if (hotspotLoginUrl) {
                        const actions = document.getElementById('paymentActions');
                        const connectBtn = document.createElement('button');
                        connectBtn.type = 'button';
                        connectBtn.className = 'button-primary w-full';
                        connectBtn.textContent = 'Connect to Wi-Fi now';
                        connectBtn.onclick = function () {
                            submitHotspotLogin(result.wifi_session, hotspotLoginUrl, redirectAfterLoginUrl);
                        };
                        actions.appendChild(connectBtn);

                        submitHotspotLogin(result.wifi_session, hotspotLoginUrl, redirectAfterLoginUrl);
                    } else {
                        setPaymentFeedback('Payment confirmed and your Wi-Fi access is active! Open the Wi-Fi sign-in popup or use Reconnect at the top.', 'success');
                    }

                    return;
                }

                if (result.status === 'failed') {
                    clearPendingPayment();
                    stopPaymentPolling();
                    clearPaymentActions();
                    setPaymentFeedback(result.message, 'error');
                    return;
                }

                setPaymentFeedback(result.message, 'pending');
            } catch (error) {
                console.error(error);
            }
        }

        document.getElementById('paymentForm').addEventListener('submit', async function (event) {
            event.preventDefault();
            stopPaymentPolling();
            clearPaymentActions();

            const button = document.getElementById('payButton');
            const rawPhone = document.getElementById('phone').value.replace(/[\s\-()]+/g, '');

            button.disabled = true;
            button.textContent = 'Sending STK Push...';
            setPaymentFeedback('Sending payment request to your phone...', 'pending');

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
                        router_id: document.getElementById('routerId').value || null,
                        phone_number: rawPhone,
                        device_mac: document.getElementById('deviceMac').value || null
                    })
                });

                const result = await response.json();

                if (!response.ok || !result.payment_reference) {
                    throw new Error(result.message || 'Unable to initiate payment.');
                }

                setPaymentFeedback(result.message, 'pending');
                const reference = result.payment_reference;
                const pkgLabel = document.getElementById('selectedPackage').textContent;
                savePendingPayment(reference, pkgLabel);

                startPolling(reference);
            } catch (error) {
                setPaymentFeedback(error.message, 'error');
            } finally {
                button.disabled = false;
                button.textContent = 'Pay with M-Pesa';
            }
        });

        const activeExpiresAt = @js($activeExpiresAt ?? null);
        const connectedBanner = document.getElementById('connectedNoticeBanner');
        const countdownEl = document.getElementById('sessionCountdown');

        if (connectedBanner && activeExpiresAt) {
            const expiryMs = Date.parse(activeExpiresAt);
            const updateCountdown = function () {
                const remainingSec = Math.floor((expiryMs - Date.now()) / 1000);
                if (remainingSec <= 0) {
                    connectedBanner.className = 'mb-4 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-950';
                    connectedBanner.textContent = 'Connection time expired. Choose a package below to get back online.';
                    return true;
                }
                const hrs = Math.floor(remainingSec / 3600);
                const mins = Math.floor((remainingSec % 3600) / 60);
                const secs = remainingSec % 60;
                if (countdownEl) {
                    countdownEl.textContent = 'Time remaining: ' + String(hrs).padStart(2, '0') + ':' + String(mins).padStart(2, '0') + ':' + String(secs).padStart(2, '0') + '.';
                }
                return false;
            };

            if (!updateCountdown()) {
                const countdownTimer = setInterval(function () {
                    if (updateCountdown()) {
                        clearInterval(countdownTimer);
                    }
                }, 1000);
            }
        }

        try {
            const pendingRaw = sessionStorage.getItem(PENDING_STORAGE_KEY);
            if (pendingRaw) {
                const pending = JSON.parse(pendingRaw);
                if (pending && pending.reference && pending.savedAt && (Date.now() - pending.savedAt) < 15 * 60 * 1000) {
                    if (!document.getElementById('deviceMac').value && pending.deviceMac) {
                        document.getElementById('deviceMac').value = pending.deviceMac;
                    }
                    document.getElementById('selectedPackage').textContent = pending.packageLabel || 'Resuming payment check';
                    document.getElementById('paymentModal').classList.remove('hidden');
                    setPaymentFeedback('Resuming payment status check...', 'pending');
                    startPolling(pending.reference);
                } else {
                    clearPendingPayment();
                }
            }
        } catch (e) {}

        document.getElementById('reconnectForm').addEventListener('submit', async function (event) {
            event.preventDefault();

            const button = document.getElementById('reconnectButton');
            const message = document.getElementById('reconnectMessage');
            const identifier = document.getElementById('reconnectIdentifier').value.trim();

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
                        identifier: identifier,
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
