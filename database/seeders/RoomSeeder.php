<?php

namespace Database\Seeders;

use App\Models\BroadcastState;
use App\Models\Channel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class RoomSeeder extends Seeder
{
    private const ROOMS = ['AULA 601', 'AULA 602', 'SUDIRMAN', 'DIPONEGORO', 'LABKOM'];

    /**
     * Create the meeting rooms that do not exist yet. Existing channels are left as they are.
     */
    public function run(): void
    {
        foreach (self::ROOMS as $name) {
            $channel = Channel::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_main' => false, 'is_room' => true, 'orientation' => 0],
            );

            BroadcastState::current($channel->id);
        }
    }
}
