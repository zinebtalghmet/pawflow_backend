@use('App\Enums\AppointmentStatus')

{{-- US-11 (analyse en cours), US-12 (créneau proposé), US-13 (confirmation),
     US-14 (annulation). Une seule fiche couvre tout le cycle de vie. --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Rendez-vous') }} — {{ $appointment->animal->name }}
            </h2>

            <a href="{{ route('appointments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                {{ __('← Retour à la liste') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status') === 'appointment-requested')
                <div class="rounded-md bg-blue-50 p-4 text-sm text-blue-800">
                    {{ __("Votre demande a bien été reçue. Elle est en cours d'analyse.") }}
                </div>
            @elseif (session('status') === 'appointment-confirmed')
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">
                    {{ __('Votre rendez-vous est confirmé. À bientôt au cabinet.') }}
                </div>
            @elseif (session('status') === 'appointment-cancelled')
                <div class="rounded-md bg-gray-100 p-4 text-sm text-gray-700">
                    {{ __('Le rendez-vous a été annulé et le créneau libéré.') }}
                </div>
            @endif

            @if (session('error'))
                <div class="rounded-md bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            {{-- ------------------------------------------------------------ --}}
            {{-- La demande telle qu'elle a été déposée (US-10)                --}}
            {{-- ------------------------------------------------------------ --}}
            <div class="bg-white shadow-soft rounded-card p-6">
                <div class="flex flex-wrap items-center gap-2">
                    @include('appointments.partials.badge', [
                        'label' => $appointment->status->label(),
                        'color' => $appointment->status->badgeColor(),
                    ])

                    @if ($appointment->priority)
                        @include('appointments.partials.badge', [
                            'label' => __('Priorité :').' '.$appointment->priority->label(),
                            'color' => $appointment->priority->badgeColor(),
                        ])
                    @endif

                    @if ($appointment->isPriorityOverridden())
                        <span class="text-xs text-gray-500">
                            {{ __('priorité ajustée par le vétérinaire') }}
                        </span>
                    @endif
                </div>

                <dl class="mt-6 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Animal') }}</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ $appointment->animal->name }} — {{ $appointment->animal->species }}
                            @if ($appointment->animal->breed)
                                ({{ $appointment->animal->breed }})
                            @endif
                        </dd>
                    </div>

                    <div>
                        <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Demandé le') }}</dt>
                        <dd class="mt-1 text-sm text-gray-900">
                            {{ optional($appointment->requested_at)->translatedFormat('d/m/Y à H:i') }}
                        </dd>
                    </div>

                    @if ($appointment->preferred_date)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Date souhaitée') }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                {{ $appointment->preferred_date->translatedFormat('d/m/Y') }}
                            </dd>
                        </div>
                    @endif

                    <div class="sm:col-span-2">
                        <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Motif de consultation') }}</dt>
                        <dd class="mt-1 text-sm text-gray-900 whitespace-pre-line">{{ $appointment->reason }}</dd>
                    </div>
                </dl>
            </div>

            {{-- ------------------------------------------------------------ --}}
            {{-- US-11 : analyse en cours, avec suivi d'avancement             --}}
            {{-- ------------------------------------------------------------ --}}
            @if ($appointment->status === AppointmentStatus::PendingAnalysis && (! $assessment || ! $assessment->hasFailed()))
                <div class="bg-white shadow-soft rounded-card p-6"
                     x-data="{
                         attempts: 0,
                         polling: true,
                         async check() {
                             if (! this.polling) return;

                             this.attempts++;

                             try {
                                 const response = await fetch('{{ route('appointments.analysis-status', $appointment) }}', {
                                     headers: { 'Accept': 'application/json' },
                                 });
                                 const data = await response.json();

                                 if (data.finished) {
                                     this.polling = false;
                                     window.location.reload();
                                     return;
                                 }
                             } catch (error) {
                                 // Réseau indisponible : on retentera au tour suivant.
                             }

                             if (this.attempts < 40) {
                                 setTimeout(() => this.check(), 3000);
                             } else {
                                 this.polling = false;
                             }
                         },
                     }"
                     x-init="setTimeout(() => check(), 2000)">
                    <div class="flex items-start gap-4">
                        <span class="mt-1 inline-block h-3 w-3 rounded-full bg-yellow-400 animate-pulse"></span>

                        <div>
                            <h3 class="text-lg font-medium text-gray-900">{{ __("Analyse en cours") }}</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ __("Nous analysons le motif que vous avez décrit afin d'estimer le degré d'urgence, puis de vous proposer un créneau. Cela prend quelques secondes.") }}
                            </p>
                            <p class="mt-3 text-xs text-gray-500" x-show="polling">
                                {{ __('Cette page se mettra à jour automatiquement.') }}
                            </p>
                            <p class="mt-3 text-xs text-gray-500" x-show="! polling" style="display: none">
                                {{ __("L'analyse est plus longue que prévu. Rechargez la page dans un instant.") }}
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            {{-- Analyse en échec : le rendez-vous n'est pas perdu pour autant. --}}
            @if ($assessment?->hasFailed())
                <div class="bg-white shadow-soft rounded-card p-6 border-l-4 border-red-400">
                    <h3 class="text-lg font-medium text-gray-900">{{ __("L'analyse automatique n'a pas abouti") }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __("Votre demande est bien enregistrée : le cabinet la traitera manuellement et vous proposera un créneau.") }}
                    </p>
                    @if ($assessment->error_message)
                        <p class="mt-3 text-xs text-gray-500">{{ __('Détail technique :') }} {{ $assessment->error_message }}</p>
                    @endif
                </div>
            @endif

            {{-- Analyse faite mais aucun créneau libre à proposer. --}}
            @if ($appointment->status === AppointmentStatus::PendingAnalysis && $assessment?->isCompleted())
                <div class="bg-white shadow-soft rounded-card p-6 border-l-4 border-yellow-400">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Analyse terminée, créneau à attribuer') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __("Aucun créneau libre n'a pu être trouvé automatiquement. Le cabinet vous recontacte pour fixer un horaire.") }}
                    </p>
                </div>
            @endif

            {{-- ------------------------------------------------------------ --}}
            {{-- US-12 / US-13 : créneau proposé et confirmation               --}}
            {{-- ------------------------------------------------------------ --}}
            @if ($appointment->scheduled_date && in_array($appointment->status, [AppointmentStatus::SlotProposed, AppointmentStatus::Confirmed, AppointmentStatus::Completed], true))
                <div class="bg-white shadow-soft rounded-card p-6">
                    <h3 class="text-lg font-medium text-gray-900">
                        {{ $appointment->status === AppointmentStatus::SlotProposed ? __('Créneau proposé') : __('Votre rendez-vous') }}
                    </h3>

                    <p class="mt-2 text-2xl font-semibold text-gray-900">
                        {{ $appointment->scheduled_date->translatedFormat('l d F Y') }}
                        @if ($appointment->scheduled_time)
                            {{ __('à') }} {{ \Illuminate\Support\Str::substr($appointment->scheduled_time, 0, 5) }}
                        @endif
                    </p>

                    <p class="mt-1 text-sm text-gray-600">
                        @if ($appointment->veterinarian)
                            {{ __('Avec le Dr') }} {{ $appointment->veterinarian->full_name }} ·
                        @endif
                        {{ __('Durée prévue :') }} {{ $appointment->duration }} {{ __('minutes') }}
                    </p>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        @if ($appointment->status === AppointmentStatus::SlotProposed)
                            @can('confirm', $appointment)
                                <form method="POST" action="{{ route('appointments.confirm', $appointment) }}">
                                    @csrf
                                    @method('PATCH')
                                    <x-primary-button>{{ __('Confirmer ce créneau') }}</x-primary-button>
                                </form>
                            @endcan
                        @endif

                        @can('cancel', $appointment)
                            <button type="button"
                                    x-data
                                    x-on:click.prevent="$dispatch('open-modal', 'cancel-appointment')"
                                    class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition">
                                {{ __('Annuler le rendez-vous') }}
                            </button>
                        @endcan

                        {{-- US-23 : le vétérinaire ouvre le compte rendu depuis le rendez-vous.
                             Clôturer la consultation rend le rendez-vous immuable (§7). --}}
                        @if ((auth()->user()->isVeterinarian() || auth()->user()->isAdmin()) && $appointment->isEditable())
                            <a href="{{ route('medical-records.create', $appointment) }}"
                               class="inline-flex items-center px-4 py-2 bg-brand-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest shadow-sm hover:bg-brand-500 transition">
                                {{ $appointment->medicalRecord ? __('Modifier le compte rendu') : __('Saisir la consultation') }}
                            </a>
                        @endif
                    </div>
                </div>
            @endif

            @if ($appointment->status === AppointmentStatus::Cancelled)
                <div class="bg-white shadow-soft rounded-card p-6 border-l-4 border-gray-300">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Rendez-vous annulé') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __('Annulé le') }} {{ optional($appointment->cancelled_at)->translatedFormat('d/m/Y à H:i') }}.
                        @if ($appointment->cancellation_reason)
                            {{ __('Motif :') }} {{ $appointment->cancellation_reason }}
                        @endif
                    </p>
                </div>
            @endif

            {{-- ------------------------------------------------------------ --}}
            {{-- US-16 : accès à l'analyse IA                                  --}}
            {{-- ------------------------------------------------------------ --}}
            @if ($assessment?->isCompleted())
                <div class="bg-white shadow-soft rounded-card p-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">{{ __('Analyse du motif') }}</h3>
                            <p class="mt-1 text-sm text-gray-600">{{ $assessment->justification }}</p>
                        </div>

                        <a href="{{ route('appointments.triage', $appointment) }}"
                           class="text-sm font-medium text-brand-600 hover:text-brand-500">
                            {{ __("Voir l'analyse complète") }}
                        </a>
                    </div>
                </div>
            @endif

            {{-- US-14 : formulaire d'annulation, dans une modale Breeze. --}}
            @can('cancel', $appointment)
                <x-modal name="cancel-appointment" focusable>
                    <form method="POST" action="{{ route('appointments.cancel', $appointment) }}" class="p-6">
                        @csrf
                        @method('PATCH')

                        <h2 class="text-lg font-medium text-gray-900">
                            {{ __('Annuler ce rendez-vous ?') }}
                        </h2>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Le créneau sera immédiatement libéré pour un autre animal.') }}
                        </p>

                        <div class="mt-6">
                            <x-input-label for="cancellation_reason" :value="__('Motif de l\'annulation (facultatif)')" />
                            <x-text-input id="cancellation_reason" name="cancellation_reason" type="text"
                                          class="mt-1 block w-full" />
                            <x-input-error class="mt-2" :messages="$errors->get('cancellation_reason')" />
                        </div>

                        <div class="mt-6 flex justify-end gap-3">
                            <x-secondary-button x-on:click="$dispatch('close')">
                                {{ __('Revenir') }}
                            </x-secondary-button>

                            <x-danger-button>{{ __('Confirmer l\'annulation') }}</x-danger-button>
                        </div>
                    </form>
                </x-modal>
            @endcan
        </div>
    </div>
</x-app-layout>
