@if ($schedule->participant_count)
    <p>{{ __('Participants') }}: {{ $schedule->participant_count }}{{ $schedule->participant_origins ? " ({$schedule->participant_origins->map->label()->implode(', ')})" : '' }}</p>
@endif
@if ($schedule->room_setups)
    <p>{{ __('Special room setup') }}: {{ $schedule->room_setups->map->label()->implode(', ') }}</p>
@endif
@if ($schedule->notes)
    <p class="whitespace-pre-line break-words">{{ __('Notes') }}: {{ $schedule->notes }}</p>
@endif
