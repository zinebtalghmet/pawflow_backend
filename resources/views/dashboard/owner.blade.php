{{-- US-32 : le propriétaire suit ses prochains rendez-vous et l'historique de ses animaux. --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Bonjour') }} {{ auth()->user()->first_name }}
        </h2>
    </x-slot>

    <div class="py-10">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                @include('dashboard.partials.stat', [
                    'label' => 'Mes animaux',
                    'value' => $animals->count(),
                    'href' => route('animals.index'),
                ])
                @include('dashboard.partials.stat', [
                    'label' => 'Rendez-vous à venir',
                    'value' => $upcomingAppointments->count(),
                    'accent' => 'brand',
                    'href' => route('appointments.index'),
                ])
                @include('dashboard.partials.stat', [
                    'label' => 'Analyses en cours',
                    'value' => $pendingAppointments->count(),
                    'accent' => $pendingAppointments->isEmpty() ? 'gray' : 'orange',
                ])
            </div>

            {{-- US-11 : le propriétaire voit que sa demande est en cours d'analyse. --}}
            @if ($pendingAppointments->isNotEmpty())
                <div class="rounded-lg border-l-4 border-yellow-400 bg-white shadow-soft">
                    <div class="border-b border-lilac-200 px-6 py-4">
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Demandes en cours de traitement') }}</h3>
                    </div>
                    <ul class="divide-y divide-lilac-200">
                        @foreach ($pendingAppointments as $appointment)
                            <li class="flex items-center justify-between gap-3 px-6 py-4">
                                <div>
                                    <p class="font-medium text-gray-900">{{ $appointment->animal?->name }}</p>
                                    <p class="text-sm text-gray-600">{{ Str::limit($appointment->reason, 90) }}</p>
                                </div>
                                <a href="{{ route('appointments.show', $appointment) }}"
                                   class="text-sm font-medium text-brand-600 hover:text-brand-500">
                                    {{ __("Suivre l'analyse") }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- US-12 / US-13 : créneaux proposés et rendez-vous confirmés. --}}
            <div class="rounded-card bg-white shadow-soft">
                <div class="flex items-center justify-between border-b border-lilac-200 px-6 py-4">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Mes prochains rendez-vous') }}</h3>
                    <a href="{{ route('appointments.create') }}"
                       class="text-sm font-medium text-brand-600 hover:text-brand-500">
                        {{ __('Demander un rendez-vous') }}
                    </a>
                </div>

                @if ($upcomingAppointments->isEmpty())
                    <p class="px-6 py-8 text-center text-sm text-gray-500">
                        {{ __('Aucun rendez-vous à venir.') }}
                    </p>
                @else
                    <ul class="divide-y divide-lilac-200">
                        @foreach ($upcomingAppointments as $appointment)
                            <li class="flex flex-wrap items-center justify-between gap-3 px-6 py-4">
                                <div>
                                    <p class="font-medium text-gray-900">
                                        {{ $appointment->animal?->name }}
                                        <span class="text-gray-500">
                                            — {{ $appointment->scheduled_date?->format('d/m/Y') }}
                                            {{ __('à') }} {{ substr((string) $appointment->scheduled_time, 0, 5) }}
                                        </span>
                                    </p>
                                    @if ($appointment->veterinarian)
                                        <p class="text-sm text-gray-600">
                                            {{ __('avec') }} {{ $appointment->veterinarian->full_name }}
                                        </p>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3">
                                    @include('appointments.partials.badge', [
                                        'label' => $appointment->status->label(),
                                        'color' => $appointment->status->badgeColor(),
                                    ])
                                    <a href="{{ route('appointments.show', $appointment) }}"
                                       class="text-sm font-medium text-brand-600 hover:text-brand-500">
                                        {{ __('Détail') }}
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                {{-- US-09 : accès rapide au dossier médical. --}}
                <div class="rounded-card bg-white shadow-soft">
                    <div class="border-b border-lilac-200 px-6 py-4">
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Mes animaux') }}</h3>
                    </div>

                    @if ($animals->isEmpty())
                        <div class="px-6 py-8 text-center">
                            <p class="text-sm text-gray-500">{{ __("Vous n'avez pas encore enregistré d'animal.") }}</p>
                            <a href="{{ route('animals.create') }}"
                               class="mt-2 inline-block text-sm font-medium text-brand-600 hover:text-brand-500">
                                {{ __('Ajouter un animal') }}
                            </a>
                        </div>
                    @else
                        <ul class="divide-y divide-lilac-200">
                            @foreach ($animals as $animal)
                                <li class="flex items-center justify-between px-6 py-3">
                                    <div>
                                        <p class="font-medium text-gray-900">{{ $animal->name }}</p>
                                        <p class="text-sm text-gray-600">
                                            {{ $animal->species }}
                                            @if ($animal->age !== null)
                                                · {{ $animal->age }} {{ __('ans') }}
                                            @endif
                                        </p>
                                    </div>
                                    <a href="{{ route('animals.medical-record', $animal) }}"
                                       class="text-sm font-medium text-brand-600 hover:text-brand-500">
                                        {{ __('Dossier médical') }}
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>

                {{-- US-30 : rappels de vaccination à venir. --}}
                <div class="rounded-card bg-white shadow-soft">
                    <div class="border-b border-lilac-200 px-6 py-4">
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Rappels de vaccination') }}</h3>
                    </div>

                    @if ($upcomingVaccinations->isEmpty())
                        <p class="px-6 py-8 text-center text-sm text-gray-500">
                            {{ __('Aucun rappel dans le mois à venir.') }}
                        </p>
                    @else
                        <ul class="divide-y divide-lilac-200">
                            @foreach ($upcomingVaccinations as $vaccination)
                                <li class="flex items-center justify-between px-6 py-3 text-sm">
                                    <span class="text-gray-900">
                                        {{ $vaccination->vaccine_name }}
                                        <span class="text-gray-600">— {{ $vaccination->animal?->name }}</span>
                                    </span>
                                    <span @class([
                                        'font-medium',
                                        'text-red-700' => $vaccination->reminder_date?->isPast(),
                                        'text-gray-600' => ! $vaccination->reminder_date?->isPast(),
                                    ])>
                                        {{ $vaccination->reminder_date?->format('d/m/Y') }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
