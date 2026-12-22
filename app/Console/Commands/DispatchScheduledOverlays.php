<?php

namespace App\Console\Commands;

use App\Events\EventOverlayUpdated;
use App\Models\Channel;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class DispatchScheduledOverlays extends Command
{
    protected $signature = 'overlay:dispatch';

    protected $description = 'Dispatch scheduled overlay broadcasts to channels based on active event schedules';

    public function handle(): int
    {
        Channel::query()->each(function (Channel $channel) {
            $overlayData = $channel->currentOverlay();

            $cacheKey = "overlay_state_{$channel->id}";
            $previousData = Cache::get($cacheKey);

            if ($previousData !== $overlayData) {
                EventOverlayUpdated::dispatch($overlayData, $channel->slug);
                Cache::put($cacheKey, $overlayData, now()->addMinutes(5));
            }
        });

        return self::SUCCESS;
    }
}
