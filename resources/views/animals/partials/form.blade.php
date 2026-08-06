@php
    /** @var \App\Models\Animal|null $animal */
    $animal = $animal ?? null;
    $inputClasses = 'border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm';
@endphp

<form method="post" action="{{ $action }}" class="space-y-6">
    @csrf

    @if (($method ?? 'post') !== 'post')
        @method($method)
    @endif

    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="name" :value="__('Nom')" />
            <x-text-input
                id="name"
                name="name"
                type="text"
                class="mt-1 block w-full"
                :value="old('name', $animal?->name)"
                required
                autofocus
                maxlength="255"
            />
            <x-input-error class="mt-2" :messages="$errors->get('name')" />
        </div>

        <div>
            <x-input-label for="species" :value="__('Espèce')" />
            <x-text-input
                id="species"
                name="species"
                type="text"
                class="mt-1 block w-full"
                :value="old('species', $animal?->species)"
                list="species-suggestions"
                required
                maxlength="255"
            />
            <datalist id="species-suggestions">
                @foreach (['chien', 'chat', 'lapin', 'oiseau', 'furet', 'rongeur', 'reptile'] as $suggestion)
                    <option value="{{ $suggestion }}"></option>
                @endforeach
            </datalist>
            <x-input-error class="mt-2" :messages="$errors->get('species')" />
        </div>

        <div>
            <x-input-label for="breed" :value="__('Race')" />
            <x-text-input
                id="breed"
                name="breed"
                type="text"
                class="mt-1 block w-full"
                :value="old('breed', $animal?->breed)"
                maxlength="255"
            />
            <x-input-error class="mt-2" :messages="$errors->get('breed')" />
        </div>

        <div>
            <x-input-label for="gender" :value="__('Sexe')" />
            <select id="gender" name="gender" class="mt-1 block w-full {{ $inputClasses }}">
                <option value="">{{ __('Non renseigné') }}</option>
                <option value="male" @selected(old('gender', $animal?->gender) === 'male')>{{ __('Mâle') }}</option>
                <option value="female" @selected(old('gender', $animal?->gender) === 'female')>{{ __('Femelle') }}</option>
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('gender')" />
        </div>

        <div>
            <x-input-label for="birth_date" :value="__('Date de naissance')" />
            <x-text-input
                id="birth_date"
                name="birth_date"
                type="date"
                class="mt-1 block w-full"
                :value="old('birth_date', $animal?->birth_date?->format('Y-m-d'))"
                max="{{ now()->toDateString() }}"
            />
            <p class="mt-1 text-xs text-gray-500">{{ __('Facultatif — permet de calculer l\'âge de l\'animal.') }}</p>
            <x-input-error class="mt-2" :messages="$errors->get('birth_date')" />
        </div>

        <div>
            <x-input-label for="weight" :value="__('Poids (kg)')" />
            <x-text-input
                id="weight"
                name="weight"
                type="number"
                step="0.01"
                min="0"
                max="999.99"
                class="mt-1 block w-full"
                :value="old('weight', $animal?->weight)"
            />
            <x-input-error class="mt-2" :messages="$errors->get('weight')" />
        </div>
    </div>

    <div>
        <x-input-label for="notes" :value="__('Notes')" />
        <textarea
            id="notes"
            name="notes"
            rows="4"
            class="mt-1 block w-full {{ $inputClasses }}"
            placeholder="{{ __('Allergies, traitements en cours, comportement…') }}"
        >{{ old('notes', $animal?->notes) }}</textarea>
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
