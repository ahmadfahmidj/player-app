<?php

namespace Database\Seeders;

use App\Models\BroadcastState;
use App\Models\Channel;
use App\Models\Setting;
use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Existing data is left as it is, so this can be run again.
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@hospital.local'],
            [
                'name' => 'Admin',
                'password' => bcrypt('password'),
            ]
        );

        $mainChannel = Channel::query()->where('is_main', true)->firstOrFail();

        BroadcastState::firstOrCreate(
            ['channel_id' => $mainChannel->id],
            [
                'current_video_id' => null,
                'current_position' => 0,
                'is_playing' => false,
                'loop_mode' => 'none',
                'started_at' => null,
            ]
        );

        Setting::firstOrCreate(
            ['channel_id' => $mainChannel->id, 'key' => 'running_text'],
            ['value' => 'Selamat datang di Rumah Sakit'],
        );
        Setting::firstOrCreate(['channel_id' => $mainChannel->id, 'key' => 'logo_path']);

        $this->call(RoomSeeder::class);
    }
}
