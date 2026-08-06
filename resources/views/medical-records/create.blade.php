@php
    /** @var \App\Models\Appointment $appointment */
    /** @var \App\Models\Animal|null $animal */
    $assessment = $appointment->triageAssessment;
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Compte rendu de consultation') }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ $animal?->name ?? __('Animal supprimé') }}
                    @if ($animal?->species) · {{ ucfirst($animal->species) }} @endif
                    @if ($animal?->user) · {{ $animal->user->full_name }} @endif
                </p>
            </div>

            <a href="{{ route('appointments.show', $appointment) }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                {{ __('Retour au rendez-vous') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            {{-- Contexte de la demande, pour rédiger sans changer d'écran (US-16) --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <h3 class="text-lg font-medium text-gray-900">{{ __('La demande') }}</h3>

                <dl class="mt-4 grid grid-cols-1 gap-6 sm:grid-cols-3">
                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Créneau') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            {{ $appointment->scheduled_date?->format('d/m/Y') ?? __('Non planifié') }}
                            @if ($appointment->scheduled_time)
                                · {{ substr((string) $appointment->scheduled_time, 0, 5) }}
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('État') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">{{ $appointment->status->label() }}</dd>
                    </div>

                    <div>
                        <dt class="text-sm text-gray-500">{{ __('Priorité') }}</dt>
                        <dd class="mt-1 text-sm font-medium text-gray-900">
                            {{ $appointment->priority?->label() ?? '—' }}
                        </dd>
                    </div>

                    <div class="sm:col-span-3">
                        <dt class="text-sm text-gray-500">{{ __('Motif indiqué par le propriétaire') }}</dt>
                        <dd class="mt-1 whitespace-pre-line text-sm text-gray-900">{{ $appointment->reason }}</dd>
                    </div>

                    @if ($assessment?->isCompleted())
                        <div class="sm:col-span-3 border-t border-lilac-200 pt-4">
                            <dt class="text-sm text-gray-500">{{ __('Analyse IA (indicative)') }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $assessment->justification ?? '—' }}

                                @if (! empty($assessment->symptoms))
                                    <div class="mt-2 flex flex-wrap gap-2">
                                        @foreach ($assessment->symptoms as $symptom)
                                            <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-700">
                                                {{ $symptom }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>

            {{-- US-23 / US-24 / US-25 --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-3xl">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Nouvelle consultation') }}</h3>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Enregistrer ce compte rendu clôture le rendez-vous : il passera au statut « Terminé » et ne pourra plus être modifié.') }}
                        </p>
                    </header>

                    @include('medical-records.partials.form', [
                        'record' => null,
                        'action' => route('medical-records.store', $appointment),
                        'method' => 'post',
                        'submit' => __('Enregistrer et clôturer'),
                        'cancel' => route('appointments.show', $appointment),
                    ])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
