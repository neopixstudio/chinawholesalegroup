@props(['icon' => 'Inbox', 'message' => 'Nothing here yet.'])

<div class="flex flex-col items-center justify-center py-16 text-gray-400 text-center">
    <x-shop.icon :name="$icon" :size="48" class="text-gray-200 mb-2 stroke-1" />
    <p class="text-sm font-medium">{{ $message }}</p>
    {{ $slot }}
</div>
