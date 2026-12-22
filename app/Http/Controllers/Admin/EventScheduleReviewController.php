<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RejectScheduleRequest;
use App\Models\EventSchedule;
use App\Support\EventScheduleStatus;
use App\Support\WhatsAppMessage;
use Illuminate\Http\RedirectResponse;

class EventScheduleReviewController extends Controller
{
    public function approve(EventSchedule $eventSchedule): RedirectResponse
    {
        if ($eventSchedule->status !== EventScheduleStatus::Pending) {
            return $this->alreadyReviewed();
        }

        $conflict = EventSchedule::findConflict(
            $eventSchedule->channels->modelKeys(),
            $eventSchedule->starts_at,
            $eventSchedule->ends_at,
            $eventSchedule->id,
        );

        if ($conflict) {
            return redirect()->route('admin.event-schedules.index')->with('error', __('Cannot approve: the room is already used by ":title" at :time.', [
                'title' => $conflict->title,
                'time' => $conflict->timeRange(),
            ]));
        }

        $eventSchedule->update([
            'status' => EventScheduleStatus::Approved,
            'reviewed_at' => now(),
        ]);

        return $this->reviewed($eventSchedule, __('Schedule request approved.'));
    }

    public function reject(RejectScheduleRequest $request, EventSchedule $eventSchedule): RedirectResponse
    {
        if ($eventSchedule->status !== EventScheduleStatus::Pending) {
            return $this->alreadyReviewed();
        }

        $eventSchedule->update([
            'status' => EventScheduleStatus::Rejected,
            'rejection_reason' => $request->validated('rejection_reason'),
            'reviewed_at' => now(),
        ]);

        return $this->reviewed($eventSchedule, __('Schedule request rejected.'));
    }

    private function reviewed(EventSchedule $eventSchedule, string $message): RedirectResponse
    {
        $eventSchedule->markNotificationsAsRead();

        return redirect()->route('admin.event-schedules.index')
            ->with('success', $message)
            ->with('whatsappUrl', WhatsAppMessage::fromSettings()->url($eventSchedule));
    }

    private function alreadyReviewed(): RedirectResponse
    {
        return redirect()->route('admin.event-schedules.index')
            ->with('error', __('This request has already been reviewed.'));
    }
}
