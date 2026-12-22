<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_main', 'orientation'];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
        ];
    }

    public function videos(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Video::class)->withPivot('order')->orderByPivot('order');
    }

    public function broadcastState(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(BroadcastState::class);
    }

    public function settings(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(Setting::class);
    }

    public function eventSchedules(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(EventSchedule::class);
    }

    public function imageSlides(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(ImageSlide::class)->orderBy('order');
    }

    /**
     * The event to show right now: a running one first, otherwise the next one starting within 60 minutes.
     */
    public function activeEventSchedule(): ?EventSchedule
    {
        return $this->eventSchedules()->currentlyRunning()->first()
            ?? $this->eventSchedules()->upcomingWithin(60)->orderBy('starts_at')->first();
    }

    /**
     * The overlay to show right now. Scheduled events take precedence over the manual overlay from the settings page.
     *
     * @return array{show: bool, location: string, subtitle: string, title: string, time: string, organizer: string}
     */
    public function currentOverlay(): array
    {
        $activeEvent = $this->activeEventSchedule();

        if ($activeEvent) {
            return [
                'show' => true,
                'location' => $activeEvent->location,
                'subtitle' => $activeEvent->subtitle,
                'title' => $activeEvent->title,
                'time' => $activeEvent->time_display,
                'organizer' => $activeEvent->organizer,
            ];
        }

        return $this->manualOverlay();
    }

    /**
     * The overlay from the settings page. It stays hidden while every field is blank.
     *
     * @return array{show: bool, location: string, subtitle: string, title: string, time: string, organizer: string}
     */
    private function manualOverlay(): array
    {
        $content = [
            'location' => Setting::get($this->id, 'overlay_location', ''),
            'subtitle' => Setting::get($this->id, 'overlay_subtitle', ''),
            'title' => Setting::get($this->id, 'overlay_title', ''),
            'time' => Setting::get($this->id, 'overlay_time', ''),
            'organizer' => Setting::get($this->id, 'overlay_organizer', ''),
        ];

        $isEnabled = Setting::get($this->id, 'overlay_show', '0') === '1';

        return ['show' => $isEnabled && trim(implode('', $content)) !== '', ...$content];
    }
}
