{{-- US-12 : liste des rendez-vous. Côté propriétaire, ses demandes ; côté
     vétérinaire, la file d'attente triée par urgence (US-21). --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ $isVeterinarian ? __('Demandes de rendez-vous') : __('Mes rendez-vous') }}
            </h2>

            @can('create', App\Models\Appointment::class)
                <a href="{{ route('appointments.create') }}"
                   class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-brand-500 focus:ring-offset-2 transition">
                    {{ __('Demander un rendez-vous') }}
                </a>
            @endcan
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status') === 'appointment-cancelled')
                <div class="rounded-md bg-gray-100 p-4 text-sm text-gray-700">
                    {{ __('Le rendez-vous a été annulé et le créneau libéré.') }}
                </div>
            @endif

            <div class="bg-white shadow-soft rounded-card">
                @if ($appointments->isEmpty())
                    <div class="p-6 text-gray-600">
                        <p>{{ __('Aucun rendez-vous pour le moment.') }}</p>

                        @can('create', App\Models\Appointment::class)
                            <p class="mt-2 text-sm">
                                {{ __('Décrivez le problème de votre animal : le cabinet vous proposera un créneau adapté.') }}
                            </p>
                        @endcan
                    </div>
                @else
                    <ul role="list" class="divide-y divide-gray-200">
                        @foreach ($appointments as $appointment)
                            <li class="p-6 hover:bg-gray-50">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a href="{{ route('appointments.show', $appointment) }}"
                                               class="font-semibold text-gray-900 hover:underline">
                                                {{ $appointment->animal->name }}
                                                <span class="font-normal text-gray-500">({{ $appointment->animal->species }})</span>
                                            </a>

                                            @include('appointments.partials.badge', [
                                                'label' => $appointment->status->label(),
                                                'color' => $appointment->status->badgeColor(),
                                            ])

                                            @if ($appointment->priority)
                                                @include('appointments.partials.badge', [
                                                    'label' => $appointment->priority->label(),
                                                    'color' => $appointment->priority->badgeColor(),
                                                ])
                                            @endif
                                        </div>

                                        <p class="mt-2 text-sm text-gray-600 line-clamp-2">
                                            {{ \Illuminate\Support\Str::limit($appointment->reason, 160) }}
                                        </p>

                                        @if ($isVeterinarian)
                                            <p class="mt-1 text-xs text-gray-500">
                                                {{ __('Propriétaire :') }} {{ $appointment->animal->user?->full_name }}
                                            </p>
                                        @endif
                                    </div>

                                    <div class="text-right text-sm">
                                        @if ($appointment->scheduled_date)
                                            <p class="font-medium text-gray-900">
                                                {{ $appointment->scheduled_date->translatedFormat('d/m/Y') }}
                                                @if ($appointment->scheduled_time)
                                                    {{ __('à') }} {{ \Illuminate\Support\Str::substr($appointment->scheduled_time, 0, 5) }}
                                                @endif
                                            </p>
                                            @if ($appointment->veterinarian)
                                                <p class="text-gray-500">Dr {{ $appointment->veterinarian->full_name }}</p>
                                            @endif
                                        @else
                                            <p class="text-gray-500">{{ __('Créneau à attribuer') }}</p>
                                        @endif

                                        <p class="mt-2 text-xs text-gray-400">
                                            {{ __('Demandé le') }} {{ optional($appointment->requested_at)->translatedFormat('d/m/Y') }}
                                        </p>

                                        <a href="{{ route('appointments.show', $appointment) }}"
                                           class="mt-2 inline-block text-sm font-medium text-brand-600 hover:text-brand-500">
                                            {{ __('Voir le détail') }}
                                        </a>
                                    </div>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
