<?php

use App\Models\Channel;

test('video.js play button is hidden on the public player', function () {
    Channel::query()->create([
        'name' => 'Main Channel',
        'slug' => 'main',
        'is_main' => true,
    ]);

    $response = $this->get('/');

    $response
        ->assertSuccessful()
        ->assertDontSee('vjs-big-play-centered', false)
        ->assertSee('.video-js .vjs-big-play-button', false)
        ->assertSee('display: none !important;', false)
        ->assertSee('id="video-transition" class="is-visible"', false)
        ->assertSee('src="'.asset('favicon.svg').'"', false);

    expect(file_get_contents(resource_path('js/player.js')))
        ->toContain('bigPlayButton: false')
        ->toContain('showVideoTransition();')
        ->toContain("player.on('playing', () => hideVideoTransition());");
});
