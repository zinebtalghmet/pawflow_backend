{{-- US-31 : le vétérinaire visualise les rendez-vous du jour, les urgences et les rappels. --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Tableau de bord') }} — {{ now()->translatedFormat('l j F Y') }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @include('dashboard.partials.stat', [
                    'label' => "Rendez-vous aujourd'hui",
                    'value' => $todayAppointments->count(),
                    'accent' => 'brand',
                    'href' => route('planning.index'),
                ])
                @include('dashboard.partials.stat', [
                    'label' => 'Urgences en cours',
                    'value' => $emergencies->count(),
                    'accent' => $emergencies->isEmpty() ? 'gray' : 'red',
                    'href' => route('planning.emergencies'),
                ])
                @include('dashboard.partials.stat', [
                    'label' => 'Cette semaine',
                    'value' => $weekCount,
                ])
                @include('dashboard.partials.stat', [
                    'label' => 'Demandes à traiter',
                    'value' => $awaitingCount,
                    'accent' => $awaitingCount > 0 ? 'orange' : 'gray',
                    'href' => route('appointments.index'),
                ])
            </div>

            {{-- US-21 : les urgences doivent sauter aux yeux. --}}
            @if ($emergencies->isNotEmpty())
                <div class="rounded-lg border-l-4 border-red-600 bg-white shadow-soft">
                    <div class="border-b border-lilac-200 px-6 py-4">
                        <h3 class="text-lg font-medium text-red-700">{{ __('Urgences') }}</h3>
                    </div>
                    <ul class="divide-y divide-lilac-200">
                        @foreach ($emergencies as $appointment)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                                <div>
                                    <p class="font-medium text-gray-900">
                                        {{ $appointment->animal?->name }}
                                        <span class="text-gray-500">({{ $appointment->animal?->species }})</span>
                                    </p>
                                    <p class="mt-0.5 text-sm text-gray-600">
                                        {{ Str::limit($appointment->reason, 90) }}
                                    </p>
                                    @if ($appointment->triageAssessment?->hasRedFlags())
                                        <p class="mt-1 text-xs font-medium text-red-700">
                                            {{ implode(' · ', $appointment->triageAssessment->red_flags) }}
                                        </p>
                                    @endif
                                </div>
                                <div class="text-right text-sm">
                                    <p class="text-gray-900">
                                        {{ $appointment->scheduled_date?->format('d/m') }}
                                        {{ substr((string) $appointment->scheduled_time, 0, 5) }}
                                    </p>
                                    <a href="{{ route('appointments.show', $appointment) }}"
                                       class="font-medium text-brand-600 hover:text-brand-800">{{ __('Ouvrir') }}</a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- US-20 : préparer les consultations du jour. --}}
            <div class="rounded-card bg-white shadow-soft">
                <div class="flex items-center justify-between border-b border-lilac-200 px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __("Planning du jour") }}</h3>
                    <a href="{{ route('planning.index') }}"
                       class="text-sm font-medium text-brand-600 hover:text-brand-500">{{ __('Voir le planning') }}</a>
                </div>

                @if ($todayAppointments->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-gray-500">
                        {{ __("Aucun rendez-vous programmé aujourd'hui.") }}
                    </p>
                @else
                    <ul class="divide-y divide-lilac-200">
                        @foreach ($todayAppointments as $appointment)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                                <div class="flex items-center gap-4">
                                    <span class="w-14 font-mono text-sm text-gray-900">
                                        {{ substr((string) $appointment->scheduled_time, 0, 5) }}
                                    </span>
                                    <div>
                                        <p class="font-medium text-gray-900">
                                            {{ $appointment->animal?->name }}
                                            <span class="text-gray-500">— {{ $appointment->animal?->user?->full_name }}</span>
                                        </p>
                                        <p class="text-sm text-gray-600">{{ Str::limit($appointment->reason, 80) }}</p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3">
                                    @if ($appointment->priority)
                                        @include('appointments.partials.badge', [
                                            'label' => $appointment->priority->label(),
                                            'color' => $appointment->priority->badgeColor(),
                                        ])
                                    @endif
                                    <a href="{{ route('medical-records.create', $appointment) }}"
                                       class="text-sm font-medium text-emerald-700 hover:text-emerald-900">
                                        {{ __('Consultation') }}
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- US-27 : rappels de vaccination échus. --}}
            <div class="rounded-card bg-white shadow-soft">
                <div class="border-b border-lilac-200 px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Rappels de vaccination à envoyer') }}</h3>
                </div>

                @if ($dueReminders->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-gray-500">
                        {{ __('Aucun rappel en attente.') }}
                    </p>
                @else
                    <ul class="divide-y divide-lilac-200">
                        @foreach ($dueReminders as $vaccination)
                            <li class="flex items-center justify-between px-6 py-3 text-sm">
                                <span class="text-gray-900">
                                    {{ $vaccination->vaccine_name }} —
                                    <span class="text-gray-600">{{ $vaccination->animal?->name }}</span>
                                </span>
                                <span class="text-orange-700">
                                    {{ __('échu le') }} {{ $vaccination->reminder_date?->format('d/m/Y') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>
