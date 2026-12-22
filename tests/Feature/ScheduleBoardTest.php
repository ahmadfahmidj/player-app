<?php

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Support\EventScheduleStatus;

beforeEach(function () {
    $this->travelTo('2026-12-22 09:00:00');
    $this->room = Channel::factory()->room()->create(['name' => 'Ruang Rapat 601', 'slug' => 'ruang-601']);
});

test('guests see the board on the home page and the player on /player', function () {
    $this->get('/')->assertOk()->assertViewIs('schedule.board')->assertSee('Tidak ada ruang yang sedang digunakan.');
    $this->get('/player')->assertOk()->assertViewIs('player');
});

test('the board shows the running event, the next one and the upcoming list', function () {
    $running = EventSchedule::factory()->currentlyRunning()->create();
    $later = EventSchedule::factory()->upcomingIn(300)->create();
    $sooner = EventSchedule::factory()->pending()->upcomingIn(120)->create();
    $past = EventSchedule::factory()->past()->create();
    collect([$running, $later, $sooner, $past])->each(fn (EventSchedule $schedule) => $schedule->channels()->attach($this->room));

    $response = $this->get('/')->assertOk()->assertSee('Ruang Rapat 601');

    expect($response->viewData('running')->modelKeys())->toBe([$running->id])
        ->and($response->viewData('next')->modelKeys())->toBe([$sooner->id])
        ->and($response->viewData('upcoming')->modelKeys())->toBe([$sooner->id, $later->id]);
});

test('requests awaiting approval are labelled and never expose the requester', function () {
    $schedule = EventSchedule::factory()->pending()->upcomingIn(60)->create(['requester_name' => 'Budi Santoso']);
    $schedule->channels()->attach($this->room);

    $this->get('/')
        ->assertSee('Menunggu')
        ->assertDontSee('Terjadwal')
        ->assertDontSee('Budi Santoso')
        ->assertDontSee($schedule->requester_phone);
});

test('a request awaiting approval does not count as using the room', function () {
    EventSchedule::factory()->pending()->currentlyRunning()->create()->channels()->attach($this->room);

    expect($this->get('/')->viewData('running'))->toBeEmpty();
});

test('rejected requests and events outside a room are hidden', function () {
    EventSchedule::factory()->upcomingIn(60)->create(['title' => 'Pengajuan Ditolak', 'status' => EventScheduleStatus::Rejected])
        ->channels()->attach($this->room);
    EventSchedule::factory()->upcomingIn(60)->create(['title' => 'Video Lobi'])
        ->channels()->attach(Channel::factory()->create());

    $this->get('/')->assertDontSee('Pengajuan Ditolak')->assertDontSee('Video Lobi');
});

test('a room player shows its next approved event beside the overlay', function () {
    EventSchedule::factory()->currentlyRunning()->create(['title' => 'Rapat Pagi'])->channels()->attach($this->room);
    EventSchedule::factory()->pending()->upcomingIn(120)->create(['title' => 'Belum Disetujui'])->channels()->attach($this->room);
    EventSchedule::factory()->upcomingIn(180)->create(['title' => 'Rapat Siang', 'time_display' => ''])->channels()->attach($this->room);

    $this->getJson(route('api.player.state', ['channel' => 'ruang-601']))
        ->assertJsonPath('overlay.title', 'Rapat Pagi')
        ->assertJsonPath('overlay.next.title', 'Rapat Siang')
        ->assertJsonPath('overlay.next.date', 'Selasa, 22 Des 2026')
        ->assertJsonPath('overlay.next.time', '12.00 – 14.00 WIB');

    $this->get('/ruang-601')->assertOk()->assertSee('id="next-event"', false);
});

test('an upcoming event in the overlay is not repeated as the next event', function () {
    EventSchedule::factory()->upcomingIn(30)->create(['title' => 'Rapat Pagi'])->channels()->attach($this->room);

    $this->getJson(route('api.player.state', ['channel' => 'ruang-601']))
        ->assertJsonPath('overlay.title', 'Rapat Pagi')
        ->assertJsonPath('overlay.next', null);
});

test('a channel that is not a room has no next event, and unapproved events stay off its player', function () {
    $lobby = Channel::factory()->create(['slug' => 'lobi']);
    EventSchedule::factory()->pending()->currentlyRunning()->create()->channels()->attach($lobby);
    EventSchedule::factory()->upcomingIn(120)->create()->channels()->attach($lobby);

    $this->getJson(route('api.player.state', ['channel' => 'lobi']))
        ->assertJsonPath('overlay.show', false)
        ->assertJsonPath('overlay.next', null);
});

test('every upcoming event is in the one scrolling list', function () {
    $schedules = EventSchedule::factory()->count(8)->sequence(fn ($sequence) => ['title' => "Rapat ke-{$sequence->index}"])->upcomingIn(120)->create();
    $schedules->each(fn (EventSchedule $schedule) => $schedule->channels()->attach($this->room));

    $response = $this->get('/')->assertSeeInOrder(['id="schedule-rows"', ...$schedules->pluck('title')], false);

    expect(substr_count($response->getContent(), '<tbody'))->toBe(1);
});

test('a room in use shows its start, end and photo, without switch buttons when it is the only one', function () {
    $this->room->update(['photo_path' => 'rooms/601.jpg']);
    $schedule = EventSchedule::factory()->currentlyRunning()->create();
    $schedule->channels()->attach($this->room);

    $this->get('/')
        ->assertSee('data-start="'.$schedule->starts_at->timestamp.'" data-end="'.$schedule->ends_at->timestamp.'"', false)
        ->assertSee('storage/rooms/601.jpg')
        ->assertSeeInOrder(['08.30', '10.30'])
        ->assertDontSee('aria-label="Ruang selanjutnya"', false);
});

test('several rooms in use can be switched between', function () {
    EventSchedule::factory()->count(2)->currentlyRunning()->create()
        ->each(fn (EventSchedule $schedule) => $schedule->channels()->attach($this->room));

    $this->get('/')
        ->assertSee('aria-label="Ruang selanjutnya"', false)
        ->assertSeeInOrder(['1 dari 2', '2 dari 2']);
});

test('the next event has a countdown to its start', function () {
    $schedule = EventSchedule::factory()->upcomingIn(45)->create();
    $schedule->channels()->attach($this->room);

    $this->get('/')->assertSee('class="countdown" data-start="'.$schedule->starts_at->timestamp.'"', false);
});
