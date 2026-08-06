@php
    /** @var \App\Models\Animal $animal */
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\MedicalRecord> $records */
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Vaccination> $vaccinations */
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Dossier médical') }} &mdash; {{ $animal->name }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ ucfirst($animal->species) }}@if ($animal->breed) · {{ $animal->breed }}@endif
                </p>
            </div>

            <a href="{{ route('animals.show', $animal) }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                {{ __('Retour à la fiche') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('animals.partials.status')

            {{-- Historique des consultations (US-09), du plus récent au plus ancien --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <header>
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Historique des consultations') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __('Observations, diagnostics et traitements enregistrés par le vétérinaire, du plus récent au plus ancien.') }}
                    </p>
                </header>

                @if ($records->isEmpty())
                    <p class="mt-6 text-sm text-gray-500">
                        {{ __('Aucune consultation enregistrée pour cet animal.') }}
                    </p>
                @else
                    <ol class="mt-6 space-y-6">
                        @foreach ($records as $record)
                            <li class="border-l-2 border-brand-200 pl-4 sm:pl-6">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <h4 class="text-sm font-semibold text-gray-900">
                                        {{ $record->consultation_date?->format('d/m/Y') ?? '—' }}
                                    </h4>

                                    <span class="text-xs text-gray-500">
                                        @if ($record->veterinarian)
                                            {{ __('Dr') }} {{ $record->veterinarian->full_name }}
                                        @else
                                            {{ __('Vétérinaire non renseigné') }}
                                        @endif
                                    </span>
                                </div>

                                <dl class="mt-3 space-y-3 text-sm">
                                    @foreach ([
                                        'Observations' => $record->observations,
                                        'Diagnostic' => $record->diagnosis,
                                        'Traitement' => $record->treatment,
                                        'Notes' => $record->notes,
                                    ] as $label => $value)
                                        @if (filled($value))
                                            <div>
                                                <dt class="text-gray-500">{{ __($label) }}</dt>
                                                <dd class="mt-0.5 whitespace-pre-line text-gray-900">{{ $value }}</dd>
                                            </div>
                                        @endif
                                    @endforeach
                                </dl>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </div>

            {{-- Carnet de vaccination (Epic 8, consulté depuis le dossier) --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <header class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Carnet de vaccination') }}</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Vaccins administrés et dates de rappel prévues.') }}
                        </p>
                    </div>

                    @if (Route::has('vaccinations.index'))
                        <a href="{{ route('vaccinations.index', $animal) }}">
                            <x-secondary-button>{{ __('Gérer les vaccins') }}</x-secondary-button>
                        </a>
                    @endif
                </header>

                @if ($vaccinations->isEmpty())
                    <p class="mt-6 text-sm text-gray-500">
                        {{ __('Aucun vaccin enregistré pour cet animal.') }}
                    </p>
                @else
                    <div class="mt-6 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Vaccin') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Date') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Rappel') }}</th>
                                    <th scope="col" class="py-2 font-medium">{{ __('Vétérinaire') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-lilac-200">
                                @foreach ($vaccinations as $vaccination)
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-gray-900">{{ $vaccination->vaccine_name }}</td>
                                        <td class="py-3 pr-4 text-gray-600">{{ $vaccination->vaccination_date?->format('d/m/Y') ?? '—' }}</td>
                                        <td class="py-3 pr-4">
                                            @if ($vaccination->reminder_date)
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $vaccination->reminder_date->isPast() ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700' }}">
                                                    {{ $vaccination->reminder_date->format('d/m/Y') }}
                                                    @if ($vaccination->reminder_date->isPast())
                                                        · {{ __('à jour ?') }}
                                                    @endif
                                                </span>
                                            @else
                                                <span class="text-gray-400">&mdash;</span>
                                            @endif
                                        </td>
                                        <td class="py-3 text-gray-600">
                                            {{ $vaccination->veterinarian?->full_name ?? '—' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
