{{-- US-10 : le propriétaire décrit le problème. Il ne choisit ni vétérinaire
     ni créneau : l'IA analyse le motif et le cabinet propose un horaire (§5). --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Demander un rendez-vous') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow sm:rounded-lg">
                @if ($animals->isEmpty())
                    <div class="text-gray-700">
                        <p class="font-medium">{{ __("Vous n'avez encore enregistré aucun animal.") }}</p>
                        <p class="mt-2 text-sm text-gray-600">
                            {{ __('Un rendez-vous est toujours lié à un animal : commencez par en ajouter un.') }}
                        </p>
                        <a href="{{ route('animals.create') }}"
                           class="mt-4 inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 transition">
                            {{ __('Ajouter un animal') }}
                        </a>
                    </div>
                @else
                    <header>
                        <h2 class="text-lg font-medium text-gray-900">{{ __('Votre demande') }}</h2>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ __("Décrivez ce que vous observez. Votre demande est analysée automatiquement afin d'estimer son degré d'urgence, puis un créneau vous est proposé. Le vétérinaire garde la décision finale.") }}
                        </p>
                    </header>

                    <form method="POST" action="{{ route('appointments.store') }}" class="mt-6 space-y-6">
                        @csrf

                        <div>
                            <x-input-label for="animal_id" :value="__('Animal concerné')" />
                            <select id="animal_id" name="animal_id" required
                                    class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">
                                <option value="">{{ __('— Choisissez un animal —') }}</option>
                                @foreach ($animals as $animal)
                                    <option value="{{ $animal->id }}" @selected(old('animal_id') == $animal->id)>
                                        {{ $animal->name }} ({{ $animal->species }})
                                    </option>
                                @endforeach
                            </select>
                            <x-input-error class="mt-2" :messages="$errors->get('animal_id')" />
                        </div>

                        <div>
                            <x-input-label for="reason" :value="__('Motif de consultation')" />
                            <textarea id="reason" name="reason" rows="5" required
                                      placeholder="{{ __('Ex. : mon chien boite de la patte arrière depuis deux jours et gémit quand je le touche.') }}"
                                      class="mt-1 block w-full border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 rounded-md shadow-sm">{{ old('reason') }}</textarea>
                            <p class="mt-1 text-xs text-gray-500">
                                {{ __('Symptômes observés, depuis quand, état général de votre animal.') }}
                            </p>
                            <x-input-error class="mt-2" :messages="$errors->get('reason')" />
                        </div>

                        <div>
                            <x-input-label for="preferred_date" :value="__('Date souhaitée (facultatif)')" />
                            <x-text-input id="preferred_date" name="preferred_date" type="date" class="mt-1 block w-full"
                                          :value="old('preferred_date')" min="{{ now()->toDateString() }}" />
                            <p class="mt-1 text-xs text-gray-500">
                                {{ __("Simple préférence : une urgence sera programmée le jour même, quelle que soit la date demandée.") }}
                            </p>
                            <x-input-error class="mt-2" :messages="$errors->get('preferred_date')" />
                        </div>

                        <div class="flex items-center gap-4">
                            <x-primary-button>{{ __('Envoyer la demande') }}</x-primary-button>

                            <a href="{{ route('appointments.index') }}" class="text-sm text-gray-600 hover:text-gray-900">
                                {{ __('Annuler') }}
                            </a>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
