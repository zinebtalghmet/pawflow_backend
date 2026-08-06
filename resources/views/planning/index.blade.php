{{-- US-20 : consulter le planning du jour et de la semaine. --}}
@php
    $params = fn (array $overrides = []) => array_filter(array_merge([
        'view' => $mode,
        'date' => $date->toDateString(),
        'veterinarian_id' => $veterinarianId,
    ], $overrides));
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">{{ __('Planning') }}</h2>
                <p class="mt-1 text-sm text-gray-500">{{ $periodLabel }}</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                {{-- Bascule jour / semaine --}}
                <div class="inline-flex rounded-md shadow-sm">
                    <a href="{{ route('planning.index', $params(['view' => 'day'])) }}"
                       class="px-3 py-2 text-sm font-medium rounded-l-md border border-gray-300 {{ $mode === 'day' ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                        Jour
                    </a>
                    <a href="{{ route('planning.index', $params(['view' => 'week'])) }}"
                       class="px-3 py-2 text-sm font-medium rounded-r-md border border-l-0 border-gray-300 {{ $mode === 'week' ? 'bg-brand-600 text-white border-brand-600' : 'bg-white text-gray-700 hover:bg-gray-50' }}">
                        Semaine
                    </a>
                </div>

                {{-- Navigation temporelle --}}
                <a href="{{ route('planning.index', $params(['date' => $previousDate->toDateString()])) }}"
                   class="px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    &larr; Précédent
                </a>
                <a href="{{ route('planning.index', $params(['date' => now()->toDateString()])) }}"
                   class="px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Aujourd'hui
                </a>
                <a href="{{ route('planning.index', $params(['date' => $nextDate->toDateString()])) }}"
                   class="px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                    Suivant &rarr;
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            {{-- US-21 : les urgences ne doivent pas passer inaperçues. --}}
            @if ($emergencyCount > 0)
                <a href="{{ route('planning.emergencies', array_filter(['veterinarian_id' => $veterinarianId])) }}"
                   class="flex items-center justify-between gap-4 rounded-lg border-2 border-red-500 bg-red-50 p-4 hover:bg-red-100">
                    <div>
                        <p class="font-bold uppercase tracking-wide text-red-700">
                            {{ $emergencyCount }} urgence{{ $emergencyCount > 1 ? 's' : '' }} à traiter
                        </p>
                        <p class="text-sm text-red-700">Ces cas doivent être pris en charge en priorité.</p>
                    </div>
                    <span class="text-sm font-semibold text-red-700">Voir les urgences &rarr;</span>
                </a>
            @endif

            @if ($veterinarians->isNotEmpty())
                <form method="GET" action="{{ route('planning.index') }}"
                      class="flex flex-wrap items-end gap-3 bg-white p-4 shadow-soft rounded-card">
                    <input type="hidden" name="view" value="{{ $mode }}">
                    <input type="hidden" name="date" value="{{ $date->toDateString() }}">

                    <div>
                        <x-input-label for="veterinarian_filter" value="Vétérinaire" />
                        <select id="veterinarian_filter" name="veterinarian_id"
                                class="mt-1 block w-64 border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-md shadow-sm">
                            <option value="">Tout le cabinet</option>
                            @foreach ($veterinarians as $veterinarian)
                                <option value="{{ $veterinarian->id }}" @selected($veterinarianId === $veterinarian->id)>
                                    {{ $veterinarian->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-primary-button>Filtrer</x-primary-button>
                </form>
            @endif

            <div class="grid gap-6 {{ $mode === 'day' ? 'lg:grid-cols-3' : '' }}">
                <div class="{{ $mode === 'day' ? 'lg:col-span-2' : '' }} space-y-6">
                    @foreach ($days as $day)
                        <section class="bg-white shadow-soft rounded-card">
                            <header class="flex items-center justify-between border-b border-lilac-200 px-4 py-3 sm:px-6">
                                <h3 class="font-semibold text-gray-900">
                                    {{ $day['label'] }}
                                    @if ($day['isToday'])
                                        <span class="ms-2 inline-flex items-center rounded-full bg-brand-100 px-2 py-0.5 text-xs font-semibold text-brand-800">
                                            Aujourd'hui
                                        </span>
                                    @endif
                                </h3>
                                <span class="text-sm text-gray-500">
                                    {{ $day['appointments']->count() }} rendez-vous
                                </span>
                            </header>

                            <div class="space-y-3 p-4 sm:p-6">
                                @forelse ($day['appointments'] as $appointment)
                                    @include('planning.partials.appointment-card', [
                                        'appointment' => $appointment,
                                        'freeSlots' => $mode === 'day' ? $freeSlots : [],
                                        'freeSlotsDate' => $date,
                                        'highlight' => $appointment->priority === \App\Enums\Priority::Emergency,
                                    ])
                                @empty
                                    <p class="text-sm text-gray-400">Aucun rendez-vous ce jour-là.</p>
                                @endforelse
                            </div>
                        </section>
                    @endforeach
                </div>

                @if ($mode === 'day')
                    <aside class="space-y-6">
                        <section class="bg-white shadow-soft rounded-card p-4 sm:p-6">
                            <h3 class="font-semibold text-gray-900">Mes horaires ce jour</h3>

                            @forelse ($availabilities as $availability)
                                <p class="mt-2 text-sm text-gray-700">
                                    {{ substr($availability->start_time, 0, 5) }} –
                                    {{ substr($availability->end_time, 0, 5) }}
                                    <span class="text-gray-400">
                                        ({{ $availability->consultation_duration }} min)
                                    </span>
                                </p>
                            @empty
                                <p class="mt-2 text-sm text-gray-400">
                                    Aucun horaire déclaré pour ce jour.
                                </p>
                            @endforelse

                            <a href="{{ route('availabilities.index') }}"
                               class="mt-4 inline-block text-sm font-medium text-brand-600 hover:text-brand-800">
                                Gérer mes disponibilités &rarr;
                            </a>
                        </section>

                        <section class="bg-white shadow-soft rounded-card p-4 sm:p-6">
                            <h3 class="font-semibold text-gray-900">Créneaux libres</h3>

                            @if (empty($freeSlots))
                                <p class="mt-2 text-sm text-gray-400">
                                    Aucun créneau libre sur cette journée.
                                </p>
                            @else
                                <div class="mt-3 flex flex-wrap gap-2">
                                    @foreach ($freeSlots as $slot)
                                        <span class="rounded-md border border-gray-200 bg-gray-50 px-2 py-1 text-xs font-medium text-gray-700">
                                            {{ $slot }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </section>
                    </aside>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
