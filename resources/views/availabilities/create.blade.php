{{-- US-18 : définir un horaire de consultation. --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Ajouter un horaire') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-xl">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900">Nouvel horaire de consultation</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Indiquez une plage par jour de la semaine. Deux plages du même jour ne
                            peuvent pas se chevaucher.
                        </p>
                    </header>

                    <form method="POST" action="{{ route('availabilities.store') }}">
                        @csrf

                        @include('availabilities.partials.form')

                        <div class="mt-6 flex items-center gap-4">
                            <x-primary-button>{{ __('Enregistrer') }}</x-primary-button>

                            <a href="{{ route('availabilities.index') }}"
                               class="text-sm text-gray-600 hover:text-gray-900">
                                Annuler
                            </a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
