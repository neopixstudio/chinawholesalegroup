@props(['title', 'backUrl' => '/'])

<div class="flex flex-col md:flex-row items-start md:items-center justify-between mb-4 bg-white p-3 rounded-lg border border-gray-100 shadow-sm gap-4">
    <div class="flex items-center gap-3">
        <a href="{{ $backUrl }}" class="p-1.5 rounded bg-gray-100 hover:bg-gray-200 transition text-gray-600" aria-label="Go back">
            <x-shop.icon name="ArrowLeft" :size="18" />
        </a>
        <h1 class="text-lg font-bold text-gray-800">{{ $title }}</h1>
    </div>

    <div class="flex-1 w-full md:w-auto md:max-w-md flex justify-end">
        {{ $actions ?? '' }}
    </div>
</div>
