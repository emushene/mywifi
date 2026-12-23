<a href="{{ $href ?? url('/') }}" class="inline-flex min-w-0 items-center gap-3 {{ ($dark ?? false) ? 'text-white' : 'text-brand-950' }}">
    <img class="size-12 shrink-0 rounded-xl bg-white p-1.5 shadow-sm" src="{{ asset('images/swordtech-mark.svg') }}" alt="SwordTech sword and digital globe logo">
    <span class="min-w-0">
        <span class="block text-xl font-extrabold leading-tight tracking-tight">SwordTech</span>
        <span class="mt-1 block text-[11px] font-medium leading-4 {{ ($dark ?? false) ? 'text-white/75' : 'text-slate-600' }}">Infrastructure Solutions Architects · Nairobi - Kenya</span>
    </span>
</a>
