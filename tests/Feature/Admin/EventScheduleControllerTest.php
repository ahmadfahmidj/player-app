<?php

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\User;
use App\Support\ParticipantOrigin;
use App\Support\RoomSetup;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->channel = Channel::where('is_main', true)->first() ?? Channel::factory()->create(['is_main' => true, 'slug' => 'main']);
    session(['active_channel_id' => $this->channel->id]);
});

test('guests cannot access event schedules', function () {
    auth()->logout();

    $this->get(route('admin.event-schedules.index'))->assertRedirect(route('login'));
    $this->get(route('admin.event-schedules.create'))->assertRedirect(route('login'));
});

test('admin can view event schedules index', function () {
    EventSchedule::factory()->currentlyRunning()->create(['title' => 'Test Seminar'])
        ->channels()->attach($this->channel);

    $this->withoutVite()->get(route('admin.event-schedules.index'))
        ->assertOk()
        ->assertViewIs('admin.event-schedules.index')
        ->assertSee('Test Seminar');
});

test('admin can view create form', function () {
    $this->withoutVite()->get(route('admin.event-schedules.create'))
        ->assertOk()
        ->assertViewIs('admin.event-schedules.form')
        ->assertViewHas('channels');
});

test('admin can create event schedule', function () {
    $this->post(route('admin.event-schedules.store'), [
        'title' => 'Konferensi Nasional',
        'location' => 'Jakarta',
        'subtitle' => 'Sesi Pembukaan',
        'time_display' => '08:00 - 10:00 WIB',
        'organizer' => 'Panitia',
        'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addHours(3)->format('Y-m-d H:i:s'),
        'channel_ids' => [$this->channel->id],
    ])->assertRedirect(route('admin.event-schedules.index'));

    $schedule = EventSchedule::where('title', 'Konferensi Nasional')->first();
    expect($schedule)->not->toBeNull();
    expect($schedule->channels)->toHaveCount(1);
    expect($schedule->channels->first()->id)->toBe($this->channel->id);
});

test('the form sends the date as dd/mm/yyyy and the time separately', function () {
    $this->post(route('admin.event-schedules.store'), [
        'title' => 'Seminar Dua Hari',
        'starts_at_date' => '01/02/2027',
        'starts_at_time' => '13:30',
        'ends_at_date' => '02/02/2027',
        'ends_at_time' => '09:00',
        'channel_ids' => [$this->channel->id],
    ])->assertSessionHasNoErrors();

    expect(EventSchedule::query()->sole())
        ->starts_at->format('Y-m-d H:i')->toBe('2027-02-01 13:30')
        ->ends_at->format('Y-m-d H:i')->toBe('2027-02-02 09:00');
});

test('an invalid date or time is refused', function (array $override, string $field) {
    $this->post(route('admin.event-schedules.store'), [
        'title' => 'Seminar',
        'starts_at_date' => '01/02/2027',
        'starts_at_time' => '13:30',
        'ends_at_date' => '01/02/2027',
        'ends_at_time' => '15:00',
        'channel_ids' => [$this->channel->id],
        ...$override,
    ])->assertSessionHasErrors($field);

    expect(EventSchedule::query()->count())->toBe(0);
})->with([
    'no date' => [['starts_at_date' => ''], 'starts_at'],
    'no time' => [['ends_at_time' => ''], 'ends_at'],
    'date that does not exist' => [['starts_at_date' => '31/02/2027'], 'starts_at'],
    'time that does not exist' => [['starts_at_time' => '25:00'], 'starts_at'],
    'date is an array' => [['starts_at_date' => ['01/02/2027']], 'starts_at'],
    'end before start' => [['ends_at_time' => '13:00'], 'ends_at'],
]);

test('title is required when creating schedule', function () {
    $this->post(route('admin.event-schedules.store'), [
        'title' => '',
        'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addHours(3)->format('Y-m-d H:i:s'),
        'channel_ids' => [$this->channel->id],
    ])->assertSessionHasErrors('title');
});

test('ends_at must be after starts_at', function () {
    $this->post(route('admin.event-schedules.store'), [
        'title' => 'Test',
        'starts_at' => now()->addHours(3)->format('Y-m-d H:i:s'),
        'ends_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'channel_ids' => [$this->channel->id],
    ])->assertSessionHasErrors('ends_at');
});

test('at least one channel is required', function () {
    $this->post(route('admin.event-schedules.store'), [
        'title' => 'Test',
        'starts_at' => now()->addHour()->format('Y-m-d H:i:s'),
        'ends_at' => now()->addHours(3)->format('Y-m-d H:i:s'),
        'channel_ids' => [],
    ])->assertSessionHasErrors('channel_ids');
});

test('admin can edit an event schedule', function () {
    $schedule = EventSchedule::factory()->upcomingIn(30)->create();
    $schedule->channels()->attach($this->channel);

    $this->withoutVite()->get(route('admin.event-schedules.edit', $schedule))
        ->assertOk()
        ->assertViewIs('admin.event-schedules.form')
        ->assertViewHas('eventSchedule', $schedule)
        ->assertSee('value="'.$schedule->starts_at->format('d/m/Y').'"', false)
        ->assertSee('value="'.$schedule->ends_at->format('H:i').'"', false);
});

