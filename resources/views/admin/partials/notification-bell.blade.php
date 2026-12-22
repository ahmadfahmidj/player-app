{{-- admin.js replaces the elements marked with data-bell-part when a request arrives --}}
<div id="notification-bell" class="relative" data-url="{{ route('admin.notifications') }}"
    data-read-all-url="{{ route('admin.notifications.read-all') }}">
    <button type="button" id="notification-bell-toggle" aria-expanded="false" aria-controls="notification-panel"
        class="relative flex items-center p-1.5 bg-gray-200 text-gray-700 rounded border border-gray-400 hover:bg-gray-300 transition-all shadow-sm">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6 6 0 10-12 0v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
        </svg>
        <span class="sr-only">{{ __('Notifications') }}</span>
        <span id="notification-count" data-bell-part data-count="{{ $unreadCount }}" {{ $unreadCount ? '' : 'hidden' }}
            class="absolute -top-2 -right-2 bg-red-600 text-white text-[10px] font-bold leading-none rounded-full px-1.5 py-1">{{ $unreadCount > 99 ? '99+' : $unreadCount }}<span
                class="sr-only"> {{ __('unread') }}</span></span>
    </button>

    <div id="notification-panel" hidden
        class="absolute right-0 top-full mt-2 w-96 max-w-[calc(100vw-2rem)] bg-white border border-gray-400 rounded shadow-xl overflow-hidden text-sm text-gray-700">
        <div class="flex items-center justify-between gap-2 min-h-10 bg-gray-100 border-b border-gray-300 px-4 py-2">
            <h2 class="font-bold text-gray-800">{{ __('Notifications') }}</h2>
            <button type="button" id="notification-read-all" data-bell-part {{ $unreadCount ? '' : 'hidden' }}
                class="text-xs font-bold text-blue-700 hover:underline">{{ __('Mark all as read') }}</button>
        </div>
        <ul id="notification-list" data-bell-part class="max-h-96 overflow-y-auto divide-y divide-gray-200">
            @forelse ($notifications as $notification)
                <li>
                    <form action="{{ route('admin.notifications.read', $notification->id) }}" method="POST"
                        data-schedule-id="{{ $notification->data['schedule_id'] }}">
                        @csrf
                        @method('PATCH')
                        <button type="submit"
                            class="flex w-full items-start gap-3 px-4 py-3 text-left transition-colors {{ $notification->unread() ? 'bg-orange-50 hover:bg-orange-100' : 'hover:bg-gray-100' }}">
                            <span class="mt-1.5 size-2 shrink-0 rounded-full {{ $notification->unread() ? 'bg-orange-600' : '' }}"></span>
                            <span class="min-w-0 flex-1">
                                @if ($notification->unread())
                                    <span class="sr-only">{{ __('unread') }}: </span>
                                @endif
                                <span class="break-words line-clamp-2 {{ $notification->unread() ? 'font-bold text-gray-900' : 'text-gray-700' }}">{{ $notification->data['requester_name'] }} ({{ $notification->data['organizer'] }}) {{ __('requested a schedule') }}: {{ $notification->data['title'] }}</span>
                                <span class="block text-xs text-gray-600">{{ $notification->data['room'] }}, {{ $notification->data['date'] }}, {{ $notification->data['time'] }}</span>
                                <span class="block text-xs {{ $notification->unread() ? 'font-bold text-orange-700' : 'text-gray-500' }}">{{ $notification->created_at->diffForHumans() }}</span>
                            </span>
                        </button>
                    </form>
                </li>
            @empty
                <li class="px-4 py-8 text-center text-gray-500">{{ __('No notifications yet.') }}</li>
            @endforelse
        </ul>
    </div>
</div>
