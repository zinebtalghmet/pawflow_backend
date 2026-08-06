{{-- Bouton pilule violet : action principale de l'écran. --}}
<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-brand-600 border border-transparent rounded-full font-semibold text-sm text-white shadow-soft hover:bg-brand-700 focus:bg-brand-700 active:bg-brand-800 focus:outline-none focus:ring-2 focus:ring-brand-400 focus:ring-offset-2 disabled:opacity-50 transition duration-150 ease-in-out']) }}>
    {{ $slot }}
</button>
