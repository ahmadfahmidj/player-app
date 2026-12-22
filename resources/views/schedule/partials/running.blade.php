<div data-rotate="running" data-start="{{ $schedule->starts_at->timestamp }}" data-end="{{ $schedule->ends_at->timestamp }}" class="slot {{ $loop->first ? 'is-active' : '' }}">
    <div class="screen">
        @if ($schedule->roomPhotoUrl())
            <img class="screen-photo" src="{{ $schedule->roomPhotoUrl() }}" alt="">
            <div class="screen-shade"></div>
        @else
            <div class="screen-door"><svg class="icon"><use xlink:href="#i-door" /></svg></div>
        @endif
        <span class="badge badge--running"><span class="badge-dot"></span> Sedang berlangsung</span>
        <div class="screen-text">
            <div class="screen-room">{{ $schedule->roomNames() }}</div>
            <div class="screen-title">{{ $schedule->title }}</div>
            @if ($schedule->organizer)
                <div class="screen-organizer">{{ $schedule->organizer }}</div>
            @endif
        </div>
    </div>
    <div class="transport">
        @if ($loop->count > 1)
            <button type="button" data-move="-1" aria-label="Ruang sebelumnya"><svg class="icon"><use xlink:href="#i-previous" /></svg></button>
            <button type="button" data-move="1" aria-label="Ruang selanjutnya"><svg class="icon"><use xlink:href="#i-following" /></svg></button>
            <span class="transport-count">{{ $loop->iteration }} dari {{ $loop->count }}</span>
        @endif
        <span>{{ $schedule->starts_at->format('H.i') }}</span>
        <div class="seek"><div class="seek-fill"></div></div>
        <span>{{ $schedule->ends_at->format('H.i') }}</span>
        <span class="transport-left"></span>
    </div>
</div>
