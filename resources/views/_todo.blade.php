<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            {{ $title ?? 'À implémenter' }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-soft rounded-card">
                <div class="p-6 text-gray-900">
                    <p class="mb-2">Cet écran n'est pas encore développé.</p>
                    @isset($story)
                        <p class="text-sm text-gray-500">Référence : {{ $story }}</p>
                    @endisset
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
