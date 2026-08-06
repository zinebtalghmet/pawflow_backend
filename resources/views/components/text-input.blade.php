@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-lilac-200 bg-white text-gray-900 placeholder-gray-400 focus:border-brand-400 focus:ring-brand-300 rounded-xl shadow-soft disabled:bg-lilac-50 disabled:text-gray-500']) }}>
