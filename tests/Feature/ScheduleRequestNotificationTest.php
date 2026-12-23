<?php

use App\Events\ScheduleRequested;
use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\User;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;

beforeEach(function () {
    $this->travelTo('2026-12-22 09:00:00');
    $this->room = Channel::factory()->room()->create(['name' => 'Ruang Rapat 601']);
    $this->payload = [
        'channel_id' => $this->room->id,
        'date' => '2026-12-23',
        'start_time' => '09:00',
        'end_time' => '11:00',
        'organizer' => 'Bagian Umum',
        'title' => 'Rapat Evaluasi',
        'requester_name' => 'Budi Santoso',
        'requester_phone' => '0812-3456-7890',
        'participant_count' => 25,
        'participant_origins' => ['internal', 'external'],
        'room_setups' => ['u_shape', 'podium'],
    ];
});

/** Channel authorization only runs on a real broadcaster, while tests use the null one. */
function useReverbBroadcaster(int $port = 8080): void
{
    config([
        'broadcasting.default' => 'reverb',
        'broadcasting.connections.reverb.key' => 'test-key',
        'broadcasting.connections.reverb.secret' => 'test-secret',
        'broadcasting.connections.reverb.app_id' => 'test-app',
        'broadcasting.connections.reverb.options' => ['host' => '127.0.0.1', 'port' => $port, 'scheme' => 'http', 'useTLS' => false],
    ]);
    Broadcast::purge('reverb');

    require base_path('routes/channels.php');
}

test('a new request is broadcast to admins on a private channel', function () {
    Event::fake([ScheduleRequested::class]);
    EventSchedule::factory()->pending()->create();

    $this->post(route('schedule.requests.store'), $this->payload)->assertSessionHasNoErrors();

    Event::assertDispatchedOnce(ScheduleRequested::class);
    $event = Event::dispatched(ScheduleRequested::class)->first()[0];

    expect($event->broadcastOn())->toEqual([new PrivateChannel('admin.schedule-requests')])
        ->and($event->broadcastWith())->toBe([
            'schedule_id' => EventSchedule::query()->where('title', 'Rapat Evaluasi')->value('id'),
            'title' => 'Rapat Evaluasi',
            'room' => 'Ruang Rapat 601',
            'date' => '23/12/2026',
            'time' => '09.00 – 11.00',
            'organizer' => 'Bagian Umum',
            'requester_name' => 'Budi Santoso',
            'pending_count' => 2,
        ]);
});

test('every admin gets an unread notification without the phone number', function () {
    $admins = User::factory()->count(2)->create();

    $this->post(route('schedule.requests.store'), $this->payload)->assertSessionHasNoErrors();

    $admins->each(function (User $admin) {
        $notification = $admin->unreadNotifications()->sole();

        expect($notification->data)
            ->toMatchArray(['schedule_id' => EventSchedule::query()->sole()->id, 'title' => 'Rapat Evaluasi', 'room' => 'Ruang Rapat 601'])
            ->not->toHaveKey('requester_phone');
    });
});

test('a refused request is not broadcast', function () {
    Event::fake([ScheduleRequested::class]);

    $this->post(route('schedule.requests.store'), [...$this->payload, 'title' => ''])->assertSessionHasErrors('title');

    Event::assertNotDispatched(ScheduleRequested::class);
});

test('a request is still accepted when the websocket server is down', function () {
    useReverbBroadcaster(port: 1);

    $this->post(route('schedule.requests.store'), $this->payload)
        ->assertRedirect(route('schedule.requests.create'))
        ->assertSessionHas('submitted', true);

    expect(EventSchedule::query()->count())->toBe(1);
});

test('only signed in users can listen for requests', function () {
    useReverbBroadcaster();
    $subscription = ['socket_id' => '123.456', 'channel_name' => 'private-admin.schedule-requests'];

    $this->post('/broadcasting/auth', $subscription)->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->post('/broadcasting/auth', $subscription)
        ->assertOk()
        ->assertJsonStructure(['auth']);
});

test('admin pages contain the notification and a badge that is hidden without requests', function () {
    $this->actingAs(User::factory()->create())->withoutVite();

    $this->get(route('admin.settings'))
        ->assertOk()
        ->assertSee('id="schedule-request-notification" hidden', false)
        ->assertSee('id="pending-request-count" hidden', false);

    EventSchedule::factory()->pending()->create();

    $this->get(route('admin.settings'))->assertDontSee('id="pending-request-count" hidden', false);
});
