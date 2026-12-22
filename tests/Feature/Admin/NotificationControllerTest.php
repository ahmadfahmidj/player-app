<?php

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\User;
use App\Notifications\NewScheduleRequest;

beforeEach(function () {
    $this->admin = User::factory()->create();
    $this->otherAdmin = User::factory()->create();
    $this->schedule = EventSchedule::factory()->pending()->create(['title' => 'Rapat <b>Evaluasi</b>']);
    $this->schedule->channels()->attach(Channel::factory()->room()->create());
    $this->admin->notify(new NewScheduleRequest($this->schedule));
    $this->otherAdmin->notify(new NewScheduleRequest($this->schedule));
    $this->actingAs($this->admin)->withoutVite();
});

test('guests cannot see or change notifications', function () {
    auth()->logout();

    $this->get(route('admin.notifications'))->assertRedirect(route('login'));
    $this->patch(route('admin.notifications.read-all'))->assertRedirect(route('login'));

    expect($this->admin->unreadNotifications()->count())->toBe(1);
});

test('the bell shows the unread count and escapes the title', function () {
    $this->get(route('admin.settings'))->assertOk()->assertSee('data-count="1"', false);

    $this->get(route('admin.notifications'))
        ->assertOk()
        ->assertSee('data-count="1"', false)
        ->assertSee('Rapat <b>Evaluasi</b>')
        ->assertDontSee('Rapat <b>Evaluasi</b>', false);
});

test('opening a notification marks only that one as read and leads to the request', function () {
    $this->admin->notify(new NewScheduleRequest($this->schedule));
    $notification = $this->admin->notifications()->first();

    $this->patch(route('admin.notifications.read', $notification->id))
        ->assertRedirect(route('admin.event-schedules.index').'#request-'.$this->schedule->id);

    expect($notification->fresh()->read())->toBeTrue()
        ->and($this->admin->unreadNotifications()->count())->toBe(1)
        ->and($this->otherAdmin->unreadNotifications()->count())->toBe(1);

    $this->get(route('admin.event-schedules.index'))->assertSee('id="request-'.$this->schedule->id.'"', false);
});

test('an admin cannot open the notification of another admin', function () {
    $this->patch(route('admin.notifications.read', $this->otherAdmin->notifications()->sole()->id))->assertNotFound();

    expect($this->otherAdmin->unreadNotifications()->count())->toBe(1);
});

test('all notifications can be marked as read without touching those of other admins', function () {
    $this->patch(route('admin.notifications.read-all'))
        ->assertOk()
        ->assertSee('data-count="0"', false)
        ->assertSee('Evaluasi');

    expect($this->admin->unreadNotifications()->count())->toBe(0)
        ->and($this->otherAdmin->unreadNotifications()->count())->toBe(1);
});

test('handling a request marks its notifications as read for every admin', function (string $method, string $route, array $data) {
    $otherRequest = EventSchedule::factory()->pending()->create();
    $this->admin->notify(new NewScheduleRequest($otherRequest));

    $this->{$method}(route($route, $this->schedule), $data)->assertSessionHasNoErrors();

    expect($this->admin->unreadNotifications()->sole()->data['schedule_id'])->toBe($otherRequest->id)
        ->and($this->otherAdmin->unreadNotifications()->count())->toBe(0);
})->with([
    'approve' => ['patch', 'admin.event-schedules.approve', []],
    'reject' => ['patch', 'admin.event-schedules.reject', ['rejection_reason' => 'Ruang direnovasi']],
    'delete' => ['delete', 'admin.event-schedules.destroy', []],
]);
