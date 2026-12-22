<?php

namespace App\Events;

use App\Models\EventSchedule;
use App\Support\EventScheduleStatus;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Broadcasting\ShouldRescue;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Tells admins about a new schedule request. A failed broadcast is only reported, so the request itself still succeeds.
 */
class ScheduleRequested implements ShouldBroadcastNow, ShouldRescue
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public EventSchedule $schedule,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [new PrivateChannel('admin.schedule-requests')];
    }

    /**
     * @return array{schedule_id: int, title: string, room: string, date: string, time: string, organizer: string, requester_name: string, pending_count: int}
     */
    public function broadcastWith(): array
    {
        return [
            ...$this->schedule->requestSummary(),
            'pending_count' => EventSchedule::query()->where('status', EventScheduleStatus::Pending)->count(),
        ];
    }
}
