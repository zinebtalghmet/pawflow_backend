{{--
    Fiche d'un rendez-vous du planning (US-20, US-21) avec les actions US-22.
    Attend : $appointment. Optionnels : $freeSlots, $freeSlotsDate, $highlight.
--}}
@php
    $highlight = $highlight ?? false;
    $freeSlots = $freeSlots ?? [];
    $freeSlotsDate = $freeSlotsDate ?? null;

    $animal = $appointment->animal;
    $owner = $animal?->user;

    $bag = $errors->getBag(\App\Http\Controllers\PlanningController::errorBag($appointment));
    $dateValue = $bag->isNotEmpty()
        ? old('scheduled_date', $appointment->scheduled_date?->toDateString())
        : $appointment->scheduled_date?->toDateString();
    $timeValue = $bag->isNotEmpty()
        ? old('scheduled_time', substr((string) $appointment->scheduled_time, 0, 5))
        : substr((string) $appointment->scheduled_time, 0, 5);
@endphp

<article class="rounded-lg border bg-white p-4 shadow-sm {{ $highlight ? 'border-red-300 border-l-4 border-l-red-600 bg-red-50' : 'border-gray-200' }}">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex items-start gap-4">
            <div class="w-20 shrink-0 text-center">
                <div class="text-lg font-bold text-gray-900">
                    {{ $appointment->scheduled_time ? substr($appointment->scheduled_time, 0, 5) : '—' }}
                </div>
                <div class="text-xs text-gray-500">{{ $appointment->duration ?: 30 }} min</div>
            </div>

            <div>
                <h4 class="font-semibold text-gray-900">
                    {{ $animal?->name ?? 'Animal supprimé' }}
                    <span class="font-normal text-gray-500">
                        ({{ $animal?->species }}{{ $animal?->breed ? ' — '.$animal->breed : '' }})
                    </span>
                </h4>

                <p class="text-sm text-gray-600">
                    Propriétaire : {{ $owner?->full_name ?? 'inconnu' }}
                    @if ($owner?->phone)
                        <span class="text-gray-400">·</span> {{ $owner->phone }}
                    @endif
                </p>

                <p class="mt-2 text-sm text-gray-700">{{ $appointment->reason }}</p>

                @if ($appointment->scheduled_date)
                    <p class="mt-1 text-xs text-gray-500">
                        Le {{ $appointment->scheduled_date->format('d/m/Y') }}
                    </p>
                @else
                    <p class="mt-1 text-xs text-gray-500">Aucun créneau attribué</p>
                @endif
            </div>
        </div>

        <div class="flex flex-col items-end gap-2">
            <div class="flex flex-wrap justify-end gap-2">
                @if ($appointment->priority)
                    @include('planning.partials.badge', [
                        'color' => $appointment->priority->badgeColor(),
                        'label' => $appointment->priority->label(),
                        'strong' => $appointment->priority === \App\Enums\Priority::Emergency,
                    ])
                @endif

                @include('planning.partials.badge', [
                    'color' => $appointment->status->badgeColor(),
                    'label' => $appointment->status->label(),
                    'strong' => false,
                ])
            </div>

            <div class="flex items-center gap-3 text-sm">
                <a href="{{ route('appointments.show', $appointment) }}"
                   class="font-medium text-indigo-600 hover:text-indigo-900">Détail</a>

                {{-- US-23 : saisir le compte rendu directement depuis le planning. --}}
                @if ($appointment->isEditable())
                    <a href="{{ route('medical-records.create', $appointment) }}"
                       class="font-medium text-emerald-700 hover:text-emerald-900">Consultation</a>
                @endif

                @if ($appointment->isEditable())
                    <button type="button"
                            class="font-medium text-indigo-600 hover:text-indigo-900"
                            x-data="{}"
                            x-on:click="$dispatch('open-modal', 'reschedule-{{ $appointment->id }}')">
                        Déplacer
                    </button>
                @endif

                @if ($appointment->status->isCancellable())
                    <button type="button"
                            class="font-medium text-red-600 hover:text-red-900"
                            x-data="{}"
                            x-on:click="$dispatch('open-modal', 'cancel-{{ $appointment->id }}')">
                        Annuler
                    </button>
                @endif
            </div>
        </div>
    </div>

    @if (! $appointment->isEditable())
        {{-- §7 : un rendez-vous terminé est immuable. --}}
        <p class="mt-3 border-t border-gray-100 pt-3 text-xs text-gray-500">
            Consultation terminée : ce rendez-vous ne peut plus être déplacé ni annulé.
        </p>
    @endif

    @if ($bag->isNotEmpty())
        <div class="mt-3 rounded-md bg-red-50 p-3 text-sm text-red-700">
            <x-input-error :messages="$bag->all()" />
        </div>
    @endif

    {{-- US-22 : déplacer le rendez-vous. --}}
    @if ($appointment->isEditable())
        <x-modal name="reschedule-{{ $appointment->id }}" :show="$bag->isNotEmpty()" focusable>
            <form method="POST" action="{{ route('planning.reschedule', $appointment) }}" class="p-6"
                  x-data="{ time: '{{ $timeValue }}' }">
                @csrf
                @method('PATCH')
                <input type="hidden" name="view" value="{{ request('view') }}">
                <input type="hidden" name="veterinarian_id" value="{{ request('veterinarian_id') }}">

                <h2 class="text-lg font-medium text-gray-900">
                    Déplacer le rendez-vous de {{ $animal?->name }}
                </h2>

                <p class="mt-1 text-sm text-gray-600">
                    Créneau actuel :
                    {{ $appointment->scheduled_date?->format('d/m/Y') ?? 'non attribué' }}
                    @if ($appointment->scheduled_time)
                        à {{ substr($appointment->scheduled_time, 0, 5) }}
                    @endif
                </p>

                <div class="mt-6 grid gap-4 sm:grid-cols-2">
                    <div>
                        <x-input-label for="scheduled_date_{{ $appointment->id }}" value="Nouvelle date" />
                        <x-text-input id="scheduled_date_{{ $appointment->id }}" name="scheduled_date"
                                      type="date" class="mt-1 block w-full"
                                      :value="$dateValue" required />
                        <x-input-error class="mt-2" :messages="$bag->get('scheduled_date')" />
                    </div>

                    <div>
                        <x-input-label for="scheduled_time_{{ $appointment->id }}" value="Nouvelle heure" />
                        <x-text-input id="scheduled_time_{{ $appointment->id }}" name="scheduled_time"
                                      type="time" class="mt-1 block w-full"
                                      x-model="time" required />
                        <x-input-error class="mt-2" :messages="$bag->get('scheduled_time')" />
                    </div>
                </div>

                @if (! empty($freeSlots))
                    <div class="mt-4">
                        <p class="text-sm text-gray-600">
                            Créneaux libres
                            @if ($freeSlotsDate)
                                le {{ $freeSlotsDate->format('d/m/Y') }}
                            @endif
                            :
                        </p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            @foreach ($freeSlots as $slot)
                                <button type="button" x-on:click="time = '{{ $slot }}'"
                                        class="rounded-md border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50">
                                    {{ $slot }}
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Annuler</x-secondary-button>
                    <x-primary-button>Déplacer le rendez-vous</x-primary-button>
                </div>
            </form>
        </x-modal>
    @endif

    {{-- US-22 : annuler le rendez-vous. --}}
    @if ($appointment->status->isCancellable())
        <x-modal name="cancel-{{ $appointment->id }}" focusable>
            <form method="POST" action="{{ route('planning.cancel', $appointment) }}" class="p-6">
                @csrf
                @method('PATCH')

                <h2 class="text-lg font-medium text-gray-900">
                    Annuler le rendez-vous de {{ $animal?->name }} ?
                </h2>

                <p class="mt-1 text-sm text-gray-600">
                    Le créneau redeviendra disponible. Le propriétaire sera informé de l'annulation.
                </p>

                <div class="mt-6">
                    <x-input-label for="cancellation_reason_{{ $appointment->id }}" value="Motif (facultatif)" />
                    <textarea id="cancellation_reason_{{ $appointment->id }}" name="cancellation_reason" rows="3"
                              class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm"></textarea>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <x-secondary-button x-on:click="$dispatch('close')">Retour</x-secondary-button>
                    <x-danger-button>Annuler le rendez-vous</x-danger-button>
                </div>
            </form>
        </x-modal>
    @endif
</article>
