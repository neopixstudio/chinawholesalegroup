@props(['columns'])

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-4 md:p-6 min-h-[400px]">
    {{ $slot }}

    <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left border-collapse">
            <thead>
                <tr class="border-b border-gray-200 text-sm text-gray-800 font-bold">
                    @foreach ($columns as $column)
                        <th class="py-4 px-4 whitespace-nowrap">{{ $column }}</th>
                    @endforeach
                </tr>
            </thead>
            <tbody></tbody>
        </table>
    </div>

    <div class="flex flex-col items-center justify-center py-20 text-gray-400">
        <x-shop.icon name="Inbox" :size="48" class="text-gray-200 mb-2 stroke-1" />
        <p class="text-sm font-medium">No data</p>
    </div>
</div>
