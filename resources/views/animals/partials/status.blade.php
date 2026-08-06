@if (session('status'))
    <div
        x-data="{ show: true }"
        x-show="show"
        x-transition
        class="mb-6 flex items-start justify-between gap-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
        role="status"
    >
        <span>{{ session('status') }}</span>

        <button
            type="button"
            x-on:click="show = false"
            class="text-green-600 hover:text-green-900 focus:outline-none"
            aria-label="{{ __('Fermer') }}"
        >&times;</button>
    </div>
@endif
