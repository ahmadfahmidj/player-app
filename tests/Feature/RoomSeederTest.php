<?php

use App\Models\BroadcastState;
use App\Models\Channel;
use Database\Seeders\RoomSeeder;

test('the seeder creates the five meeting rooms', function () {
    $this->seed(RoomSeeder::class);

    $rooms = Channel::query()->rooms()->orderBy('id')->get();

    expect($rooms->pluck('name')->all())->toBe(['AULA 601', 'AULA 602', 'SUDIRMAN', 'DIPONEGORO', 'LABKOM'])
        ->and($rooms->pluck('slug')->all())->toBe(['aula-601', 'aula-602', 'sudirman', 'diponegoro', 'labkom'])
        ->and(BroadcastState::query()->whereIn('channel_id', $rooms->modelKeys())->count())->toBe(5);
});

test('seeding again keeps existing rooms unchanged', function () {
    $room = Channel::factory()->create(['name' => 'Aula Lantai 6', 'slug' => 'aula-601', 'is_room' => false, 'photo_path' => 'rooms/aula.jpg']);

    $this->seed(RoomSeeder::class);
    $this->seed(RoomSeeder::class);

    expect(Channel::query()->where('is_main', false)->count())->toBe(5)
        ->and($room->fresh())
        ->name->toBe('Aula Lantai 6')
        ->is_room->toBeFalse()
        ->photo_path->toBe('rooms/aula.jpg');
});
