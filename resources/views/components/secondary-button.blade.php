{{-- Bouton pilule discret : action secondaire, annulation. --}}
<button {{ $attributes->merge(['type' => 'button', 'class' => 'inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-white border border-lilac-200 rounded-full font-semibold text-sm text-gray-700 shadow-soft hover:bg-lilac-50 hover:text-brand-700 focus:outline-none focus:ring-2 focus:ring-brand-300 focus:ring-offset-2 disabled:opacity-50 transition duration-150 ease-in-out']) }}>
    {{ $slot }}
</button>
