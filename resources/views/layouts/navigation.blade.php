@php
    // Navigation partagée : elle référence les routes de tous les domaines.
    // Un seul fichier pour éviter que chaque contributeur y ajoute son lien
    // en parallèle — ne pas dupliquer ces menus ailleurs.
    $user = Auth::user();
    $isVet = $user->isVeterinarian() || $user->isAdmin();
@endphp

<nav x-data="{ open: false }" class="bg-white/90 backdrop-blur border-b border-lilac-200">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-600 shadow-soft">
                            <x-application-logo class="h-6 w-6 fill-current text-white" />
                        </span>
                        <span class="hidden text-lg font-extrabold tracking-tight text-gray-900 sm:block">
                            Paw<span class="text-brand-600">Flow</span>
                        </span>
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden gap-1 sm:ms-8 sm:flex sm:items-center">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        {{ __('Tableau de bord') }}
                    </x-nav-link>

                    @if ($isVet)
                        {{-- US-20, US-21 --}}
                        <x-nav-link :href="route('planning.index')" :active="request()->routeIs('planning.*')">
                            {{ __('Planning') }}
                        </x-nav-link>

                        {{-- US-18, US-19 --}}
                        <x-nav-link :href="route('availabilities.index')" :active="request()->routeIs('availabilities.*')">
                            {{ __('Disponibilités') }}
                        </x-nav-link>
                    @else
                        {{-- US-06 --}}
                        <x-nav-link :href="route('animals.index')" :active="request()->routeIs('animals.*')">
                            {{ __('Mes animaux') }}
                        </x-nav-link>
                    @endif

                    {{-- US-12 côté propriétaire, file d'attente côté vétérinaire --}}
                    <x-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.*')">
                        {{ __('Rendez-vous') }}
                    </x-nav-link>

                    {{-- Epic 9 --}}
                    <x-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                        {{ __('Notifications') }}
                        @if ($user->unreadNotifications->isNotEmpty())
                            <span class="ms-1 inline-flex items-center justify-center px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">
                                {{ $user->unreadNotifications->count() }}
                            </span>
                        @endif
                    </x-nav-link>
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center gap-2 rounded-full border border-lilac-200 bg-white py-1.5 pe-3 ps-1.5 text-sm font-semibold leading-4 text-gray-700 shadow-soft transition duration-150 ease-in-out hover:bg-lilac-50 hover:text-brand-700 focus:outline-none">
                            <span class="flex h-8 w-8 items-center justify-center rounded-full bg-brand-100 text-xs font-bold text-brand-700">
                                {{ Str::upper(Str::substr($user->first_name, 0, 1).Str::substr($user->last_name, 0, 1)) }}
                            </span>

                            <div>{{ $user->full_name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="border-b border-lilac-200 px-4 py-2.5">
                            <p class="text-sm font-semibold text-gray-900">{{ $user->full_name }}</p>
                            <p class="text-xs font-medium text-brand-600">{{ $user->role->label() }}</p>
                        </div>

                        <x-dropdown-link :href="route('profile.edit')">
                            {{ __('Profil') }}
                        </x-dropdown-link>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                {{ __('Déconnexion') }}
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 hover:text-gray-500 hover:bg-gray-100 focus:outline-none focus:bg-gray-100 focus:text-gray-500 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                {{ __('Tableau de bord') }}
            </x-responsive-nav-link>

            @if ($isVet)
                <x-responsive-nav-link :href="route('planning.index')" :active="request()->routeIs('planning.*')">
                    {{ __('Planning') }}
                </x-responsive-nav-link>
                <x-responsive-nav-link :href="route('availabilities.index')" :active="request()->routeIs('availabilities.*')">
                    {{ __('Disponibilités') }}
                </x-responsive-nav-link>
            @else
                <x-responsive-nav-link :href="route('animals.index')" :active="request()->routeIs('animals.*')">
                    {{ __('Mes animaux') }}
                </x-responsive-nav-link>
            @endif

            <x-responsive-nav-link :href="route('appointments.index')" :active="request()->routeIs('appointments.*')">
                {{ __('Rendez-vous') }}
            </x-responsive-nav-link>

            <x-responsive-nav-link :href="route('notifications.index')" :active="request()->routeIs('notifications.*')">
                {{ __('Notifications') }}
            </x-responsive-nav-link>
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800">{{ $user->full_name }}</div>
                <div class="font-medium text-sm text-gray-500">{{ $user->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    {{ __('Profil') }}
                </x-responsive-nav-link>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        {{ __('Déconnexion') }}
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
