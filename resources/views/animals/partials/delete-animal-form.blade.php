{{-- US-08 : suppression d'un animal, confirmée dans une modale. --}}
<section class="space-y-6">
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Supprimer cet animal') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('La suppression est définitive : le dossier médical, le carnet de vaccination et les rendez-vous liés à cet animal seront également supprimés.') }}
        </p>
    </header>

    <x-danger-button
        x-data=""
        x-on:click.prevent="$dispatch('open-modal', 'confirm-animal-deletion')"
    >{{ __('Supprimer') }}</x-danger-button>

    <x-modal name="confirm-animal-deletion" focusable>
        <form method="post" action="{{ route('animals.destroy', $animal) }}" class="p-6">
            @csrf
            @method('delete')

            <h2 class="text-lg font-medium text-gray-900">
                {{ __('Voulez-vous vraiment supprimer :name ?', ['name' => $animal->name]) }}
            </h2>

            <p class="mt-1 text-sm text-gray-600">
                {{ __('Cette action est irréversible. Tout l\'historique médical de l\'animal sera perdu.') }}
            </p>

            <div class="mt-6 flex justify-end">
                <x-secondary-button x-on:click="$dispatch('close')">
                    {{ __('Annuler') }}
                </x-secondary-button>

                <x-danger-button class="ms-3">
                    {{ __('Supprimer définitivement') }}
                </x-danger-button>
            </div>
        </form>
    </x-modal>
</section>
