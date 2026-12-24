@props(['icon', 'color', 'title', 'heading' => 'h2'])

@php
    // Full class names so Tailwind can detect them.
    $colors = [
        'teal' => 'bg-teal-50 text-teal-600',
        'blue' => 'bg-blue-50 text-blue-600',
        'green' => 'bg-green-50 text-green-600',
        'purple' => 'bg-purple-50 text-purple-600',
        'orange' => 'bg-orange-50 text-orange-600',
    ];
@endphp

<section class="bg-white rounded-2xl p-6 md:p-8 border border-gray-100 shadow-sm flex flex-col md:flex-row gap-6">
    <div @class(['w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0', $colors[$color]])>
        <x-shop.icon :name="$icon" :size="24" />
    </div>
    <div>
        <{{ $heading }} class="text-xl font-bold text-gray-900 mb-3">{{ $title }}</{{ $heading }}>
        <div class="prose prose-sm md:prose-base text-gray-600 leading-relaxed max-w-none">
            {{ $slot }}
        </div>
    </div>
</section>
