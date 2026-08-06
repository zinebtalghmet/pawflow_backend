@php
    /** @var \App\Models\Animal $animal */
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ $animal->name }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ ucfirst($animal->species) }}@if ($animal->breed) · {{ $animal->breed }}@endif
                </p>
            </div>

            <a href="{{ route('animals.index') }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                {{ __('Retour à la liste') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @include('animals.partials.status')

            {{-- Fiche d'identité --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <header class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Fiche de l\'animal') }}</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Informations transmises au vétérinaire lors des consultations.') }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <a href="{{ route('animals.medical-record', $animal) }}">
                            <x-secondary-button>{{ __('Dossier médical') }}</x-secondary-button>
                        </a>

                        @can('update', $animal)
                            <a href="{{ route('animals.edit', $animal) }}">
                                <x-primary-button>{{ __('Modifier') }}</x-primary-button>
                            </a>
                        @endcan
                    </div>
                </header>

                <dl class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Espèce') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ ucfirst($animal->species) }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Race') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ $animal->breed ?: '—' }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Sexe') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            @if ($animal->gender === 'male')
                                {{ __('Mâle') }}
                            @elseif ($animal->gender === 'female')
                                {{ __('Femelle') }}
                            @else
                                &mdash;
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Date de naissance') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            {{ $animal->birth_date?->format('d/m/Y') ?? '—' }}
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Âge') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            @isset($animal->age)
                                {{ trans_choice(':count an|:count ans', $animal->age, ['count' => $animal->age]) }}
                            @else
                                &mdash;
                            @endisset
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Poids') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            {{ $animal->weight !== null ? $animal->weight.' kg' : '—' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-3">
                        <dt class="text-sm text-gray-500">{{ __('Propriétaire') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            {{ $animal->user?->full_name ?? '—' }}
                            @if ($animal->user?->phone)
                                <span class="font-normal text-gray-500">· {{ $animal->user->phone }}</span>
                            @endif
                        </dd>
                    </div>

                    <div class="sm:col-span-3">
                        <dt class="text-sm text-gray-500">{{ __('Notes') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-gray-900">
                            {{ $animal->notes ?: __('Aucune note.') }}
                        </dd>
                    </div>
                </dl>

                <div class="mt-6 flex flex-wrap gap-6 border-t border-lilac-200 pt-4 text-sm text-gray-600">
                    <span>{{ trans_choice(':count consultation|:count consultations', $animal->medical_records_count, ['count' => $animal->medical_records_count]) }}</span>
                    <span>{{ trans_choice(':count vaccin enregistré|:count vaccins enregistrés', $animal->vaccinations_count, ['count' => $animal->vaccinations_count]) }}</span>
                </div>
            </div>

            {{-- Derniers rendez-vous (lecture seule, Epic 3) --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <header class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Derniers rendez-vous') }}</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Les cinq demandes les plus récentes pour cet animal.') }}
                        </p>
                    </div>

                    @if (Route::has('appointments.create'))
                        <a href="{{ route('appointments.create') }}">
                            <x-secondary-button>{{ __('Demander un rendez-vous') }}</x-secondary-button>
                        </a>
                    @endif
                </header>

                @if ($appointments->isEmpty())
                    <p class="mt-6 text-sm text-gray-500">{{ __('Aucun rendez-vous pour le moment.') }}</p>
                @else
                    <ul class="mt-6 divide-y divide-lilac-200">
                        @foreach ($appointments as $appointment)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3">
                                <div>
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ $appointment->scheduled_date?->format('d/m/Y') ?? __('Créneau à définir') }}
                                        @if ($appointment->scheduled_time)
                                            <span class="text-gray-500">· {{ substr($appointment->scheduled_time, 0, 5) }}</span>
                                        @endif
                                    </p>
                                    <p class="text-sm text-gray-600">{{ \Illuminate\Support\Str::limit($appointment->reason, 90) }}</p>
                                </div>

                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                    {{ $appointment->status->label() }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @can('delete', $animal)
                <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                    <div class="max-w-3xl">
                        @include('animals.partials.delete-animal-form', ['animal' => $animal])
                    </div>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
