<?php

use App\Models\BroadcastState;
use App\Models\EventSchedule;
use App\Models\Setting;
use App\Models\Video;

beforeEach(function () {
    $this->channel = \App\Models\Channel::where('is_main', true)->first() ?? \App\Models\Channel::create([
        'name' => 'Main Channel',
        'slug' => 'main',
        'is_main' => true,
    ]);
    Setting::insert([
        ['channel_id' => $this->channel->id, 'key' => 'running_text', 'value' => 'Welcome', 'created_at' => now(), 'updated_at' => now()],
        ['channel_id' => $this->channel->id, 'key' => 'logo_path', 'value' => null, 'created_at' => now(), 'updated_at' => now()],
    ]);
    BroadcastState::create([
        'channel_id' => $this->channel->id,
        'current_video_id' => null,
        'current_position' => 0,
        'is_playing' => false,
        'loop_mode' => 'none',
        'started_at' => null,
        'updated_at' => now(),
    ]);
});

test('player state endpoint is publicly accessible', function () {
    $this->getJson(route('api.player.state'))->assertOk();
});

test('player state returns correct structure', function () {
    $this->getJson(route('api.player.state'))
        ->assertOk()
        ->assertJsonStructure([
            'current_video_id',
            'video_url',
            'video_title',
            'current_position',
            'is_playing',
            'loop_mode',
            'running_text',
            'logo_url',
        ]);
});

test('player state returns video details when video is set', function () {
    $video = Video::factory()->create(['title' => 'Test Video', 'filename' => 'test.mp4']);

    BroadcastState::current($this->channel->id)->update(['current_video_id' => $video->id, 'current_position' => 15.5, 'loop_mode' => 'single']);

    $this->getJson(route('api.player.state', ['channel' => 'main']))
        ->assertOk()
        ->assertJson([
            'current_video_id' => $video->id,
            'video_title' => 'Test Video',
            'current_position' => 15.5,
            'is_playing' => false,
            'loop_mode' => 'single',
            'running_text' => 'Welcome',
            'logo_url' => null,
        ]);
});

test('player state returns null video fields when no video is set', function () {
    $this->getJson(route('api.player.state'))
        ->assertOk()
        ->assertJson([
            'current_video_id' => null,
            'video_url' => null,
            'video_title' => null,
        ]);
});

test('player state includes running text from settings', function () {
    Setting::set($this->channel->id, 'running_text', 'Custom ticker');

    $this->getJson(route('api.player.state', ['channel' => 'main']))
        ->assertOk()
        ->assertJson(['running_text' => 'Custom ticker']);
});

test('player state includes logo url when logo is set', function () {
    Setting::set($this->channel->id, 'logo_path', 'logo/hospital.png');

    $response = $this->getJson(route('api.player.state', ['channel' => 'main']))->assertOk();

    expect($response->json('logo_url'))->toContain('logo/hospital.png');
});

test('player state returns correct video for non-main channel', function () {
    $mainVideo = Video::factory()->create(['title' => 'Main Video']);
    BroadcastState::current($this->channel->id)->update(['current_video_id' => $mainVideo->id]);

    $otherChannel = \App\Models\Channel::create([
        'name' => 'Lobby',
        'slug' => 'lobby',
        'is_main' => false,
    ]);
    $lobbyVideo = Video::factory()->create(['title' => 'Lobby Video']);
    BroadcastState::create([
        'channel_id' => $otherChannel->id,
        'current_video_id' => $lobbyVideo->id,
        'current_position' => 0,
        'is_playing' => true,
        'loop_mode' => 'none',
        'started_at' => now(),
        'updated_at' => now(),
    ]);

    $this->getJson(route('api.player.state', ['channel' => 'lobby']))
        ->assertOk()
        ->assertJson([
            'current_video_id' => $lobbyVideo->id,
            'video_title' => 'Lobby Video',
        ]);
});

test('player state and player page show the active event over the manual overlay', function () {
    Setting::set($this->channel->id, 'overlay_show', '1');
    Setting::set($this->channel->id, 'overlay_title', 'Manual Overlay');
    $schedule = EventSchedule::factory()->currentlyRunning()->create(['title' => 'Running Event']);
    $schedule->channels()->attach($this->channel);

    $this->getJson(route('api.player.state', ['channel' => 'main']))
        ->assertOk()
        ->assertJsonPath('overlay.show', true)
        ->assertJsonPath('overlay.title', 'Running Event')
        ->assertJsonPath('overlay.time', $schedule->time_display);

    $this->get(route('player'))
        ->assertOk()
        ->assertViewHas('overlay', fn (array $overlay) => $overlay['title'] === 'Running Event');
});

test('player state shows an event starting within 60 minutes', function () {
    $schedule = EventSchedule::factory()->upcomingIn(30)->create(['title' => 'Upcoming Event']);
    $schedule->channels()->attach($this->channel);

    $this->getJson(route('api.player.state', ['channel' => 'main']))
        ->assertOk()
        ->assertJsonPath('overlay.show', true)
        ->assertJsonPath('overlay.title', 'Upcoming Event');
});

test('player state shows the manual overlay when the channel has no active event', function () {
    Setting::set($this->channel->id, 'overlay_show', '1');
    Setting::set($this->channel->id, 'overlay_title', 'Manual Overlay');
    EventSchedule::factory()->past()->create()->channels()->attach($this->channel);
    EventSchedule::factory()->currentlyRunning()->create()
        ->channels()->attach(\App\Models\Channel::factory()->create());

    $this->getJson(route('api.player.state', ['channel' => 'main']))
        ->assertOk()
        ->assertJsonPath('overlay.show', true)
        ->assertJsonPath('overlay.title', 'Manual Overlay');
});

test('player state hides the manual overlay when it is off or blank', function (string $show, string $title) {
    Setting::set($this->channel->id, 'overlay_show', $show);
    Setting::set($this->channel->id, 'overlay_title', $title);

    $this->getJson(route('api.player.state', ['channel' => 'main']))
        ->assertOk()
        ->assertJsonPath('overlay.show', false);
})->with([
    'switched off' => ['0', 'Manual Overlay'],
    'switched on but blank' => ['1', ''],
]);
