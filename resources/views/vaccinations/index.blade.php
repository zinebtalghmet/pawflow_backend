@php
    /** @var \App\Models\Animal $animal */
    /** @var \Illuminate\Database\Eloquent\Collection<int, \App\Models\Vaccination> $vaccinations */
    /** @var bool $canManage */
    $inputClasses = 'border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-md shadow-sm';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Carnet de vaccination') }} &mdash; {{ $animal->name }}
                </h2>
                <p class="text-sm text-gray-500">
                    {{ ucfirst($animal->species) }}@if ($animal->breed) · {{ $animal->breed }}@endif
                    @if ($animal->user) · {{ $animal->user->full_name }} @endif
                </p>
            </div>

            <a href="{{ route('animals.medical-record', $animal) }}" class="text-sm text-gray-600 underline hover:text-gray-900">
                {{ __('Dossier médical') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="flex items-start justify-between gap-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
                    role="status"
                >
                    <span>{{ session('status') }}</span>

                    <button
                        type="button"
                        x-on:click="show = false"
                        class="text-green-600 hover:text-green-900 focus:outline-none"
                        aria-label="{{ __('Fermer') }}"
                    >&times;</button>
                </div>
            @endif

            {{-- Le carnet : lecture seule pour le propriétaire (US-26) --}}
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <header>
                    <h3 class="text-lg font-medium text-gray-900">{{ __('Vaccins enregistrés') }}</h3>
                    <p class="mt-1 text-sm text-gray-600">
                        {{ __('Un rappel est envoyé automatiquement au propriétaire à la date prévue.') }}
                    </p>
                </header>

                @if ($vaccinations->isEmpty())
                    <p class="mt-6 text-sm text-gray-500">
                        {{ __('Aucun vaccin enregistré pour cet animal.') }}
                    </p>
                @else
                    <div class="mt-6 overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 text-sm">
                            <thead>
                                <tr class="text-left text-xs uppercase tracking-wide text-gray-500">
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Vaccin') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Injection') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Rappel') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Vétérinaire') }}</th>
                                    <th scope="col" class="py-2 pr-4 font-medium">{{ __('Notes') }}</th>
                                    @if ($canManage)
                                        <th scope="col" class="py-2 font-medium text-right">{{ __('Actions') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-lilac-200">
                                @foreach ($vaccinations as $vaccination)
                                    <tr>
                                        <td class="py-3 pr-4 font-medium text-gray-900">{{ $vaccination->vaccine_name }}</td>

                                        <td class="py-3 pr-4 text-gray-600">
                                            {{ $vaccination->vaccination_date?->format('d/m/Y') ?? '—' }}
                                        </td>

                                        <td class="py-3 pr-4">
                                            @if ($vaccination->reminder_date)
                                                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $vaccination->reminder_date->isPast() ? 'bg-red-100 text-red-800' : 'bg-gray-100 text-gray-700' }}">
                                                    {{ $vaccination->reminder_date->format('d/m/Y') }}
                                                </span>

                                                <span class="mt-1 block text-xs text-gray-500">
                                                    @if ($vaccination->reminderAlreadySent())
                                                        {{ __('Rappel envoyé le') }} {{ $vaccination->reminder_sent_at->format('d/m/Y') }}
                                                    @else
                                                        {{ __('Rappel à venir') }}
                                                    @endif
                                                </span>
                                            @else
                                                <span class="text-gray-400">&mdash;</span>
                                            @endif
                                        </td>

                                        <td class="py-3 pr-4 text-gray-600">{{ $vaccination->veterinarian?->full_name ?? '—' }}</td>

                                        <td class="py-3 pr-4 text-gray-600">{{ $vaccination->notes ?: '—' }}</td>

                                        @if ($canManage)
                                            <td class="py-3 text-right">
                                                <form
                                                    method="post"
                                                    action="{{ route('vaccinations.destroy', $vaccination) }}"
                                                    onsubmit="return confirm('{{ __('Retirer ce vaccin du carnet ?') }}')"
                                                >
                                                    @csrf
                                                    @method('delete')

                                                    <button type="submit" class="text-sm text-red-600 underline hover:text-red-800">
                                                        {{ __('Retirer') }}
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- US-26 : seul le vétérinaire alimente le carnet --}}
            @if ($canManage)
                <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                    <div class="max-w-3xl">
                        <header class="mb-6">
                            <h3 class="text-lg font-medium text-gray-900">{{ __('Ajouter un vaccin') }}</h3>
                            <p class="mt-1 text-sm text-gray-600">
                                {{ __('La date de rappel déclenche la notification automatique envoyée au propriétaire.') }}
                            </p>
                        </header>

                        <form method="post" action="{{ route('vaccinations.store', $animal) }}" class="space-y-6">
                            @csrf

                            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
                                <div>
                                    <x-input-label for="vaccine_name" :value="__('Nom du vaccin')" />
                                    <x-text-input
                                        id="vaccine_name"
                                        name="vaccine_name"
                                        type="text"
                                        class="mt-1 block w-full"
                                        :value="old('vaccine_name')"
                                        list="vaccine-suggestions"
                                        required
                                        maxlength="255"
                                    />
                                    <datalist id="vaccine-suggestions">
                                        @foreach (['Rage', 'CHPPi', 'Leptospirose', 'Typhus', 'Leucose'] as $suggestion)
                                            <option value="{{ $suggestion }}"></option>
                                        @endforeach
                                    </datalist>
                                    <x-input-error class="mt-2" :messages="$errors->get('vaccine_name')" />
                                </div>

                                <div>
                                    <x-input-label for="vaccination_date" :value="__('Date de vaccination')" />
                                    <x-text-input
                                        id="vaccination_date"
                                        name="vaccination_date"
                                        type="date"
                                        class="mt-1 block w-full"
                                        :value="old('vaccination_date', now()->toDateString())"
                                        max="{{ now()->toDateString() }}"
                                        required
                                    />
                                    <x-input-error class="mt-2" :messages="$errors->get('vaccination_date')" />
                                </div>

                                <div>
                                    <x-input-label for="reminder_date" :value="__('Date de rappel')" />
                                    <x-text-input
                                        id="reminder_date"
                                        name="reminder_date"
                                        type="date"
                                        class="mt-1 block w-full"
                                        :value="old('reminder_date', now()->addYear()->toDateString())"
                                    />
                                    <x-input-error class="mt-2" :messages="$errors->get('reminder_date')" />
                                </div>
                            </div>

                            <div>
                                <x-input-label for="notes" :value="__('Notes')" />
                                <textarea
                                    id="notes"
                                    name="notes"
                                    rows="3"
                                    class="mt-1 block w-full {{ $inputClasses }}"
                                    placeholder="{{ __('Lot, réaction observée, remarques…') }}"
                                >{{ old('notes') }}</textarea>
                                <x-input-error class="mt-2" :messages="$errors->get('notes')" />
                            </div>

                            <div class="flex items-center gap-4">
                                <x-primary-button>{{ __('Enregistrer le vaccin') }}</x-primary-button>

                                <a
                                    href="{{ route('animals.show', $animal) }}"
                                    class="text-sm text-gray-600 underline hover:text-gray-900 rounded-md"
                                >{{ __('Retour à la fiche') }}</a>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
