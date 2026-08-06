@php
    /** @var \App\Models\MedicalRecord|null $record */
    $record = $record ?? null;
    $inputClasses = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm';
@endphp

<form method="post" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (($method ?? 'post') !== 'post')
        @method($method)
    @endif

    <div class="sm:w-64">
        <x-input-label for="consultation_date" :value="__('Date de consultation')" />
        <x-text-input
            id="consultation_date"
            name="consultation_date"
            type="date"
            class="mt-1 block w-full"
            :value="old('consultation_date', $record?->consultation_date?->format('Y-m-d') ?? now()->toDateString())"
            max="{{ now()->toDateString() }}"
            required
        />
        <x-input-error class="mt-2" :messages="$errors->get('consultation_date')" />
    </div>

    {{-- US-23 : observations --}}
    <div>
        <x-input-label for="observations" :value="__('Observations')" />
        <textarea
            id="observations"
            name="observations"
            rows="5"
            required
            autofocus
            class="mt-1 block w-full {{ $inputClasses }}"
            placeholder="{{ __('Examen clinique, température, comportement observé…') }}"
        >{{ old('observations', $record?->observations) }}</textarea>
        <p class="mt-1 text-xs text-gray-500">{{ __('Ce que vous avez constaté pendant la consultation.') }}</p>
        <x-input-error class="mt-2" :messages="$errors->get('observations')" />
    </div>

    {{-- US-24 : diagnostic --}}
    <div>
        <x-input-label for="diagnosis" :value="__('Diagnostic')" />
        <textarea
            id="diagnosis"
            name="diagnosis"
            rows="3"
            class="mt-1 block w-full {{ $inputClasses }}"
            placeholder="{{ __('Otite externe, gastro-entérite légère…') }}"
        >{{ old('diagnosis', $record?->diagnosis) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('diagnosis')" />
    </div>

    {{-- US-25 : traitement --}}
    <div>
        <x-input-label for="treatment" :value="__('Traitement')" />
        <textarea
            id="treatment"
            name="treatment"
            rows="3"
            class="mt-1 block w-full {{ $inputClasses }}"
            placeholder="{{ __('Posologie, durée, consignes de soin…') }}"
        >{{ old('treatment', $record?->treatment) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('treatment')" />
    </div>

    <div>
        <x-input-label for="notes" :value="__('Notes complémentaires')" />
        <textarea
            id="notes"
            name="notes"
            rows="3"
            class="mt-1 block w-full {{ $inputClasses }}"
            placeholder="{{ __('Suivi à prévoir, contrôle, remarques pour le propriétaire…') }}"
        >{{ old('notes', $record?->notes) }}</textarea>
        <x-input-error class="mt-2" :messages="$errors->get('notes')" />
    </div>

    <div class="flex items-center gap-4">
        <x-primary-button>{{ $submit }}</x-primary-button>

        <a
            href="{{ $cancel }}"
            class="text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 rounded-md"
        >{{ __('Annuler') }}</a>
    </div>
</form>
