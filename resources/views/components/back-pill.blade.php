@props([
    'href' => url('/beranda'),
    'label' => 'Kembali ke Jadwal & Booking',
])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'back-pill-btn group inline-flex items-center gap-2 rounded-full border border-slate-200/90 bg-white/90 px-3.5 py-1.5 text-xs font-medium text-slate-600 shadow-xs backdrop-blur-sm transition-all duration-200 hover:border-emerald-300 hover:bg-emerald-50/70 hover:text-emerald-700 hover:shadow-sm active:scale-95']) }}>
    <span class="back-pill-icon flex h-4 w-4 items-center justify-center rounded-full bg-slate-100 text-slate-500 transition-all duration-200 group-hover:-translate-x-0.5 group-hover:bg-emerald-100 group-hover:text-emerald-700">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18" />
        </svg>
    </span>
    <span>{{ $label }}</span>
</a>
