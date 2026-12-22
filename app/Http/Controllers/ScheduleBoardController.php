<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\Setting;
use App\Support\EventScheduleStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\View\View;

class ScheduleBoardController extends Controller
{
    private const MAX_UPCOMING = 30;

    /**
     * The public meeting room board. Requests awaiting approval are listed too, but never count as using a room.
     */
    public function __invoke(): View
    {
        $running = $this->roomSchedules()->approved()->currentlyRunning()->get();

        $upcoming = $this->roomSchedules()
            ->where('status', '!=', EventScheduleStatus::Rejected)
            ->where('starts_at', '>', now())
            ->limit(self::MAX_UPCOMING)
            ->get();

        $next = $upcoming->take(1);

        $logoPath = Setting::get((int) Channel::query()->where('is_main', true)->value('id'), 'logo_path');
        $logoUrl = $logoPath ? asset('storage/'.$logoPath) : asset('favicon.svg');

        return view('schedule.board', compact('running', 'next', 'upcoming', 'logoUrl'));
    }

    /** @return Builder<EventSchedule> */
    private function roomSchedules(): Builder
    {
        return EventSchedule::query()
            ->with('channels')
            ->whereHas('channels', fn (Builder $query) => $query->rooms())
            ->orderBy('starts_at')
            ->orderBy('id');
    }
}
