<a href="{{ $href ?? url('/') }}" class="inline-flex min-w-0 items-center gap-2 sm:gap-3 {{ ($dark ?? false) ? 'text-white' : 'text-brand-950' }}">
    <img class="size-10 shrink-0 rounded-xl bg-white p-1.5 shadow-sm sm:size-12" src="{{ asset('images/swordtech-mark.svg') }}" alt="SwordTech sword and digital globe logo">
    <span class="min-w-0">
        <span class="block text-lg font-extrabold leading-tight tracking-tight sm:text-xl">SwordTech</span>
        <span class="mt-1 hidden text-[11px] font-medium leading-4 sm:block {{ ($dark ?? false) ? 'text-white/75' : 'text-slate-600' }}">Infrastructure Solutions Architects · Nairobi - Kenya</span>
    </span>
</a>
