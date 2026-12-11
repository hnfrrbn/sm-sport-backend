@props([
    'href' => url('/beranda'),
    'label' => 'Kembali',
])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'group back-btn-std inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-4 py-2 text-sm font-medium text-slate-700 shadow-none transition-colors hover:border-emerald-300 hover:bg-emerald-50/60 hover:text-emerald-700']) }}>
    <svg class="back-btn-icon w-4 h-4 text-slate-500 group-hover:text-emerald-600 flex-shrink-0 transition-colors"
         viewBox="0 0 24 24"
         fill="none"
         stroke="currentColor"
         stroke-width="2"
         stroke-linecap="round"
         stroke-linejoin="round"
         aria-hidden="true">
        <path d="m12 19-7-7 7-7" />
        <path d="M19 12H5" />
    </svg>
    <span>{{ $label }}</span>
</a>
