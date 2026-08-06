@php
    /**
     * Pastille de statut ou de priorité.
     *
     * Les enums exposent leur couleur via badgeColor() ; la table ci-dessous
     * traduit cette couleur en classes Tailwind écrites en toutes lettres, sans
     * quoi le compilateur ne les retiendrait pas.
     *
     * @var string $label
     * @var string $color
     */
    $palette = [
        'gray' => 'bg-gray-100 text-gray-700 ring-gray-500/20',
        'yellow' => 'bg-yellow-100 text-yellow-800 ring-yellow-600/20',
        'orange' => 'bg-orange-100 text-orange-800 ring-orange-600/20',
        'red' => 'bg-red-100 text-red-800 ring-red-600/20',
        'blue' => 'bg-blue-100 text-blue-800 ring-blue-600/20',
        'green' => 'bg-green-100 text-green-800 ring-green-600/20',
        'indigo' => 'bg-indigo-100 text-indigo-800 ring-indigo-600/20',
    ];
@endphp

<span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset {{ $palette[$color] ?? $palette['gray'] }}">
    {{ $label }}
</span>
