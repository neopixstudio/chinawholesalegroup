{{-- Primary action button for the auth screens. --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex h-11 w-full items-center justify-center gap-2 rounded-lg bg-teal-700 px-4 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-800 focus:outline-none focus-visible:ring-4 focus-visible:ring-teal-600/25 disabled:pointer-events-none disabled:opacity-50']) }}>
    {{ $slot }}
</button>
