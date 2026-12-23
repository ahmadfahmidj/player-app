<?php

namespace App\Http\Controllers;

use App\Events\ScheduleRequested;
use App\Http\Requests\ScheduleRequestRequest;
use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\User;
use App\Notifications\NewScheduleRequest;
use App\Support\EventScheduleStatus;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

class ScheduleRequestController extends Controller
{
    public function create(): View
    {
        $rooms = Channel::query()->rooms()->orderBy('name')->get();

        $bookings = EventSchedule::query()->inRooms()
            ->where('status', '!=', EventScheduleStatus::Rejected)
            ->where('ends_at', '>', now())
            ->get();

        return view('schedule.request', compact('rooms', 'bookings'));
    }

    public function store(ScheduleRequestRequest $request): RedirectResponse
    {
        $room = Channel::query()->findOrFail($request->integer('channel_id'));

        $schedule = EventSchedule::query()->create([
            ...$request->safe()->only([
                'title', 'organizer', 'requester_name', 'requester_phone',
                'participant_count', 'participant_origins', 'room_setups', 'notes',
            ]),
            'location' => mb_substr($room->name, 0, 100),
            'starts_at' => $request->startsAt(),
            'ends_at' => $request->endsAt(),
            'status' => EventScheduleStatus::Pending,
        ]);
        $schedule->channels()->attach($room);

        Notification::send(User::all(), new NewScheduleRequest($schedule));
        ScheduleRequested::dispatch($schedule);

        return redirect()->route('schedule.requests.create')->with('submitted', true);
    }
}
