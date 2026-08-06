{{-- US-18 / US-19 : la semaine type du vétérinaire. --}}
<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                    {{ __('Mes disponibilités') }}
                </h2>
                <p class="mt-1 text-sm text-gray-500">
                    Vos horaires de consultation servent de base aux créneaux proposés aux propriétaires.
                </p>
            </div>

            <a href="{{ route('availabilities.create') }}">
                <x-primary-button>{{ __('Ajouter un horaire') }}</x-primary-button>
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

            <div class="grid gap-4 sm:grid-cols-3">
                <div class="p-4 bg-white shadow-soft rounded-card">
                    <div class="text-sm text-gray-500">Horaires actifs</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-900">{{ $activeCount }}</div>
                </div>
                <div class="p-4 bg-white shadow-soft rounded-card">
                    <div class="text-sm text-gray-500">Créneaux par semaine</div>
                    <div class="mt-1 text-2xl font-semibold text-gray-900">{{ $weeklySlots }}</div>
                </div>
                <div class="p-4 bg-white shadow-soft rounded-card">
                    <div class="text-sm text-gray-500">Planning</div>
                    <a href="{{ route('planning.index') }}" class="mt-1 inline-block text-brand-600 hover:text-brand-800 font-medium">
                        Voir les rendez-vous &rarr;
                    </a>
                </div>
            </div>

            <div class="bg-white shadow-soft rounded-card divide-y divide-lilac-200">
                @foreach ($days as $day)
                    @php($dayAvailabilities = $availabilitiesByDay[$day->value] ?? collect())

                    <div class="p-4 sm:p-6 sm:flex sm:items-start sm:gap-6">
                        <h3 class="w-32 shrink-0 font-semibold text-gray-900">{{ $day->label() }}</h3>

                        <div class="mt-2 sm:mt-0 flex-1 space-y-3">
                            @forelse ($dayAvailabilities as $availability)
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-md border border-gray-200 px-4 py-3">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <span class="font-medium text-gray-900">
                                            {{ substr($availability->start_time, 0, 5) }} – {{ substr($availability->end_time, 0, 5) }}
                                        </span>

                                        <span class="text-sm text-gray-500">
                                            {{ $availability->consultation_duration }} min /
                                            {{ $availability->slotCount() }} créneaux
                                        </span>

                                        @if ($availability->is_active)
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-green-100 text-green-800">
                                                Actif
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold bg-gray-100 text-gray-600">
                                                Inactif
                                            </span>
                                        @endif

                                        @if ($isAdmin)
                                            <span class="text-sm text-gray-500">
                                                Dr {{ $availability->veterinarian?->full_name }}
                                            </span>
                                        @endif
                                    </div>

                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('availabilities.edit', $availability) }}"
                                           class="text-sm font-medium text-brand-600 hover:text-brand-800">
                                            Modifier
                                        </a>

                                        <form method="POST" action="{{ route('availabilities.destroy', $availability) }}"
                                              onsubmit="return confirm('Supprimer définitivement cet horaire ?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-sm font-medium text-red-600 hover:text-red-900">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-gray-400">Aucune consultation ce jour-là.</p>
                            @endforelse
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
