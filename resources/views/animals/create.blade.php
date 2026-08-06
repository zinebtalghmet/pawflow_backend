<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Ajouter un animal') }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-3xl">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900">
                            {{ __('Nouvel animal') }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Renseignez les informations de votre animal pour pouvoir demander un rendez-vous et suivre son dossier médical.') }}
                        </p>
                    </header>

                    @include('animals.partials.form', [
                        'animal' => null,
                        'action' => route('animals.store'),
                        'method' => 'post',
                        'submit' => __('Enregistrer'),
                        'cancel' => route('animals.index'),
                    ])
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
