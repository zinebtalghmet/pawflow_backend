{{--
    Champs communs à la création (US-18) et à la modification (US-19).
    Attend : $days, $veterinarians, et $availability (null en création).
--}}
@php($availability = $availability ?? null)

<div class="space-y-6">
    @if ($veterinarians->isNotEmpty())
        <div>
            <x-input-label for="veterinarian_id" value="Vétérinaire" />
            <select id="veterinarian_id" name="veterinarian_id"
                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                <option value="">— Sélectionner —</option>
                @foreach ($veterinarians as $veterinarian)
                    <option value="{{ $veterinarian->id }}"
                        @selected(old('veterinarian_id', $availability?->veterinarian_id) == $veterinarian->id)>
                        {{ $veterinarian->full_name }}
                    </option>
                @endforeach
            </select>
            <x-input-error class="mt-2" :messages="$errors->get('veterinarian_id')" />
        </div>
    @endif

    <div>
        <x-input-label for="day_of_week" value="Jour de la semaine" />
        <select id="day_of_week" name="day_of_week"
                class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
            @foreach ($days as $day)
                <option value="{{ $day->value }}"
                    @selected(old('day_of_week', $availability?->day_of_week?->value) === $day->value)>
                    {{ $day->label() }}
                </option>
            @endforeach
        </select>
        <x-input-error class="mt-2" :messages="$errors->get('day_of_week')" />
    </div>

    <div class="grid gap-6 sm:grid-cols-2">
        <div>
            <x-input-label for="start_time" value="Heure de début" />
            <x-text-input id="start_time" name="start_time" type="time" class="mt-1 block w-full"
                          :value="old('start_time', $availability ? substr($availability->start_time, 0, 5) : '09:00')"
                          required />
            <x-input-error class="mt-2" :messages="$errors->get('start_time')" />
        </div>

        <div>
            <x-input-label for="end_time" value="Heure de fin" />
            <x-text-input id="end_time" name="end_time" type="time" class="mt-1 block w-full"
                          :value="old('end_time', $availability ? substr($availability->end_time, 0, 5) : '17:00')"
                          required />
            <x-input-error class="mt-2" :messages="$errors->get('end_time')" />
        </div>
    </div>

    <div>
        <x-input-label for="consultation_duration" value="Durée d'une consultation (minutes)" />
        <x-text-input id="consultation_duration" name="consultation_duration" type="number"
                      min="5" max="240" step="5" class="mt-1 block w-full sm:w-40"
                      :value="old('consultation_duration', $availability?->consultation_duration ?? 30)"
                      required />
        <p class="mt-1 text-sm text-gray-500">
            La plage horaire est découpée en créneaux de cette durée.
        </p>
        <x-input-error class="mt-2" :messages="$errors->get('consultation_duration')" />
    </div>

    <div>
        <label for="is_active" class="inline-flex items-center">
            {{-- Sans ce champ caché, une case décochée n'est pas envoyée. --}}
            <input type="hidden" name="is_active" value="0">
            <input id="is_active" type="checkbox" name="is_active" value="1"
                   class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500"
                   @checked(old('is_active', $availability?->is_active ?? true))>
            <span class="ms-2 text-sm text-gray-700">
                Horaire actif (décochez pour le suspendre sans le supprimer)
            </span>
        </label>
        <x-input-error class="mt-2" :messages="$errors->get('is_active')" />
    </div>
</div>
