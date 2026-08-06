@props(['active'])

@php
    $classes = ($active ?? false)
        ? 'mx-3 block rounded-xl bg-brand-50 px-4 py-2.5 text-start text-base font-semibold text-brand-700 transition duration-150 ease-in-out focus:outline-none'
        : 'mx-3 block rounded-xl px-4 py-2.5 text-start text-base font-medium text-gray-600 transition duration-150 ease-in-out hover:bg-lilac-100 hover:text-brand-700 focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
