{{--
    Pastille de statut / priorité.
    Attend : $color (valeur de badgeColor()), $label, et $strong (optionnel).

    Les classes sont écrites en toutes lettres : Tailwind ne compile que les
    noms qu'il trouve littéralement dans les fichiers Blade.
--}}
@php
    $palette = [
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-300',
        'red' => 'bg-red-100 text-red-800 ring-red-300',
        'orange' => 'bg-orange-100 text-orange-800 ring-orange-300',
        'yellow' => 'bg-yellow-100 text-yellow-800 ring-yellow-300',
        'blue' => 'bg-blue-100 text-blue-800 ring-blue-300',
        'green' => 'bg-green-100 text-green-800 ring-green-300',
        'indigo' => 'bg-indigo-100 text-indigo-800 ring-indigo-300',
    ];
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $palette[$color] ?? $palette['gray'] }} {{ ($strong ?? false) ? 'uppercase tracking-wide' : '' }}">
    {{ $label }}
</span>
