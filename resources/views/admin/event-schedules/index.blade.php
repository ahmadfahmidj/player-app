@extends('layouts.admin')
@section('title', __('Event Schedules'))

@section('content')
    <div class="animate-in fade-in duration-300 w-full max-w-6xl mx-auto space-y-4">

        <div
            class="flex flex-col md:flex-row justify-between items-center bg-[#f0f0f0] border border-gray-400 px-4 py-3 rounded shadow shadow-gray-400/20">
            <div>
                <h1 class="text-lg font-bold text-gray-800 flex items-center gap-2 shadow-sm">
                    <img src="{{ asset('favicon.svg') }}" class="w-5 h-5" alt="Logo">
                    {{ __('Event Schedules') }}
                </h1>
            </div>
            <a href="{{ route('admin.event-schedules.create') }}"
                class="mt-2 md:mt-0 bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold uppercase tracking-wider px-4 py-2 rounded shadow transition-colors">
                + {{ __('New Schedule') }}
            </a>
        </div>

        @if (session('success'))
            <div class="bg-green-100 border border-green-400 text-green-800 text-sm px-4 py-3 rounded">
                {{ session('success') }}
            </div>
        @endif

        @if (session('whatsappUrl'))
            <div class="flex flex-wrap items-center justify-between gap-3 bg-white border border-green-500 text-sm text-gray-800 px-4 py-3 rounded">
                {{ __('Let the requester know the result.') }}
                @include('admin.partials.whatsapp-link', ['url' => session('whatsappUrl')])
            </div>
        @endif

        @error('rejection_reason')
            <div class="bg-red-100 border border-red-400 text-red-700 text-sm px-4 py-3 rounded">{{ $message }}</div>
        @enderror

        @if ($pendingRequests->isNotEmpty())
            <section class="bg-gray-100 border border-gray-400 rounded shadow-md overflow-hidden">
                <h2 class="bg-yellow-100 border-b border-gray-400 text-sm font-bold text-gray-800 px-4 py-2">
                    {{ __('Awaiting approval') }} ({{ $pendingRequests->count() }})
                </h2>
                <ul class="divide-y divide-gray-300">
                    @foreach ($pendingRequests as $schedule)
                        <li id="request-{{ $schedule->id }}" class="flex flex-col lg:flex-row lg:items-center gap-3 px-4 py-3 scroll-mt-20 target:bg-orange-100">
                            <div class="flex-1 min-w-0 text-sm text-gray-700">
                                <p class="font-bold text-gray-800">{{ $schedule->title }}</p>
                                <p>{{ $schedule->channels->pluck('name')->implode(', ') }},
                                    {{ $schedule->starts_at->format('d M Y') }}, {{ $schedule->timeRange() }}</p>
                                <p>{{ __('Organizer') }}: {{ $schedule->organizer }}</p>
                                <p>{{ __('Requested by') }}: {{ $schedule->requester_name }} (+{{ $schedule->requester_phone }})</p>
                                @include('admin.partials.request-details')
                            </div>
                            <div class="flex flex-wrap items-start gap-2">
                                <form action="{{ route('admin.event-schedules.approve', $schedule) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="bg-green-700 hover:bg-green-800 text-white text-xs font-bold px-4 py-2 rounded shadow transition-colors">{{ __('Approve') }}</button>
                                </form>
                                <a href="{{ route('admin.event-schedules.edit', $schedule) }}" class="bg-gray-200 hover:bg-gray-300 border border-gray-400 text-gray-800 text-xs font-bold px-4 py-2 rounded shadow transition-colors">{{ __('Edit') }}</a>
                                <details>
                                    <summary class="list-none cursor-pointer bg-red-700 hover:bg-red-800 text-white text-xs font-bold px-4 py-2 rounded shadow transition-colors">{{ __('Reject') }}</summary>
                                    <form action="{{ route('admin.event-schedules.reject', $schedule) }}" method="POST" class="mt-2 w-64 space-y-2">
                                        @csrf
                                        @method('PATCH')
                                        <label for="rejection-reason-{{ $schedule->id }}" class="block text-xs font-bold text-gray-600">{{ __('Reason for rejection') }}</label>
                                        <textarea id="rejection-reason-{{ $schedule->id }}" name="rejection_reason" rows="3" required maxlength="500"
                                            class="w-full border border-gray-400 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400"></textarea>
                                        <button type="submit" class="bg-red-700 hover:bg-red-800 text-white text-xs font-bold px-4 py-2 rounded shadow transition-colors">{{ __('Reject request') }}</button>
                                    </form>
                                </details>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        <div class="bg-gray-100 border border-gray-400 rounded shadow-md overflow-hidden">
            @if ($schedules->isEmpty())
                <div class="p-8 text-center text-gray-500">
                    <p class="text-sm">{{ __('No event schedules yet.') }}</p>
                </div>
            @else
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-200 border-b border-gray-400">
                            <th class="text-left text-xs font-bold uppercase tracking-wider text-gray-600 px-4 py-2 align-middle">
                                {{ __('Event') }}</th>
                            <th class="text-left text-xs font-bold uppercase tracking-wider text-gray-600 px-4 py-2 align-middle">
                                {{ __('Start') }}</th>
                            <th class="text-left text-xs font-bold uppercase tracking-wider text-gray-600 px-4 py-2 align-middle">
                                {{ __('End') }}</th>
                            <th class="text-left text-xs font-bold uppercase tracking-wider text-gray-600 px-4 py-2 align-middle">
                                {{ __('Channels') }}</th>
                            <th class="text-left text-xs font-bold uppercase tracking-wider text-gray-600 px-4 py-2 align-middle">
                                {{ __('Status') }}</th>
                            <th class="px-4 py-2 align-middle"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-300">
                        @foreach ($schedules as $schedule)
                            @php
                                $now = now();
                                $isRunning = $schedule->starts_at <= $now && $schedule->ends_at >= $now;
                                $isUpcoming =
                                    !$isRunning &&
                                    $schedule->starts_at > $now &&
                                    $schedule->starts_at <= $now->copy()->addMinutes(60);
                                $isPast = $schedule->ends_at < $now;
                            @endphp
                            <tr class="hover:bg-gray-50 transition-colors">
                                <td class="px-4 py-3 align-middle">
                                    <div class="font-bold text-gray-800">{{ $schedule->title }}</div>
                                    @if ($schedule->location)
                                        <div class="text-xs text-gray-500">{{ $schedule->location }}</div>
                                    @endif
                                    @if ($schedule->requester_name)
                                        <div class="text-xs text-gray-500">{{ __('Requested by') }}: {{ $schedule->requester_name }}</div>
                                        <div class="text-xs text-gray-500">@include('admin.partials.request-details')</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-middle text-gray-700 text-xs">{{ $schedule->starts_at->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3 align-middle text-gray-700 text-xs">{{ $schedule->ends_at->format('d M Y H:i') }}
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($schedule->channels as $channel)
                                            <span
                                                class="bg-blue-100 text-blue-700 border border-blue-200 text-xs px-2 py-0.5 rounded font-medium">
                                                {{ $channel->name }}
                                            </span>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-4 py-3 align-middle">
                                    @if ($isRunning)
                                        <span
                                            class="bg-green-100 text-green-700 border border-green-300 text-xs font-bold px-2 py-0.5 rounded">
                                            {{ __('LIVE') }}
                                        </span>
                                    @elseif ($isUpcoming)
                                        <span
                                            class="bg-yellow-100 text-yellow-700 border border-yellow-300 text-xs font-bold px-2 py-0.5 rounded">
                                            {{ __('SOON') }}
                                        </span>
                                    @elseif ($isPast)
                                        <span
                                            class="bg-gray-100 text-gray-500 border border-gray-300 text-xs px-2 py-0.5 rounded">
                                            {{ __('past') }}
                                        </span>
                                    @else
                                        <span
                                            class="bg-blue-50 text-blue-600 border border-blue-200 text-xs px-2 py-0.5 rounded">
                                            {{ __('scheduled') }}
                                        </span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 align-middle text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        @if ($whatsAppUrl = $whatsApp->url($schedule))
                                            @include('admin.partials.whatsapp-link', ['url' => $whatsAppUrl])
                                        @endif
                                        <a href="{{ route('admin.event-schedules.edit', $schedule) }}"
                                            class="text-gray-500 hover:text-orange-600 transition-colors"
                                            title="{{ __('Edit') }}">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 20 20"
                                                fill="currentColor">
                                                <path
                                                    d="M17.414 2.586a2 2 0 0 0-2.828 0L7 10.172V13h2.828l7.586-7.586a2 2 0 0 0 0-2.828z" />
                                                <path fill-rule="evenodd"
                                                    d="M2 6a2 2 0 0 1 2-2h4a1 1 0 0 1 0 2H4v10h10v-4a1 1 0 1 1 2 0v4a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V6z"
                                                    clip-rule="evenodd" />
                                            </svg>
                                        </a>
                                        <form action="{{ route('admin.event-schedules.destroy', $schedule) }}"
                                            method="POST"
                                            onsubmit="event.preventDefault(); Swal.fire({ title: '{{ __('Delete this schedule?') }}', icon: 'warning', showCancelButton: true, confirmButtonColor: '#d33', confirmButtonText: '{{ __('Yes, delete it!') }}', cancelButtonText: '{{ __('Cancel') }}' }).then((result) => { if (result.isConfirmed) this.submit(); });">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-500 hover:text-red-700 transition-colors"
                                                title="{{ __('Delete') }}">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" viewBox="0 0 20 20"
                                                    fill="currentColor">
                                                    <path fill-rule="evenodd"
                                                        d="M9 2a1 1 0 0 0-.894.553L7.382 4H4a1 1 0 0 0 0 2v10a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V6a1 1 0 1 0 0-2h-3.382l-.724-1.447A1 1 0 0 0 11 2H9zM7 8a1 1 0 0 1 2 0v6a1 1 0 1 1-2 0V8zm5-1a1 1 0 0 0-1 1v6a1 1 0 1 0 2 0V8a1 1 0 0 0-1-1z"
                                                        clip-rule="evenodd" />
                                                </svg>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        @if ($rejectedRequests->isNotEmpty())
            <details class="bg-gray-100 border border-gray-400 rounded shadow-md overflow-hidden">
                <summary class="cursor-pointer text-sm font-bold text-gray-700 px-4 py-2">{{ __('Rejected requests') }} ({{ $rejectedRequests->count() }})</summary>
                <ul class="divide-y divide-gray-300 border-t border-gray-300">
                    @foreach ($rejectedRequests as $schedule)
                        <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3 text-sm text-gray-700">
                            <div>
                                <p class="font-bold text-gray-800">{{ $schedule->title }}</p>
                                <p>{{ $schedule->channels->pluck('name')->implode(', ') }},
                                    {{ $schedule->starts_at->format('d M Y') }}, {{ $schedule->timeRange() }}</p>
                                <p>{{ __('Requested by') }}: {{ $schedule->requester_name }} (+{{ $schedule->requester_phone }})</p>
                                @include('admin.partials.request-details')
                                <p>{{ __('Reason for rejection') }}: {{ $schedule->rejection_reason }}</p>
                            </div>
                            @if ($whatsAppUrl = $whatsApp->url($schedule))
                                @include('admin.partials.whatsapp-link', ['url' => $whatsAppUrl])
                            @endif
                        </li>
                    @endforeach
                </ul>
            </details>
        @endif

    </div>
@endsection
