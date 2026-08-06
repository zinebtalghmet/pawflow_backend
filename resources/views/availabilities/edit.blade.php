{{-- US-19 : modifier un horaire existant. --}}
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ __('Modifier la disponibilité') }} — {{ $availability->day_of_week->label() }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-xl">
                    <header class="mb-6">
                        <h3 class="text-lg font-medium text-gray-900">Horaire de consultation</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Cet horaire génère actuellement {{ $availability->slotCount() }} créneaux.
                        </p>
                    </header>

                    <form method="POST" action="{{ route('availabilities.update', $availability) }}">
                        @csrf
                        @method('PATCH')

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

            <div class="p-4 sm:p-8 bg-white shadow-soft rounded-card">
                <div class="max-w-xl">
                    <header class="mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Supprimer cet horaire</h3>
                        <p class="mt-1 text-sm text-gray-600">
                            Aucun nouveau créneau ne sera proposé sur cette plage. Les rendez-vous
                            déjà attribués restent au planning.
                        </p>
                    </header>

                    <form method="POST" action="{{ route('availabilities.destroy', $availability) }}"
                          onsubmit="return confirm('Supprimer définitivement cet horaire ?');">
                        @csrf
                        @method('DELETE')
                        <x-danger-button>{{ __('Supprimer') }}</x-danger-button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
