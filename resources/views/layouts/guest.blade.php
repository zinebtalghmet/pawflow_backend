<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'PawFlow AI') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="relative min-h-screen flex flex-col justify-center items-center px-4 py-10 bg-lilac-100 overflow-hidden">

            {{-- Halos violets diffus, repris de la maquette d'inspiration. --}}
            <div class="pointer-events-none absolute -top-32 -left-24 h-80 w-80 rounded-full bg-brand-200/50 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -right-20 h-96 w-96 rounded-full bg-brand-300/40 blur-3xl"></div>

            <div class="relative z-10 flex flex-col items-center">
                <a href="/" class="flex items-center gap-3">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-brand-600 shadow-lift">
                        <x-application-logo class="h-8 w-8 fill-current text-white" />
                    </span>
                    <span class="text-2xl font-extrabold tracking-tight text-gray-900">
                        Paw<span class="text-brand-600">Flow</span>
                    </span>
                </a>

                <p class="mt-2 text-sm text-gray-500">{{ __('Le triage vétérinaire assisté par IA') }}</p>
            </div>

            <div class="relative z-10 w-full sm:max-w-md mt-8 px-7 py-8 bg-white shadow-lift rounded-card">
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
