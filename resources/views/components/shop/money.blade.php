@props(['value', 'base' => false])
<span {{ $attributes }}>{{ \App\Support\Money::format($value, $base) }}</span>
