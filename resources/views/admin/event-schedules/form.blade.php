@extends('layouts.admin')
@section('title', isset($eventSchedule) ? __('Edit Event Schedule') : __('New Event Schedule'))

@php
    $choiceFields = [
        'participant_origins' => [
            'label' => __('Participant origin'),
            'options' => \App\Support\ParticipantOrigin::cases(),
            'selected' => ($eventSchedule ?? null)?->participant_origins,
        ],
        'room_setups' => [
            'label' => __('Special room setup'),
            'options' => \App\Support\RoomSetup::cases(),
            'selected' => ($eventSchedule ?? null)?->room_setups,
        ],
    ];
@endphp

@section('content')
    <div class="animate-in fade-in duration-300 w-full max-w-2xl mx-auto space-y-4">

        <div class="flex items-center bg-[#f0f0f0] border border-gray-400 px-4 py-3 rounded shadow shadow-gray-400/20">
            <h1 class="text-lg font-bold text-gray-800 flex items-center gap-2 shadow-sm">
                <img src="{{ asset('favicon.svg') }}" class="w-5 h-5" alt="Logo">
                {{ isset($eventSchedule) ? __('Edit Event Schedule') : __('New Event Schedule') }}
            </h1>
        </div>

        <div class="bg-gray-100 border border-gray-400 rounded shadow-md p-6">

            @if ($errors->any())
                <div class="bg-red-100 border border-red-400 text-red-700 text-sm px-4 py-3 rounded mb-4">
                    <ul class="list-disc list-inside space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form
                action="{{ isset($eventSchedule) ? route('admin.event-schedules.update', $eventSchedule) : route('admin.event-schedules.store') }}"
                method="POST" class="space-y-4">
                @csrf
                @if (isset($eventSchedule))
                    @method('PUT')
                @endif

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                        {{ __('Title') }} <span class="text-red-500">*</span>
                    </label>
                    <input type="text" name="title" value="{{ old('title', $eventSchedule->title ?? '') }}"
                        class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner"
                        required maxlength="200" placeholder="{{ __('Event title') }}">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">{{ __('Location') }}</label>
                        <input type="text" name="location"
                            value="{{ old('location', $eventSchedule->location ?? '') }}"
                            class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner"
                            maxlength="100" placeholder="{{ __('e.g. Gedung Serbaguna') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">{{ __('Subtitle') }}</label>
                        <input type="text" name="subtitle"
                            value="{{ old('subtitle', $eventSchedule->subtitle ?? '') }}"
                            class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner"
                            maxlength="100" placeholder="{{ __('e.g. Sesi Pleno') }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">{{ __('Time Display') }}</label>
                        <input type="text" name="time_display"
                            value="{{ old('time_display', $eventSchedule->time_display ?? '') }}"
                            class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner"
                            maxlength="100" placeholder="{{ __('e.g. 08:00 - 10:00 WIB') }}">
                    </div>
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">{{ __('Organizer') }}</label>
                        <input type="text" name="organizer"
                            value="{{ old('organizer', $eventSchedule->organizer ?? '') }}"
                            class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner"
                            maxlength="200" placeholder="{{ __('Organizing committee name') }}">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label for="starts_at_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            {{ __('Start Date & Time') }} <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-[1fr_7rem] gap-2">
                            <x-picker-field type="date" name="starts_at_date" :label="__('Start date')"
                                :value="old('starts_at_date', isset($eventSchedule) ? $eventSchedule->starts_at->format('d/m/Y') : '')"
                                required
                                class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner" />
                            <x-picker-field type="time" name="starts_at_time" :label="__('Start time')"
                                :value="old('starts_at_time', isset($eventSchedule) ? $eventSchedule->starts_at->format('H:i') : '')"
                                date="starts_at_date" required
                                class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner" />
                        </div>
                    </div>
                    <div>
                        <label for="ends_at_date" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">
                            {{ __('End Date & Time') }} <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-[1fr_7rem] gap-2">
                            <x-picker-field type="date" name="ends_at_date" :label="__('End date')"
                                :value="old('ends_at_date', isset($eventSchedule) ? $eventSchedule->ends_at->format('d/m/Y') : '')"
                                after="starts_at_date" required
                                class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner" />
                            <x-picker-field type="time" name="ends_at_time" :label="__('End time')"
                                :value="old('ends_at_time', isset($eventSchedule) ? $eventSchedule->ends_at->format('H:i') : '')"
                                date="ends_at_date" after="starts_at_time" required
                                class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner" />
                        </div>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">
                        {{ __('Channels') }} <span class="text-red-500">*</span>
                    </label>
                    <div class="space-y-2">
                        @foreach ($channels as $channel)
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="channel_ids[]" value="{{ $channel->id }}"
                                    {{ in_array($channel->id, old('channel_ids', $selectedChannelIds ?? [])) ? 'checked' : '' }}
                                    class="rounded border-gray-400 text-orange-500 focus:ring-orange-400">
                                <span class="text-sm text-gray-700">
                                    {{ $channel->name }}
                                    @if ($channel->is_main)
                                        <span class="text-xs text-gray-400">({{ __('main') }})</span>
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div>
                    <label for="participant_count" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">{{ __('Participants') }}</label>
                    <input id="participant_count" type="number" name="participant_count"
                        value="{{ old('participant_count', $eventSchedule->participant_count ?? '') }}"
                        class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner"
                        min="1" max="9999" step="1" inputmode="numeric" placeholder="{{ __('e.g. 25') }}">
                </div>

                @foreach ($choiceFields as $name => $field)
                    @php
                        $selected = (array) old($name, $field['selected']?->map->value->all());
                    @endphp
                    <fieldset data-choices>
                        <legend class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-2">{{ $field['label'] }}</legend>
                        {{-- Sent when nothing is checked, so that the earlier choices are cleared. --}}
                        <input type="hidden" name="{{ $name }}" value="">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                            @foreach ($field['options'] as $option)
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" name="{{ $name }}[]" value="{{ $option->value }}" @checked(in_array($option->value, $selected, true))
                                        @if ($option === \App\Support\RoomSetup::None) data-exclusive @endif
                                        class="rounded border-gray-400 text-orange-500 focus:ring-orange-400">
                                    <span class="text-sm text-gray-700">{{ $option->label() }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach

                <div>
                    <label for="notes" class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1">{{ __('Notes') }}</label>
                    <textarea id="notes" name="notes" rows="3" maxlength="1000"
                        class="w-full border border-gray-300 bg-white rounded px-3 py-2 text-sm focus:outline-none focus:border-orange-400 shadow-inner">{{ old('notes', $eventSchedule->notes ?? '') }}</textarea>
                </div>

                <div class="flex items-center justify-between pt-4 border-t border-gray-300">
                    <a href="{{ route('admin.event-schedules.index') }}"
                        class="text-xs font-bold text-gray-500 hover:text-gray-700 uppercase tracking-wider transition-colors">
                        &larr; {{ __('Cancel') }}
                    </a>
                    <button type="submit"
                        class="bg-orange-500 hover:bg-orange-600 text-white text-xs font-bold uppercase tracking-wider px-6 py-2 rounded shadow transition-colors">
                        {{ isset($eventSchedule) ? __('Update Schedule') : __('Create Schedule') }}
                    </button>
                </div>

            </form>

            <x-picker-dialogs accent="orange" />
        </div>

    </div>
@endsection
