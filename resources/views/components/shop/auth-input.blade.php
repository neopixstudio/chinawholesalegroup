{{-- Labelled input with validation message for the auth screens. --}}
@props(['name', 'label', 'type' => 'text', 'value' => null])

<div class="grid gap-1.5">
    <label for="{{ $attributes->get('id', $name) }}" class="text-sm font-medium text-gray-700">{{ $label }}</label>
    <input
        id="{{ $attributes->get('id', $name) }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($type !== 'password') value="{{ old($name, $value) }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->except('id')->class([
            'block h-11 w-full rounded-lg border bg-white px-3.5 text-sm text-gray-900 placeholder:text-gray-400 shadow-xs transition focus:outline-none focus:ring-4 autofill:shadow-[inset_0_0_0_1000px_#fff] read-only:bg-gray-50 read-only:text-gray-500',
            'border-gray-300 focus:border-teal-600 focus:ring-teal-600/10' => ! $errors->has($name),
            'border-red-400 focus:border-red-500 focus:ring-red-500/10' => $errors->has($name),
        ]) }}
    />
    @error($name)
        <p class="text-xs font-medium text-red-600">{{ $message }}</p>
    @enderror
</div>
