@props(['active'])

@php
    // Onglet actif en pastille lavande plutôt qu'en soulignement : cohérent
    // avec les boutons pilule du reste de l'interface.
    $classes = ($active ?? false)
        ? 'inline-flex items-center gap-1.5 rounded-full bg-brand-50 px-4 py-2 text-sm font-semibold text-brand-700 transition duration-150 ease-in-out focus:outline-none'
        : 'inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-sm font-medium text-gray-500 transition duration-150 ease-in-out hover:bg-lilac-100 hover:text-brand-700 focus:outline-none';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
