{{-- Status filter links. Filters are key => label; the active key comes from ?filter=. --}}
@props(['filters', 'active' => null])

@php($active ??= request('filter', array_key_first($filters)))

<div {{ $attributes->merge(['class' => 'flex items-center gap-2 overflow-x-auto scrollbar-hide pb-1 md:pb-0']) }}>
    @foreach ($filters as $key => $label)
        <a
            href="{{ request()->fullUrlWithQuery(['filter' => $key === array_key_first($filters) ? null : $key, 'page' => null]) }}"
            @class([
                'px-4 py-1.5 rounded-lg text-sm font-bold transition whitespace-nowrap',
                'bg-teal-700 text-white shadow-sm' => (string) $key === (string) $active,
                'bg-gray-100 text-gray-700 hover:bg-gray-200' => (string) $key !== (string) $active,
            ])
        >{{ $label }}</a>
    @endforeach
    {{ $slot }}
</div>
