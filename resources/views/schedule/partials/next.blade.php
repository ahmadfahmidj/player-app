<div class="next">
    @if ($schedule->roomPhotoUrl())
        <img class="next-photo" src="{{ $schedule->roomPhotoUrl() }}" alt="">
    @else
        <div class="next-photo next-photo--empty"><svg class="icon"><use xlink:href="#i-door" /></svg></div>
    @endif
    <div class="next-body">
        <div class="next-room">{{ $schedule->roomNames() }}</div>
        <div class="next-line next-line--time">
            <svg class="icon"><use xlink:href="#i-clock" /></svg>
            <span>{{ $schedule->timeRange() }}</span>
        </div>
        <div class="next-line">
            <svg class="icon"><use xlink:href="#i-calendar" /></svg>
            <span>{{ $schedule->starts_at->isToday() ? 'Hari ini' : $schedule->starts_at->locale('id')->translatedFormat('l, d M Y') }}</span>
        </div>
        @if ($schedule->organizer)
            <div class="next-line">
                <svg class="icon"><use xlink:href="#i-people" /></svg>
                <span>{{ $schedule->organizer }}</span>
            </div>
        @endif
        <div class="next-line">
            <svg class="icon"><use xlink:href="#i-note" /></svg>
            <span>{{ $schedule->title }}</span>
        </div>
        @include('schedule.partials.badge')
    </div>
</div>
<div class="countdown" data-start="{{ $schedule->starts_at->timestamp }}"></div>
