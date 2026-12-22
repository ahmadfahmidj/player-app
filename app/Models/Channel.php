<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Channel extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'slug', 'is_main', 'is_room', 'photo_path', 'orientation'];

    protected function casts(): array
    {
        return [
            'is_main' => 'boolean',
            'is_room' => 'boolean',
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
     * Channels that double as a bookable meeting room.
     *
     * @param  Builder<Channel>  $query
     */
    public function scopeRooms(Builder $query): void
    {
        $query->where('is_room', true);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? asset('storage/'.$this->photo_path) : null;
    }

    /**
     * The event to show right now: a running one first, otherwise the next one starting within 60 minutes.
     */
    public function activeEventSchedule(): ?EventSchedule
    {
        return $this->eventSchedules()->approved()->currentlyRunning()->first()
            ?? $this->eventSchedules()->approved()->upcomingWithin(60)->orderBy('starts_at')->first();
    }

    /**
     * The overlay to show right now. Scheduled events take precedence over the manual overlay from the settings page.
     *
     * @return array{show: bool, location: string, subtitle: string, title: string, time: string, organizer: string, next: array{title: string, date: string, time: string, organizer: string}|null}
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
                'time' => $activeEvent->time_display ?: $activeEvent->timeRange().' WIB',
                'organizer' => $activeEvent->organizer,
                'next' => $this->nextEvent($activeEvent),
            ];
        }

        return [...$this->manualOverlay(), 'next' => $this->nextEvent()];
    }

    /**
     * The room's next approved event, shown beside the overlay. Channels that are not a room never have one.
     *
     * @return array{title: string, date: string, time: string, organizer: string}|null
     */
    private function nextEvent(?EventSchedule $activeEvent = null): ?array
    {
        if (! $this->is_room) {
            return null;
        }

        $nextEvent = $this->eventSchedules()
            ->approved()
            ->where('starts_at', '>', now())
            ->when($activeEvent, fn ($query) => $query->whereKeyNot($activeEvent->id))
            ->orderBy('starts_at')
            ->first();

        if (! $nextEvent) {
            return null;
        }

        return [
            'title' => $nextEvent->title,
            'date' => $nextEvent->starts_at->locale('id')->translatedFormat('l, d M Y'),
            'time' => $nextEvent->time_display ?: $nextEvent->timeRange().' WIB',
            'organizer' => $nextEvent->organizer,
        ];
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
