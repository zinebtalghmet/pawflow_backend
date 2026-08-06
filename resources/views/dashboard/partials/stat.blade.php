@props(['label', 'value', 'accent' => 'gray', 'href' => null])

@php
    $ring = match ($accent) {
        'red' => 'border-red-200 bg-red-50',
        'orange' => 'border-orange-200 bg-orange-50',
        'green' => 'border-emerald-200 bg-emerald-50',
        'indigo' => 'border-indigo-200 bg-indigo-50',
        default => 'border-gray-200 bg-white',
    };

    $tone = match ($accent) {
        'red' => 'text-red-700',
        'orange' => 'text-orange-700',
        'green' => 'text-emerald-700',
        'indigo' => 'text-indigo-700',
        default => 'text-gray-900',
    };
@endphp

<{{ $href ? 'a' : 'div' }}
    @if ($href) href="{{ $href }}" @endif
    class="block rounded-lg border p-5 shadow-sm {{ $ring }} {{ $href ? 'transition hover:shadow-md' : '' }}">
    <p class="text-sm font-medium text-gray-600">{{ $label }}</p>
    <p class="mt-1 text-3xl font-semibold {{ $tone }}">{{ $value }}</p>
</{{ $href ? 'a' : 'div' }}>
