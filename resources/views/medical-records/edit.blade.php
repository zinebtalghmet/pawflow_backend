@php
    /** @var \App\Models\MedicalRecord $record */
    /** @var \App\Models\Animal|null $animal */
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Modifier le compte rendu') }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $animal?->name ?? __('Animal supprimé') }}
                    · {{ __('Consultation du') }} {{ $record->consultation_date?->format('d/m/Y') ?? '—' }}
                </p>
            </div>

            @if ($animal)
                <a href="{{ route('animals.medical-record', $animal) }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                    {{ __('Retour au dossier médical') }}
                </a>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-3xl">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Corriger la consultation') }}</h3>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Le rendez-vous lié reste clôturé : seule la rédaction du suivi médical est corrigée.') }}
                        </p>
                    </header>

                    @include('medical-records.partials.form', [
                        'record' => $record,
                        'action' => route('medical-records.update', $record),
                        'method' => 'patch',
                        'submit' => __('Enregistrer les modifications'),
                        'cancel' => $animal ? route('animals.medical-record', $animal) : route('dashboard'),
                    ])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
