@if ($isRunning)
    <span class="badge badge--running"><svg class="icon"><use xlink:href="#i-check" /></svg> Sedang Berlangsung</span>
@elseif ($schedule->status === \App\Support\EventScheduleStatus::Pending)
    <span class="badge badge--pending"><svg class="icon"><use xlink:href="#i-hourglass" /></svg> Menunggu</span>
@else
    <span class="badge badge--approved"><svg class="icon"><use xlink:href="#i-check" /></svg> Terjadwal</span>
@endif
