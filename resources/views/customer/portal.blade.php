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
<body class="min-h-screen">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-4 sm:px-6 lg:px-8">
            @include('partials.brand', ['href' => route('customer.portal')])
        </div>
    </header>

    <main>
        <section class="bg-brand-950 px-4 py-12 text-center text-white sm:px-6 sm:py-16">
            <p class="text-xs font-bold uppercase tracking-[0.2em] text-white/70">SwordTech connectivity</p>
            <h1 class="mx-auto mt-3 max-w-3xl text-3xl font-bold tracking-tight sm:text-4xl">Reliable internet, made simple.</h1>
            <p class="mx-auto mt-3 max-w-xl text-sm leading-6 text-white/75 sm:text-base">Choose a Wi-Fi package for your location and get connected in just a few steps.</p>
        </section>

        <div class="mx-auto flex max-w-7xl flex-col gap-10 px-4 py-8 sm:px-6 sm:py-12 lg:px-8">
            @if($packages->isEmpty())
                <section class="rounded-2xl border border-slate-200 bg-white px-5 py-12 text-center shadow-sm">
                    <h2 class="text-lg font-bold text-brand-950">No packages available right now</h2>
                    <p class="mt-2 text-sm text-slate-600">Please check again later or contact your local service provider.</p>
                </section>
            @else
                <section aria-labelledby="packages-heading">
                    <div class="mb-5">
                        <h2 class="text-xl font-bold text-brand-950" id="packages-heading">Choose your package</h2>
                        <p class="mt-1 text-sm text-slate-600">Select a plan to continue to secure M-Pesa payment.</p>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach($packages as $package)
                            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-brand-700 hover:shadow-md sm:p-6">
                                <div class="flex-1">
                                    <p class="text-xs font-bold uppercase tracking-wider text-brand-700">{{ $package->location->name }}</p>
                                    <h3 class="mt-2 text-lg font-bold text-brand-950">{{ $package->name }}</h3>
                                    @if($package->description)
                                        <p class="mt-2 text-sm leading-6 text-slate-600">{{ $package->description }}</p>
                                    @endif
                                    <p class="mt-5 text-3xl font-bold tracking-tight text-brand-950">
                                        <span class="mr-1 text-sm font-semibold text-slate-500">KSh</span>{{ number_format($package->price, 0) }}
                                    </p>
                                    <dl class="mt-5 grid gap-3 border-t border-slate-100 pt-4 text-sm">
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">Validity</dt>
                                            <dd class="font-semibold text-slate-800">{{ $package->validity_minutes }} minutes</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">Download</dt>
                                            <dd class="font-semibold text-slate-800">{{ $package->download_speed }} Mbps</dd>
                                        </div>
                                        <div class="flex items-center justify-between gap-4">
                                            <dt class="text-slate-500">Upload</dt>
                                            <dd class="font-semibold text-slate-800">{{ $package->upload_speed }} Mbps</dd>
                                        </div>
                                    </dl>
                                </div>
                                <button class="button-primary mt-6 w-full" type="button" onclick="selectPackage({{ $package->id }}, @js($package->name), @js(number_format($package->price, 2)))">
                                    Select package
                                </button>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            <section class="hidden mx-auto w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-5 shadow-lg shadow-brand-950/5 sm:p-7" id="paymentPanel" aria-labelledby="payment-heading">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Secure checkout</p>
                <h2 class="mt-2 text-xl font-bold text-brand-950" id="payment-heading">Complete your purchase</h2>
                <p class="mt-2 text-sm text-slate-600" id="selectedPackage"></p>

                <form class="mt-6 flex flex-col gap-4" id="paymentForm">
                    <div>
                        <label class="form-label" for="phone">M-Pesa phone number</label>
                        <input class="form-control" type="tel" id="phone" name="phone_number" placeholder="0712 345 678" autocomplete="tel" inputmode="tel" required maxlength="13">
                        <p class="form-hint">Enter the phone number that should receive the M-Pesa payment prompt.</p>
                    </div>
                    <input type="hidden" id="packageId" name="package_id">
                    <input type="hidden" id="deviceMac" name="device_mac" value="{{ $deviceMac ?? '' }}">
                    <button class="button-primary w-full" type="submit" id="payButton">Pay with M-Pesa</button>
                </form>

                <div class="hidden mt-4 rounded-xl border px-4 py-3 text-sm leading-6" id="paymentMessage" role="status" aria-live="polite"></div>
            </section>

            <section class="mx-auto w-full max-w-xl rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7" aria-labelledby="reconnect-heading">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Already paid?</p>
                <h2 class="mt-2 text-lg font-bold text-brand-950" id="reconnect-heading">Reconnect your device</h2>
                <p class="mt-1 text-sm text-slate-600">Enter the M-Pesa phone number or receipt code from your active package to get back online without paying again.</p>

                <form class="mt-4 flex flex-col gap-3 sm:flex-row" id="reconnectForm">
                    <input class="form-control flex-1" type="text" id="reconnectIdentifier" name="identifier" placeholder="0712 345 678 or ULN5G7T9YG" required maxlength="50">
                    <button class="button-secondary shrink-0" type="submit" id="reconnectButton">Reconnect</button>
                </form>

                <div class="hidden mt-4 rounded-xl border px-4 py-3 text-sm leading-6" id="reconnectMessage" role="status" aria-live="polite"></div>
            </section>
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white px-4 py-6 text-center text-xs text-slate-500">
        SwordTech · Infrastructure Solutions Experts · Kenya
    </footer>

    <script>
        let paymentPolling = null;

        const messageStyles = {
            pending: 'border-brand-100 bg-brand-50 text-brand-900',
            success: 'border-brand-100 bg-brand-50 text-brand-900',
            error: 'border-red-200 bg-red-50 text-red-800'
        };

        function showPaymentMessage(message, status) {
            message.className = 'mt-4 rounded-xl border px-4 py-3 text-sm leading-6 ' + messageStyles[status];
        }

        function selectPackage(id, name, price) {
            document.getElementById('packageId').value = id;
            document.getElementById('selectedPackage').textContent = name + ' — KSh ' + price;

            const paymentPanel = document.getElementById('paymentPanel');
            paymentPanel.classList.remove('hidden');

            const message = document.getElementById('paymentMessage');
            message.className = 'hidden mt-4 rounded-xl border px-4 py-3 text-sm leading-6';

            paymentPanel.scrollIntoView({ behavior: 'smooth', block: 'center' });
            document.getElementById('phone').focus({ preventScroll: true });
        }

        function submitHotspotLogin(session, hotspotLoginUrl, redirectAfterLoginUrl) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = hotspotLoginUrl;

            const fields = {
                username: session.username,
                password: session.password,
            };

            fields.dst = redirectAfterLoginUrl || 'https://www.google.com';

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
                const response = await fetch(
                    '/payments/status/' + encodeURIComponent(reference),
                    {
                        headers: {
                            'Accept': 'application/json'
                        }
                    }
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
                        message.textContent = 'Payment confirmed and your Wi-Fi access is active! Open the Wi-Fi sign-in popup or use "Reconnect" below if prompted.';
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
            button.textContent = 'Processing...';
            showPaymentMessage(message, 'pending');
            message.textContent = 'Sending payment request...';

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
            const identifier = document.getElementById('reconnectIdentifier').value.trim();

            button.disabled = true;
            button.textContent = 'Checking...';
            showPaymentMessage(message, 'pending');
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
                    throw new Error(result.message || 'No active session found.');
                }

                message.textContent = result.message;
                showPaymentMessage(message, 'success');

                const hotspotLoginUrl = @js($hotspotLoginUrl);
                const redirectAfterLoginUrl = @js($redirectAfterLoginUrl);

                if (hotspotLoginUrl) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = hotspotLoginUrl;

                    const fields = {
                        username: result.wifi_session.username,
                        password: result.wifi_session.password,
                    };

                    fields.dst = redirectAfterLoginUrl || 'https://www.google.com';

                    Object.entries(fields).forEach(([key, value]) => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = key;
                        input.value = value;
                        form.appendChild(input);
                    });

                    document.body.appendChild(form);
                    form.submit();
                } else {
                    message.textContent = 'Active session found! Please connect from the Wi-Fi captive portal popup to complete login automatically.';
                }
            } catch (error) {
                message.textContent = error.message;
                showPaymentMessage(message, 'error');
            } finally {
                button.disabled = false;
                button.textContent = 'Reconnect';
            }
        });
    </script>
</body>
</html>
