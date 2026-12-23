<?php

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Support\EventScheduleStatus;
use App\Support\ParticipantOrigin;
use App\Support\RoomSetup;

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

test('the request form lists only rooms', function () {
    Channel::factory()->create(['name' => 'TV Lobi Utama']);

    $this->withoutVite()->get(route('schedule.requests.create'))
        ->assertOk()
        ->assertSee('Ruang Rapat 601')
        ->assertDontSee('TV Lobi Utama');
});

test('the request form lists the booked times without exposing the requester', function () {
    $pending = EventSchedule::factory()->pending()->upcomingIn(120)->create(['title' => 'Belum Disetujui', 'requester_name' => 'Siti Aminah']);
    $running = EventSchedule::factory()->currentlyRunning()->create(['title' => 'Sedang Berjalan']);
    $past = EventSchedule::factory()->past()->create();
    $rejected = EventSchedule::factory()->upcomingIn(60)->create(['status' => EventScheduleStatus::Rejected]);
    collect([$pending, $running, $past, $rejected])->each(fn (EventSchedule $schedule) => $schedule->channels()->attach($this->room));
    EventSchedule::factory()->upcomingIn(60)->create()->channels()->attach(Channel::factory()->create());

    $response = $this->withoutVite()->get(route('schedule.requests.create'))
        ->assertSeeInOrder(['data-rooms="'.$this->room->id.'"', 'Sedang Berjalan', 'Belum Disetujui'], false)
        ->assertDontSee('Siti Aminah')
        ->assertDontSee($pending->requester_phone);

    expect($response->viewData('bookings')->modelKeys())->toBe([$running->id, $pending->id]);
});

test('a guest can request a schedule', function () {
    $this->post(route('schedule.requests.store'), $this->payload)
        ->assertRedirect(route('schedule.requests.create'))
        ->assertSessionHasNoErrors();

    $schedule = EventSchedule::query()->sole();

    expect($schedule->status)->toBe(EventScheduleStatus::Pending)
        ->and($schedule->title)->toBe('Rapat Evaluasi')
        ->and($schedule->requester_name)->toBe('Budi Santoso')
        ->and($schedule->requester_phone)->toBe('6281234567890')
        ->and($schedule->starts_at->format('Y-m-d H:i'))->toBe('2026-12-23 09:00')
        ->and($schedule->ends_at->format('Y-m-d H:i'))->toBe('2026-12-23 11:00')
        ->and($schedule->channels->modelKeys())->toBe([$this->room->id]);
});

test('a request stores the participants, the room setup and the notes', function () {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'notes' => 'Butuh 2 mikrofon'])->assertSessionHasNoErrors();

    $schedule = EventSchedule::query()->sole();

    expect($schedule->participant_count)->toBe(25)
        ->and($schedule->participant_origins->all())->toBe([ParticipantOrigin::Internal, ParticipantOrigin::External])
        ->and($schedule->room_setups->all())->toBe([RoomSetup::UShape, RoomSetup::Podium])
        ->and($schedule->notes)->toBe('Butuh 2 mikrofon');
});

test('the notes are optional', function () {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'notes' => ''])->assertSessionHasNoErrors();

    expect(EventSchedule::query()->sole()->notes)->toBeNull();
});

test('the form keeps the participants, the room setup and the notes after a validation error', function () {
    $this->withoutVite()
        ->from(route('schedule.requests.create'))
        ->followingRedirects()
        ->post(route('schedule.requests.store'), [...$this->payload, 'notes' => 'Butuh 2 mikrofon', 'title' => ''])
        ->assertSee('value="25"', false)
        ->assertSee('value="internal" checked', false)
        ->assertSee('value="external" checked', false)
        ->assertSee('value="u_shape" checked', false)
        ->assertSee('value="podium" checked', false)
        ->assertDontSee('value="classical" checked', false)
        ->assertSee('Butuh 2 mikrofon</textarea>', false);
});

test('an unknown choice is refused with an Indonesian message', function () {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'participant_origins' => ['x'], 'room_setups' => ['x']])
        ->assertSessionHasErrors([
            'participant_origins.0' => 'Asal peserta tidak valid.',
            'room_setups.0' => 'Kebutuhan setting tempat khusus tidak valid.',
        ]);
});

test('no special room setup can be chosen on its own but not with another one', function () {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'room_setups' => ['none', 'podium']])
        ->assertSessionHasErrors('room_setups');

    $this->post(route('schedule.requests.store'), [...$this->payload, 'room_setups' => ['none']])
        ->assertSessionHasNoErrors();

    expect(EventSchedule::query()->sole()->room_setups->all())->toBe([RoomSetup::None]);
});

test('the date can be entered as dd/mm/yyyy', function (string $input) {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'date' => $input])->assertSessionHasNoErrors();

    expect(EventSchedule::query()->sole()->starts_at->format('Y-m-d H:i'))->toBe('2027-02-01 09:00');
})->with(['01/02/2027', '1/2/2027']);

test('the form keeps the dd/mm/yyyy date after a validation error', function () {
    $this->withoutVite()
        ->from(route('schedule.requests.create'))
        ->followingRedirects()
        ->post(route('schedule.requests.store'), [...$this->payload, 'date' => '01/02/2027', 'title' => ''])
        ->assertSee('value="01/02/2027"', false)
        ->assertSee('value="09:00"', false);
});

