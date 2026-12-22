<?php

use App\Models\Channel;
use App\Models\Setting;
use App\Models\User;

test('a fresh database gets an admin, the main channel settings and the rooms', function () {
    $this->seed();

    $mainChannel = Channel::query()->where('is_main', true)->sole();

    expect(User::query()->where('email', 'admin@hospital.local')->exists())->toBeTrue()
        ->and($mainChannel->broadcastState)->not->toBeNull()
        ->and(Setting::get($mainChannel->id, 'running_text'))->toBe('Selamat datang di Rumah Sakit')
        ->and(Channel::query()->rooms()->count())->toBe(5);
});

test('seeding again keeps the settings an admin changed', function () {
    $mainChannelId = Channel::query()->where('is_main', true)->sole()->id;
    Setting::set($mainChannelId, 'running_text', 'Teks admin');
    Setting::set($mainChannelId, 'logo_path', 'logo/rsud.png');

    $this->seed();
    $this->seed();

    expect(Setting::get($mainChannelId, 'running_text'))->toBe('Teks admin')
        ->and(Setting::get($mainChannelId, 'logo_path'))->toBe('logo/rsud.png')
        ->and(Setting::query()->count())->toBe(2)
        ->and(User::query()->count())->toBe(1)
        ->and(Channel::query()->count())->toBe(6);
});
