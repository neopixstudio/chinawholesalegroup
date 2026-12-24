{{-- Flash messages from redirects (cart, wishlist, contact seller, ...) --}}
@php
    $toasts = array_values(array_filter([
        session('success') && ! View::hasSection('inline_flash') ? ['type' => 'success', 'message' => session('success')] : null,
        session('error') ? ['type' => 'error', 'message' => session('error')] : null,
        $errors->has('error') ? ['type' => 'error', 'message' => $errors->first('error')] : null,
        $errors->has('image') ? ['type' => 'error', 'message' => $errors->first('image')] : null, // search by photo
    ]));
@endphp

@if ($toasts)
    <div class="fixed top-20 right-4 z-[200] flex flex-col gap-2 max-w-sm w-[calc(100%-2rem)]" role="status" aria-live="polite">
        @foreach ($toasts as $toast)
            <div
                x-data="{ show: true }"
                x-init="setTimeout(() => show = false, 4000)"
                x-show="show"
                x-transition.opacity.duration.300ms
                @class([
                    'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm font-semibold shadow-lg bg-white',
                    'border-teal-200 text-teal-800' => $toast['type'] === 'success',
                    'border-red-200 text-red-700' => $toast['type'] === 'error',
                ])
            >
                <x-shop.icon :name="$toast['type'] === 'success' ? 'CircleCheck' : 'CircleAlert'" :size="18" class="flex-shrink-0 mt-0.5" />
                <span class="flex-1">{{ $toast['message'] }}</span>
                <button type="button" @click="show = false" class="text-gray-400 hover:text-gray-600" aria-label="Dismiss">
                    <x-shop.icon name="X" :size="16" />
                </button>
            </div>
        @endforeach
    </div>
@endif
