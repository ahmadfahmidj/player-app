@php
    $photoUrl = $schedule->channels->where('is_room', true)->pluck('photo_url')->filter()->first();
@endphp
<div data-rotate="{{ $group }}" class="slot {{ $loop->first ? 'is-active' : '' }}">
    @if ($photoUrl)
        <img class="slot-photo" src="{{ $photoUrl }}" alt="">
    @else
        <div class="slot-photo slot-photo--empty"><svg class="icon"><use xlink:href="#i-door" /></svg></div>
    @endif
    <div class="slot-body">
        <div class="slot-head">
            <div class="slot-room">{{ $schedule->roomNames() }}</div>
            @include('schedule.partials.badge')
        </div>
        <div class="slot-line slot-line--time">
            <svg class="icon"><use xlink:href="#i-clock" /></svg>
            <span>{{ $schedule->timeRange() }}</span>
        </div>
        @unless ($schedule->starts_at->isToday())
            <div class="slot-line">
                <svg class="icon"><use xlink:href="#i-calendar" /></svg>
                <span>{{ $schedule->starts_at->locale('id')->translatedFormat('l, d M Y') }}</span>
            </div>
        @endunless
        @if ($schedule->organizer)
            <div class="slot-line">
                <svg class="icon"><use xlink:href="#i-people" /></svg>
                <span>{{ $schedule->organizer }}</span>
            </div>
        @endif
        <div class="slot-line">
            <svg class="icon"><use xlink:href="#i-note" /></svg>
            <span>{{ $schedule->title }}</span>
        </div>
    </div>
</div>