test('a guest cannot approve their own request', function () {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'status' => 'approved']);

    expect(EventSchedule::query()->sole()->status)->toBe(EventScheduleStatus::Pending);
});

test('phone numbers are stored in wa.me format', function (string $input) {
    $this->post(route('schedule.requests.store'), [...$this->payload, 'requester_phone' => $input])->assertSessionHasNoErrors();

    expect(EventSchedule::query()->sole()->requester_phone)->toBe('6281234567890');
})->with(['081234567890', '+62 812 3456 7890', '6281234567890', '81234567890']);

test('invalid requests are refused', function (array $override, string $field) {
    $this->post(route('schedule.requests.store'), [...$this->payload, ...$override])->assertSessionHasErrors($field);

    expect(EventSchedule::query()->count())->toBe(0);
})->with([
    'no requester name' => [['requester_name' => ''], 'requester_name'],
    'no phone' => [['requester_phone' => ''], 'requester_phone'],
    'landline' => [['requester_phone' => '0293491119'], 'requester_phone'],
    'phone is an array' => [['requester_phone' => ['0812']], 'requester_phone'],
    'date in the past' => [['date' => '2026-12-21'], 'date'],
    'date in the past as dd/mm/yyyy' => [['date' => '21/12/2026'], 'date'],
    'date that does not exist' => [['date' => '31/02/2027'], 'date'],
    'date as mm/dd/yyyy' => [['date' => '12/23/2026'], 'date'],
    'date is an array' => [['date' => ['23/12/2026']], 'date'],
    'start time already passed' => [['date' => '2026-12-22', 'start_time' => '08:00'], 'start_time'],
    'end before start' => [['end_time' => '08:00'], 'end_time'],
    'no participant count' => [['participant_count' => ''], 'participant_count'],
    'zero participants' => [['participant_count' => 0], 'participant_count'],
    'too many participants' => [['participant_count' => 10000], 'participant_count'],
    'participant count is not a number' => [['participant_count' => 'banyak'], 'participant_count'],
    'no participant origin' => [['participant_origins' => []], 'participant_origins'],
    'blank participant origin' => [['participant_origins' => ['']], 'participant_origins.0'],
    'same participant origin twice' => [['participant_origins' => ['internal', 'internal']], 'participant_origins.0'],
    'participant origin is not a list' => [['participant_origins' => 'internal'], 'participant_origins'],
    'no room setup' => [['room_setups' => []], 'room_setups'],
    'nested room setup' => [['room_setups' => [['podium']]], 'room_setups.0'],
    'notes too long' => [['notes' => str_repeat('a', 1001)], 'notes'],
    'unknown room' => [['channel_id' => 999], 'channel_id'],
]);

test('a channel that is not a room cannot be requested', function () {
    $channel = Channel::factory()->create();

    $this->post(route('schedule.requests.store'), [...$this->payload, 'channel_id' => $channel->id])
        ->assertSessionHasErrors('channel_id');
});

test('a request that overlaps an approved event in the same room is refused', function (string $start, string $end, bool $isRefused) {
    EventSchedule::factory()->create(['starts_at' => '2026-12-23 09:00', 'ends_at' => '2026-12-23 11:00'])
        ->channels()->attach($this->room);

    $response = $this->post(route('schedule.requests.store'), [...$this->payload, 'start_time' => $start, 'end_time' => $end]);

    $isRefused ? $response->assertSessionHasErrors('start_time') : $response->assertSessionHasNoErrors();
})->with([
    'same time' => ['09:00', '11:00', true],
    'overlaps the end' => ['10:59', '12:00', true],
    'surrounds it' => ['08:00', '12:00', true],
    'right after' => ['11:00', '12:00', false],
    'right before' => ['08:00', '09:00', false],
]);

test('a request that overlaps a request awaiting approval in the same room is refused', function () {
    EventSchedule::factory()->pending()->create(['starts_at' => '2026-12-23 10:00', 'ends_at' => '2026-12-23 12:00'])
        ->channels()->attach($this->room);

    $this->post(route('schedule.requests.store'), $this->payload)->assertSessionHasErrors('start_time');

    expect(session('errors')->first('start_time'))->toContain('menunggu persetujuan')->toContain('10.00 – 12.00')
        ->and(EventSchedule::query()->count())->toBe(1);
});

test('another room or a rejected request does not block a request', function () {
    $period = ['starts_at' => '2026-12-23 09:00', 'ends_at' => '2026-12-23 11:00'];
    EventSchedule::factory()->create($period)->channels()->attach(Channel::factory()->room()->create());
    EventSchedule::factory()->create([...$period, 'status' => EventScheduleStatus::Rejected])->channels()->attach($this->room);

    $this->post(route('schedule.requests.store'), $this->payload)->assertSessionHasNoErrors();
});

test('requests are rate limited', function () {
    foreach (range(1, 10) as $attempt) {
        $this->post(route('schedule.requests.store'), []);
    }

    $this->post(route('schedule.requests.store'), $this->payload)->assertTooManyRequests();
});
