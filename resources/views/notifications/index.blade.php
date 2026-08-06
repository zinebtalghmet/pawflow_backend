@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $notifications */
    /** @var int $unreadCount */

    // Les notifications de chaque domaine posent la même clé badge_color.
    $palette = [
        'red' => 'bg-red-100 text-red-800',
        'orange' => 'bg-orange-100 text-orange-800',
        'yellow' => 'bg-yellow-100 text-yellow-800',
        'green' => 'bg-green-100 text-green-800',
        'blue' => 'bg-blue-100 text-blue-800',
        'indigo' => 'bg-indigo-100 text-indigo-800',
        'gray' => 'bg-gray-100 text-gray-700',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                {{ __('Notifications') }}
            </h2>

            @if ($unreadCount > 0)
                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-semibold text-red-800">
                    {{ trans_choice(':count non lue|:count non lues', $unreadCount, ['count' => $unreadCount]) }}
                </span>
            @endif
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    class="flex items-start justify-between gap-4 rounded-lg border border-green-200 bg-green-50 p-4 text-sm text-green-800"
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

            <div class="bg-white shadow sm:rounded-lg">
                @if ($notifications->isEmpty())
                    <div class="p-6 sm:p-8 text-center">
                        <h3 class="text-lg font-medium text-gray-900">{{ __('Aucune notification pour le moment') }}</h3>
                        <p class="mt-2 text-sm text-gray-600">
                            {{ __('Les changements de rendez-vous, les urgences et les rappels de vaccination apparaîtront ici.') }}
                        </p>
                    </div>
                @else
                    <ul class="divide-y divide-gray-100">
                        @foreach ($notifications as $notification)
                            @php
                                $data = $notification->data;
                                $isUnread = $notification->read_at === null;
                                $badge = $palette[$data['badge_color'] ?? 'gray'] ?? $palette['gray'];
                            @endphp

                            <li class="flex flex-wrap items-start justify-between gap-4 p-4 sm:p-6 {{ $isUnread ? 'bg-indigo-50/40' : '' }}">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($isUnread)
                                            <span class="inline-block h-2 w-2 rounded-full bg-indigo-600" aria-hidden="true"></span>
                                        @endif

                                        <h3 class="text-sm font-semibold text-gray-900">
                                            {{ $data['title'] ?? __('Notification') }}
                                        </h3>

                                        @isset($data['status_label'])
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge }}">
                                                {{ $data['status_label'] }}
                                            </span>
                                        @endisset

                                        @isset($data['priority_label'])
                                            <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge }}">
                                                {{ $data['priority_label'] }}
                                            </span>
                                        @endisset
                                    </div>

                                    <p class="mt-1 text-sm text-gray-700">
                                        {{ $data['message'] ?? '' }}
                                    </p>

                                    @if (! empty($data['red_flags']))
                                        <div class="mt-2 flex flex-wrap gap-2">
                                            @foreach ((array) $data['red_flags'] as $flag)
                                                <span class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                                                    {{ $flag }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    <p class="mt-2 text-xs text-gray-500">
                                        {{ $notification->created_at->format('d/m/Y H:i') }}
                                        · {{ $notification->created_at->diffForHumans() }}
                                    </p>
                                </div>

                                <div class="flex shrink-0 items-center gap-3">
                                    @isset($data['url'])
                                        <a href="{{ $data['url'] }}" class="text-sm text-indigo-600 underline hover:text-indigo-800">
                                            {{ __('Consulter') }}
                                        </a>
                                    @endisset

                                    @if ($isUnread)
                                        <form method="post" action="{{ route('notifications.read', $notification->id) }}">
                                            @csrf
                                            @method('patch')

                                            <x-secondary-button type="submit">
                                                {{ __('Marquer comme lue') }}
                                            </x-secondary-button>
                                        </form>
                                    @else
                                        <span class="text-xs text-gray-400">{{ __('Lue') }}</span>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            @if ($notifications->hasPages())
                <div>
                    {{ $notifications->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
