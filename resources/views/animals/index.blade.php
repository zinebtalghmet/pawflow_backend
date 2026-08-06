@php
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Animal> $animals */
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $seesEverything ? __('Animaux du cabinet') : __('Mes animaux') }}
            </h2>

            @can('create', App\Models\Animal::class)
                <a href="{{ route('animals.create') }}">
                    <x-primary-button>{{ __('Ajouter un animal') }}</x-primary-button>
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @include('animals.partials.status')

            @if ($animals->isEmpty())
                <div class="bg-white shadow-soft rounded-card">
                    <div class="p-6 sm:p-8 text-center">
                        <h3 class="text-lg font-medium text-gray-900">
                            {{ $seesEverything ? __('Aucun animal enregistré') : __('Vous n\'avez pas encore d\'animal') }}
                        </h3>

                        <p class="mt-2 text-sm text-gray-600">
                            {{ $seesEverything
                                ? __('Les animaux apparaîtront ici dès que les propriétaires les auront enregistrés.')
                                : __('Enregistrez votre premier animal pour pouvoir demander un rendez-vous et suivre son dossier médical.') }}
                        </p>

                        @can('create', App\Models\Animal::class)
                            <a href="{{ route('animals.create') }}" class="inline-block mt-6">
                                <x-primary-button>{{ __('Ajouter un animal') }}</x-primary-button>
                            </a>
                        @endcan
                    </div>
                </div>
            @else
                <p class="mb-4 text-sm text-gray-600">
                    {{ trans_choice(':count animal enregistré|:count animaux enregistrés', $animals->count(), ['count' => $animals->count()]) }}
                </p>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2 xl:grid-cols-3">
                    @foreach ($animals as $animal)
                        <div class="flex flex-col bg-white shadow-soft rounded-card overflow-hidden">
                            <div class="flex-1 p-6">
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="text-lg font-semibold text-gray-900">
                                            <a href="{{ route('animals.show', $animal) }}" class="hover:underline">
                                                {{ $animal->name }}
                                            </a>
                                        </h3>

                                        <p class="mt-1 text-sm text-gray-600">
                                            {{ ucfirst($animal->species) }}@if ($animal->breed) · {{ $animal->breed }}@endif
                                        </p>
                                    </div>

                                    @if ($animal->gender)
                                        <span class="shrink-0 inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                            {{ $animal->gender === 'male' ? __('Mâle') : __('Femelle') }}
                                        </span>
                                    @endif
                                </div>

                                <dl class="mt-4 grid grid-cols-2 gap-3 text-sm">
                                    <div>
                                        <dt class="text-gray-500">{{ __('Âge') }}</dt>
                                        <dd class="font-medium text-gray-900">
                                            @isset($animal->age)
                                                {{ trans_choice(':count an|:count ans', $animal->age, ['count' => $animal->age]) }}
                                            @else
                                                &mdash;
                                            @endisset
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-gray-500">{{ __('Poids') }}</dt>
                                        <dd class="font-medium text-gray-900">
                                            {{ $animal->weight !== null ? $animal->weight.' kg' : '—' }}
                                        </dd>
                                    </div>

                                    @if ($seesEverything)
                                        <div class="col-span-2">
                                            <dt class="text-gray-500">{{ __('Propriétaire') }}</dt>
                                            <dd class="font-medium text-gray-900">{{ $animal->user?->full_name ?? '—' }}</dd>
                                        </div>
                                    @endif
                                </dl>

                                <p class="mt-4 text-xs text-gray-500">
                                    {{ trans_choice(':count consultation|:count consultations', $animal->medical_records_count, ['count' => $animal->medical_records_count]) }}
                                    ·
                                    {{ trans_choice(':count vaccin|:count vaccins', $animal->vaccinations_count, ['count' => $animal->vaccinations_count]) }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4 border-t border-lilac-200 bg-gray-50 px-6 py-3 text-sm">
                                <a href="{{ route('animals.show', $animal) }}" class="text-brand-600 hover:text-brand-800">
                                    {{ __('Voir la fiche') }}
                                </a>

                                <a href="{{ route('animals.medical-record', $animal) }}" class="text-brand-600 hover:text-brand-800">
                                    {{ __('Dossier médical') }}
                                </a>

                                @can('update', $animal)
                                    <a href="{{ route('animals.edit', $animal) }}" class="text-gray-600 hover:text-gray-900">
                                        {{ __('Modifier') }}
                                    </a>
                                @endcan
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
