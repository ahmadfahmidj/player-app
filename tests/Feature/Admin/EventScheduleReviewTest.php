<?php

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\User;
use App\Support\EventScheduleStatus;
use App\Support\ParticipantOrigin;
use App\Support\RoomSetup;

beforeEach(function () {
    $this->actingAs(User::factory()->create());
    $this->room = Channel::factory()->room()->create(['name' => 'Ruang Rapat 601']);
    $this->schedule = EventSchedule::factory()->pending()->create([
        'title' => 'Rapat Evaluasi',
        'requester_name' => 'Budi Santoso',
        'starts_at' => '2027-01-04 09:00',
        'ends_at' => '2027-01-04 11:00',
    ]);
    $this->schedule->channels()->attach($this->room);
});

test('guests cannot review requests', function () {
    auth()->logout();

    $this->patch(route('admin.event-schedules.approve', $this->schedule))->assertRedirect(route('login'));
    $this->patch(route('admin.event-schedules.reject', $this->schedule), ['rejection_reason' => 'x'])->assertRedirect(route('login'));

    expect($this->schedule->fresh()->status)->toBe(EventScheduleStatus::Pending);
});

test('the admin page lists requests with the requester', function () {
    $this->withoutVite()->get(route('admin.event-schedules.index'))
        ->assertOk()
        ->assertSee('Budi Santoso')
        ->assertSee('+6281234567890')
        ->assertViewHas('pendingRequestCount', 1);
});

test('the admin page shows the participants, the room setup and the notes in every status', function (EventScheduleStatus $status) {
    $this->schedule->update([
        'status' => $status,
        'participant_count' => 25,
        'participant_origins' => ParticipantOrigin::cases(),
        'room_setups' => [RoomSetup::ZoomMeeting, RoomSetup::Podium],
        'notes' => 'Butuh 2 mikrofon',
    ]);

    $this->withoutVite()->get(route('admin.event-schedules.index'))
        ->assertSee('25 (Internal RSUD, Eksternal RSUD)')
        ->assertSee('Zoom Meeting Set, Podium')
        ->assertSee('Butuh 2 mikrofon');
})->with(EventScheduleStatus::cases());

test('approving a request offers a WhatsApp link with the filled in template', function () {
    $response = $this->patch(route('admin.event-schedules.approve', $this->schedule))
        ->assertRedirect(route('admin.event-schedules.index'));

    expect($this->schedule->fresh()->status)->toBe(EventScheduleStatus::Approved);

    $url = session('whatsappUrl');
    expect($url)->toStartWith('https://wa.me/6281234567890?text=')
        ->and(rawurldecode($url))
        ->toContain('Yth. Budi Santoso', '*DISETUJUI*', 'Rapat Evaluasi', 'Ruang Rapat 601', 'Senin, 04 Januari 2027', '09.00 – 11.00 WIB');

    $this->withoutVite()->followRedirects($response)->assertSee('https://wa.me/6281234567890', false);
});

test('rejecting a request stores the reason and offers a WhatsApp link', function () {
    $this->patch(route('admin.event-schedules.reject', $this->schedule), ['rejection_reason' => 'Ruang direnovasi'])
        ->assertRedirect(route('admin.event-schedules.index'));

    $schedule = $this->schedule->fresh();
    expect($schedule->status)->toBe(EventScheduleStatus::Rejected)
        ->and($schedule->rejection_reason)->toBe('Ruang direnovasi')
        ->and(rawurldecode(session('whatsappUrl')))->toContain('*TIDAK DISETUJUI*', 'Alasan: Ruang direnovasi');

    $this->withoutVite()->get(route('admin.event-schedules.index'))->assertSee('Ruang direnovasi');
});

test('a rejection needs a reason', function () {
    $this->patch(route('admin.event-schedules.reject', $this->schedule), ['rejection_reason' => ''])
        ->assertSessionHasErrors('rejection_reason');

    expect($this->schedule->fresh()->status)->toBe(EventScheduleStatus::Pending);
});

test('a request cannot be approved once the room is taken', function () {
    EventSchedule::factory()->create(['starts_at' => '2027-01-04 10:00', 'ends_at' => '2027-01-04 12:00'])
        ->channels()->attach($this->room);

    $this->patch(route('admin.event-schedules.approve', $this->schedule))->assertSessionHas('error');

    expect($this->schedule->fresh()->status)->toBe(EventScheduleStatus::Pending);
});

test('a reviewed request cannot be reviewed again', function () {
    $this->schedule->update(['status' => EventScheduleStatus::Rejected]);

    $this->patch(route('admin.event-schedules.approve', $this->schedule))->assertSessionHas('error');

    expect($this->schedule->fresh()->status)->toBe(EventScheduleStatus::Rejected);
});

test('an admin cannot double book a room, but can on a channel that is not a room', function () {
    $this->schedule->update(['status' => EventScheduleStatus::Approved]);
    $payload = [
        'title' => 'Rapat Lain',
        'starts_at' => '2027-01-04 10:00',
        'ends_at' => '2027-01-04 12:00',
    ];

    $this->post(route('admin.event-schedules.store'), [...$payload, 'channel_ids' => [$this->room->id]])
        ->assertSessionHasErrors('starts_at');
    $this->post(route('admin.event-schedules.store'), [...$payload, 'channel_ids' => [Channel::factory()->create()->id]])
        ->assertSessionHasNoErrors();
});

test('an admin can edit a request with blank optional fields without changing its status', function () {
    $this->put(route('admin.event-schedules.update', $this->schedule), [
        'title' => 'Judul Baru',
        'location' => '',
        'subtitle' => '',
        'time_display' => '',
        'organizer' => '',
        'starts_at' => '2027-01-04 09:00',
        'ends_at' => '2027-01-04 11:00',
        'channel_ids' => [$this->room->id],
    ])->assertSessionHasNoErrors()->assertRedirect(route('admin.event-schedules.index'));

    expect($this->schedule->fresh())
        ->title->toBe('Judul Baru')
        ->time_display->toBe('')
        ->status->toBe(EventScheduleStatus::Pending);
});

test('an admin can change the WhatsApp templates', function () {
    $this->withoutVite()->get(route('admin.settings'))->assertOk()->assertSee('{keperluan}');

    $this->post(route('admin.settings.whatsapp-templates'), [
        'wa_template_approved' => 'Halo {nama}, {ruang} siap.',
        'wa_template_rejected' => 'Maaf {nama}: {alasan}',
    ])->assertRedirect(route('admin.settings'));

    $this->patch(route('admin.event-schedules.approve', $this->schedule));

    expect(rawurldecode(session('whatsappUrl')))->toEndWith('?text=Halo Budi Santoso, Ruang Rapat 601 siap.');
});
