<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#07162f">
    <title>Administrator sign in | SwordTech</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col">
    <header class="bg-brand-950 px-4 py-5 text-white sm:px-6">
        <div class="mx-auto max-w-7xl">
            @include('partials.brand', ['dark' => true, 'href' => route('customer.portal')])
        </div>
    </header>

    <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6">
        <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl shadow-brand-950/5 sm:p-9">
            <div class="mb-8">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-brand-700">Administrator access</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-brand-950">Welcome back</h1>
                <p class="mt-2 text-sm leading-6 text-slate-600">Sign in to manage your SwordTech network.</p>
            </div>

            @if(session('status'))
                <div class="mb-5 rounded-xl border border-slate-200 bg-brand-50 p-4 text-sm font-medium text-brand-900" role="status">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
                    <p class="font-semibold">We couldn’t sign you in.</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form class="flex flex-col gap-5" method="POST" action="{{ route('admin.login.store') }}">
                @csrf
                <div>
                    <label class="form-label" for="email">Email address</label>
                    <input class="form-control" id="email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" inputmode="email" autocapitalize="off" required autofocus>
                    @error('email') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" id="password" type="password" name="password" autocomplete="current-password" required>
                    @error('password') <p class="form-error">{{ $message }}</p> @enderror
                </div>
                <label class="flex min-h-11 items-center gap-3 text-sm text-slate-700">
                    <input class="size-5 rounded border-slate-300 text-brand-900 focus:ring-brand-900" type="checkbox" name="remember" value="1">
                    Remember me on this device
                </label>
                <button class="button-primary mt-1 w-full" type="submit">Sign in securely</button>
            </form>
        </section>
    </main>
    <footer class="px-4 pb-6 text-center text-xs text-slate-500">
        SwordTech · Infrastructure Solutions Architects · Nairobi - Kenya
        <div class="mt-1 flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
            <a class="hover:text-brand-900 hover:underline" href="tel:+254180516997">+254 180516997</a>
            <span aria-hidden="true">·</span>
            <a class="hover:text-brand-900 hover:underline" href="mailto:e.mushene@gmail.com">e.mushene@gmail.com</a>
        </div>
    </footer>
</body>
</html>
