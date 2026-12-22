<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * The notification bell only, so admin.js can refresh it without reloading the page.
     */
    public function index(): View
    {
        return view('admin.partials.notification-bell');
    }

    public function read(Request $request, string $notification): RedirectResponse
    {
        $notification = $request->user()->notifications()->findOrFail($notification);
        $notification->markAsRead();

        return redirect()->route('admin.event-schedules.index')
            ->withFragment('request-'.$notification->data['schedule_id']);
    }

    public function readAll(Request $request): View
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return $this->index();
    }
}
