{{-- US-21 : voir les urgences, et les voir tout de suite. --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-red-700 leading-tight uppercase tracking-wide">
                    {{ __('Urgences') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Cas signalés comme urgents par l'analyse IA ou par un vétérinaire.
                </p>
            </div>

            <a href="{{ route('planning.index') }}"
               class="px-3 py-2 text-sm font-medium rounded-md border border-gray-300 bg-white text-gray-700 hover:bg-gray-50">
                &larr; Retour au planning
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if (session('status'))
                <div class="p-4 bg-green-50 border border-green-200 text-green-800 rounded-lg text-sm">
                    {{ session('status') }}
                </div>
            @endif

            @if ($veterinarians->isNotEmpty())
                <form method="GET" action="{{ route('planning.emergencies') }}"
                      class="flex flex-wrap items-end gap-3 bg-white p-4 shadow-soft rounded-card">
                    <div>
                        <x-input-label for="veterinarian_filter" value="Vétérinaire" />
                        <select id="veterinarian_filter" name="veterinarian_id"
                                class="mt-1 block w-64 border-gray-300 focus:border-brand-500 focus:ring-brand-500 rounded-md shadow-sm">
                            <option value="">Tout le cabinet</option>
                            @foreach ($veterinarians as $veterinarian)
                                <option value="{{ $veterinarian->id }}" @selected($veterinarianId === $veterinarian->id)>
                                    {{ $veterinarian->full_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-primary-button>Filtrer</x-primary-button>
                </form>
            @endif

            <section class="rounded-lg border-2 border-red-500 bg-red-50 p-4 sm:p-6">
                <header class="flex items-center justify-between gap-4">
                    <h3 class="text-lg font-bold uppercase tracking-wide text-red-700">
                        À prendre en charge
                    </h3>
                    <span class="rounded-full bg-red-600 px-3 py-1 text-sm font-bold text-white">
                        {{ $pending->count() }}
                    </span>
                </header>

                <div class="mt-4 space-y-4">
                    @forelse ($pending as $appointment)
                        @include('planning.partials.appointment-card', [
                            'appointment' => $appointment,
                            'highlight' => true,
                        ])
                    @empty
                        <p class="text-sm text-red-700">
                            Aucune urgence en attente. Le planning est sous contrôle.
                        </p>
                    @endforelse
                </div>
            </section>

            @if ($handled->isNotEmpty())
                <section class="bg-white shadow-soft rounded-card p-4 sm:p-6">
                    <h3 class="font-semibold text-gray-900">Urgences déjà traitées</h3>

                    <div class="mt-4 space-y-4">
                        @foreach ($handled as $appointment)
                            @include('planning.partials.appointment-card', [
                                'appointment' => $appointment,
                                'highlight' => false,
                            ])
                        @endforeach
                    </div>
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
