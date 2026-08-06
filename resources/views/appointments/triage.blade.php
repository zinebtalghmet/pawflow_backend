@use('App\Enums\Priority')

{{-- US-16 : consulter l'analyse IA (symptômes, justification, niveau proposé).
     US-17 : le vétérinaire corrige la priorité — l'analyse, elle, n'est jamais
     réécrite : elle reste le journal de ce que l'IA a proposé (§7). --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Analyse du motif') }} — {{ $appointment->animal->name }}
            </h2>

            <a href="{{ route('appointments.show', $appointment) }}" class="text-sm text-gray-600 hover:text-gray-900">
                {{ __('← Retour au rendez-vous') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status') === 'priority-updated')
                <div class="rounded-md bg-green-50 p-4 text-sm text-green-800">
                    {{ __('La priorité du rendez-vous a été mise à jour.') }}
                </div>
            @endif

            <div class="bg-white shadow-soft rounded-card p-6">
                <h3 class="text-lg font-medium text-gray-900">{{ __('La demande') }}</h3>
                <p class="mt-2 text-sm text-gray-900 whitespace-pre-line">{{ $appointment->reason }}</p>
                <p class="mt-3 text-xs text-gray-500">
                    {{ $appointment->animal->name }} — {{ $appointment->animal->species }}
                    @if ($appointment->animal->age !== null)
                        · {{ $appointment->animal->age }} {{ __('ans') }}
                    @endif
                    @if ($appointment->animal->user)
                        · {{ __('Propriétaire :') }} {{ $appointment->animal->user->full_name }}
                    @endif
                </p>
            </div>

            @if (! $assessment || ! $assessment->isCompleted())
                <div class="bg-white shadow-soft rounded-card p-6">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Analyse indisponible') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        @if ($assessment?->hasFailed())
                            {{ __("L'analyse automatique a échoué : la priorité doit être fixée manuellement.") }}
                            @if ($assessment->error_message)
                                <span class="block mt-2 text-xs text-gray-500">{{ $assessment->error_message }}</span>
                            @endif
                        @else
                            {{ __("L'analyse est encore en cours.") }}
                        @endif
                    </p>
                </div>
            @else
                <div class="bg-white shadow-soft rounded-card p-6">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <h3 class="text-lg font-medium text-gray-900">{{ __("Proposition de l'IA") }}</h3>

                        @include('appointments.partials.badge', [
                            'label' => $assessment->suggested_priority?->label() ?? __('Non déterminée'),
                            'color' => $assessment->suggested_priority?->badgeColor() ?? 'gray',
                        ])
                    </div>

                    <p class="mt-4 text-sm text-gray-900">{{ $assessment->justification }}</p>

                    <dl class="mt-6 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Symptômes relevés') }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @forelse ($assessment->symptoms ?? [] as $symptom)
                                    <span class="inline-flex items-center rounded-md bg-gray-100 px-2 py-1 text-xs text-gray-700 mr-1 mb-1">
                                        {{ $symptom }}
                                    </span>
                                @empty
                                    <span class="text-gray-500">{{ __('Aucun symptôme explicite.') }}</span>
                                @endforelse
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Drapeaux rouges') }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                @forelse ($assessment->red_flags ?? [] as $flag)
                                    <span class="inline-flex items-center rounded-md bg-red-100 px-2 py-1 text-xs text-red-800 mr-1 mb-1">
                                        {{ $flag }}
                                    </span>
                                @empty
                                    <span class="text-gray-500">{{ __('Aucun signe alarmant relevé.') }}</span>
                                @endforelse
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Durée des symptômes') }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $assessment->symptom_duration ?? __('Non précisée') }}</dd>
                        </div>

                        <div>
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('État général') }}</dt>
                            <dd class="mt-1 text-sm text-gray-900">{{ $assessment->general_condition ?? __('Non précisé') }}</dd>
                        </div>

                        <div class="sm:col-span-2">
                            <dt class="text-xs uppercase tracking-wide text-gray-500">{{ __('Gravité estimée') }}</dt>
                            <dd class="mt-1">
                                <div class="flex items-center gap-3">
                                    <div class="h-2 w-full max-w-xs rounded-full bg-gray-200">
                                        <div class="h-2 rounded-full bg-gray-800"
                                             style="width: {{ max(0, min(100, (int) $assessment->severity_score)) }}%"></div>
                                    </div>
                                    <span class="text-sm text-gray-900">{{ $assessment->severity_score }}/100</span>
                                </div>
                            </dd>
                        </div>
                    </dl>

                    <p class="mt-6 text-xs text-gray-400">
                        {{ __('Analysé le') }} {{ optional($assessment->analyzed_at)->translatedFormat('d/m/Y à H:i') }}
                        @if ($assessment->ai_model)
                            · {{ __('modèle') }} {{ $assessment->ai_model }}
                        @endif
                        · {{ __("Cette proposition est indicative : elle ne remplace pas la décision du vétérinaire.") }}
                    </p>
                </div>
            @endif

            {{-- ------------------------------------------------------------ --}}
            {{-- US-17 : décision finale du vétérinaire                        --}}
            {{-- ------------------------------------------------------------ --}}
            @can('overridePriority', $appointment)
                <div class="bg-white shadow-soft rounded-card p-6">
                    <header>
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Priorité retenue') }}</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ __("Vous pouvez retenir un autre niveau que celui proposé par l'IA. L'analyse d'origine reste consultable en l'état.") }}
                        </p>
                    </header>

                    <form method="POST" action="{{ route('appointments.priority', $appointment) }}" class="mt-6 space-y-6">
                        @csrf
                        @method('PATCH')

                        <div>
                            <x-input-label for="priority" :value="__('Niveau de priorité')" />
                            <select id="priority" name="priority" required
                                    class="mt-1 block w-full max-w-xs border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-md shadow-sm">
                                @foreach (Priority::cases() as $priority)
                                    <option value="{{ $priority->value }}"
                                        @selected(old('priority', $appointment->priority?->value) === $priority->value)>
                                        {{ $priority->label() }}
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('priority')" />
                        </div>

                        @if ($appointment->isPriorityOverridden())
                            <p class="text-xs text-gray-500">
                                {{ __('Dernière modification le') }}
                                {{ $appointment->priority_overridden_at->translatedFormat('d/m/Y à H:i') }}
                                @if ($appointment->priorityOverriddenBy)
                                    {{ __('par le Dr') }} {{ $appointment->priorityOverriddenBy->full_name }}
                                @endif
                            </p>
                        @endif

                        <x-primary-button>{{ __('Enregistrer la priorité') }}</x-primary-button>
                    </form>
                </div>
            @else
                <div class="bg-white shadow-soft rounded-card p-6">
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Priorité retenue') }}</h3>
                    <p class="mt-2">
                        @if ($appointment->priority)
                            @include('appointments.partials.badge', [
                                'label' => $appointment->priority->label(),
                                'color' => $appointment->priority->badgeColor(),
                            ])
                        @else
                            <span class="text-sm text-gray-500">{{ __('Pas encore déterminée.') }}</span>
                        @endif
                    </p>
                    <p class="mt-3 text-xs text-gray-500">
                        {{ __('Seul le vétérinaire peut modifier ce niveau.') }}
                    </p>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