test('admin can update an event schedule', function () {
    $schedule = EventSchedule::factory()->upcomingIn(30)->create(['title' => 'Old Title']);
    $schedule->channels()->attach($this->channel);

    $this->put(route('admin.event-schedules.update', $schedule), [
        'title' => 'New Title',
        'starts_at' => $schedule->starts_at->format('Y-m-d H:i:s'),
        'ends_at' => $schedule->ends_at->format('Y-m-d H:i:s'),
        'channel_ids' => [$this->channel->id],
    ])->assertRedirect(route('admin.event-schedules.index'));

    expect($schedule->fresh()->title)->toBe('New Title');
});

/** @return array<string, mixed> */
function schedulePayload(EventSchedule $schedule, array $override = []): array
{
    return [
        'title' => $schedule->title,
        'starts_at' => $schedule->starts_at->format('Y-m-d H:i:s'),
        'ends_at' => $schedule->ends_at->format('Y-m-d H:i:s'),
        'channel_ids' => $schedule->channels->modelKeys(),
        ...$override,
    ];
}

describe('participants, room setup and notes', function () {
    beforeEach(function () {
        $this->schedule = EventSchedule::factory()->upcomingIn(30)->create([
            'participant_count' => 25,
            'participant_origins' => [ParticipantOrigin::Internal],
            'room_setups' => [RoomSetup::UShape, RoomSetup::Podium],
            'notes' => 'Butuh 2 mikrofon',
        ]);
        $this->schedule->channels()->attach($this->channel);
    });

    test('the edit form shows the saved values', function () {
        $this->withoutVite()->get(route('admin.event-schedules.edit', $this->schedule))
            ->assertSee('value="25"', false)
            ->assertSee('value="internal" checked', false)
            ->assertDontSee('value="external" checked', false)
            ->assertSee('value="u_shape" checked', false)
            ->assertSee('value="podium" checked', false)
            ->assertSee('Butuh 2 mikrofon</textarea>', false);
    });

    test('admin can change them', function () {
        $this->put(route('admin.event-schedules.update', $this->schedule), schedulePayload($this->schedule, [
            'participant_count' => '40',
            'participant_origins' => ['internal', 'external'],
            'room_setups' => ['none'],
            'notes' => 'Tanpa mikrofon',
        ]))->assertSessionHasNoErrors();

        expect($this->schedule->fresh())
            ->participant_count->toBe(40)
            ->participant_origins->all()->toBe([ParticipantOrigin::Internal, ParticipantOrigin::External])
            ->room_setups->all()->toBe([RoomSetup::None])
            ->notes->toBe('Tanpa mikrofon');
    });

    test('admin can clear them', function () {
        $this->put(route('admin.event-schedules.update', $this->schedule), schedulePayload($this->schedule, [
            'participant_count' => '',
            'participant_origins' => '',
            'room_setups' => '',
            'notes' => '',
        ]))->assertSessionHasNoErrors();

        expect($this->schedule->fresh())
            ->participant_count->toBeNull()
            ->participant_origins->toBeNull()
            ->room_setups->toBeNull()
            ->notes->toBeNull();
    });

    test('cleared choices stay cleared after a validation error', function () {
        $this->withoutVite()
            ->from(route('admin.event-schedules.edit', $this->schedule))
            ->followingRedirects()
            ->put(route('admin.event-schedules.update', $this->schedule), schedulePayload($this->schedule, [
                'title' => '',
                'participant_origins' => '',
                'room_setups' => ['transit'],
            ]))
            ->assertDontSee('value="internal" checked', false)
            ->assertDontSee('value="podium" checked', false)
            ->assertSee('value="transit" checked', false);
    });

    test('invalid values are refused', function (array $override, string $field) {
        $this->put(route('admin.event-schedules.update', $this->schedule), schedulePayload($this->schedule, $override))
            ->assertSessionHasErrors($field);
    })->with([
        'zero participants' => [['participant_count' => 0], 'participant_count'],
        'unknown origin' => [['participant_origins' => ['x']], 'participant_origins.0'],
        'unknown room setup' => [['room_setups' => ['x']], 'room_setups.0'],
        'no special setup with another one' => [['room_setups' => ['none', 'podium']], 'room_setups'],
        'notes too long' => [['notes' => str_repeat('a', 1001)], 'notes'],
    ]);

    test('the schedule list shows them for a schedule without a requester', function () {
        $this->withoutVite()->get(route('admin.event-schedules.index'))
            ->assertSee('25 (Internal RSUD)')
            ->assertSee('Setting U, Podium')
            ->assertSee('Butuh 2 mikrofon');
    });
});

test('admin can delete an event schedule', function () {
    $schedule = EventSchedule::factory()->upcomingIn(30)->create();
    $schedule->channels()->attach($this->channel);

    $this->delete(route('admin.event-schedules.destroy', $schedule))
        ->assertRedirect(route('admin.event-schedules.index'));

    expect(EventSchedule::find($schedule->id))->toBeNull();
});
