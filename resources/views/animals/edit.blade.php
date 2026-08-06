<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Modifier') }} {{ $animal->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-3xl">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900">
                            {{ __('Informations de l\'animal') }}
                        </h3>

                        <p class="mt-1 text-sm text-gray-600">
                            {{ __('Mettez à jour la fiche pour que le vétérinaire dispose de données exactes.') }}
                        </p>
                    </header>

                    @include('animals.partials.form', [
                        'animal' => $animal,
                        'action' => route('animals.update', $animal),
                        'method' => 'patch',
                        'submit' => __('Enregistrer les modifications'),
                        'cancel' => route('animals.show', $animal),
                    ])
                </div>
            </div>

            @can('delete', $animal)
                <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                    <div class="max-w-3xl">
                        @include('animals.partials.delete-animal-form', ['animal' => $animal])
                    </div>
                </div>
            @endcan
        </div>
    </div>
</x-app-layout>
