<?php

namespace App\Notifications;

use App\Models\EventSchedule;
use Illuminate\Notifications\Notification;

/**
 * Keeps a schedule request in the notification bell of an admin until it is read.
 */
class NewScheduleRequest extends Notification
{
    public function __construct(
        public EventSchedule $schedule,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{schedule_id: int, title: string, room: string, date: string, time: string, organizer: string, requester_name: string}
     */
    public function toArray(object $notifiable): array
    {
        return $this->schedule->requestSummary();
    }
}
