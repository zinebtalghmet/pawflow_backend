@props(['label', 'value', 'accent' => 'gray', 'href' => null])

@php
    $ring = match ($accent) {
        'red' => 'bg-red-50 ring-red-100',
        'orange' => 'bg-orange-50 ring-orange-100',
        'green' => 'bg-emerald-50 ring-emerald-100',
        'brand' => 'bg-brand-50 ring-brand-100',
        default => 'bg-white ring-lilac-200',
    };

    $tone = match ($accent) {
        'red' => 'text-red-600',
        'orange' => 'text-orange-600',
        'green' => 'text-emerald-600',
        'brand' => 'text-brand-600',
        default => 'text-gray-900',
    };
@endphp

<{{ $href ? 'a' : 'div' }}
    @if ($href) href="{{ $href }}" @endif
    class="block rounded-card p-5 shadow-soft ring-1 {{ $ring }} {{ $href ? 'transition duration-150 hover:shadow-lift hover:-translate-y-0.5' : '' }}">
    <p class="text-sm font-medium text-gray-500">{{ $label }}</p>
    <p class="mt-1 text-4xl font-extrabold tracking-tight {{ $tone }}">{{ $value }}</p>
</{{ $href ? 'a' : 'div' }}>
