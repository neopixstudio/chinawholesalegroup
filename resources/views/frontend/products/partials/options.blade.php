{{-- Extra choices (gift wrap, engraving…). Their prices are added to the unit price. --}}
@if ($product->options->isNotEmpty())
    @php
        $priceLabel = fn ($value) => (float) ($value['price'] ?? 0) > 0
            ? ' (+' . (($value['price_type'] ?? 'fixed') === 'percent' ? rtrim(rtrim(number_format((float) $value['price'], 2), '0'), '.') . '%' : \App\Support\Money::format($value['price'])) . ')'
            : '';
    @endphp
    <div class="flex flex-col gap-3 mb-4">
        @foreach ($product->options as $option)
            @php $values = collect($option->values ?? []); @endphp
            <div>
                <p class="text-sm text-gray-800 mb-1.5 font-medium">
                    {{ $option->name }}@if ($option->is_required)<span class="text-red-500"> *</span>@endif
                    @if (in_array($option->type, ['text', 'textarea']) && $values->isNotEmpty())<span class="text-xs text-gray-500">{{ $priceLabel($values->first()) }}</span>@endif
                </p>
                @switch($option->type)
                    @case('text')
                        <input type="text" maxlength="255" x-model="optionValues[{{ $option->id }}]" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:border-teal-500 outline-none" />
                        @break
                    @case('textarea')
                        <textarea rows="2" maxlength="255" x-model="optionValues[{{ $option->id }}]" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg focus:border-teal-500 outline-none"></textarea>
                        @break
                    @case('select')
                        <select x-model="optionValues[{{ $option->id }}]" class="w-full px-3 py-2 text-sm border border-gray-200 rounded-lg bg-white focus:border-teal-500 outline-none">
                            <option value="">{{ $option->is_required ? 'Choose…' : 'None' }}</option>
                            @foreach ($values as $value)
                                <option value="{{ $value['label'] }}">{{ $value['label'] }}{{ $priceLabel($value) }}</option>
                            @endforeach
                        </select>
                        @break
                    @default
                        <div class="flex flex-wrap gap-2">
                            @foreach ($values as $value)
                                <label class="flex items-center gap-1.5 px-2.5 py-1.5 text-xs rounded border border-gray-200 bg-white cursor-pointer has-[:checked]:border-teal-500 has-[:checked]:bg-teal-50">
                                    @if ($option->type === 'checkbox')
                                        <input type="checkbox" value="{{ $value['label'] }}" x-model="optionValues[{{ $option->id }}]" class="text-teal-600 rounded" />
                                    @else
                                        <input type="radio" name="option-{{ $option->id }}" value="{{ $value['label'] }}" x-model="optionValues[{{ $option->id }}]" class="text-teal-600" />
                                    @endif
                                    {{ $value['label'] }}<span class="text-gray-500">{{ $priceLabel($value) }}</span>
                                </label>
                            @endforeach
                        </div>
                @endswitch
                @error('options.' . $option->id) <p class="text-xs text-red-500 mt-1">{{ $message }}</p> @enderror
            </div>
        @endforeach
    </div>
@endif
