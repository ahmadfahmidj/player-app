<?php

namespace App\Models;

use App\Support\EventScheduleStatus;
use App\Support\ParticipantOrigin;
use App\Support\RoomSetup;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\DatabaseNotification;

class EventSchedule extends Model
{
    /** @use HasFactory<\Database\Factories\EventScheduleFactory> */
    use HasFactory;

    protected $fillable = [
        'title',
        'location',
        'subtitle',
        'time_display',
        'organizer',
        'starts_at',
        'ends_at',
        'status',
        'requester_name',
        'requester_phone',
        'participant_count',
        'participant_origins',
        'room_setups',
        'notes',
        'rejection_reason',
        'reviewed_at',
    ];

    protected $attributes = [
        'status' => EventScheduleStatus::Approved->value,
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'status' => EventScheduleStatus::class,
            'reviewed_at' => 'datetime',
            'participant_count' => 'integer',
            'participant_origins' => AsEnumCollection::of(ParticipantOrigin::class),
            'room_setups' => AsEnumCollection::of(RoomSetup::class),
        ];
    }

    public function channels(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(Channel::class);
    }

    /**
     * The event that already occupies one of the given rooms in this period. Channels that are not a room never conflict.
     * Only approved events count, unless requests awaiting approval are included.
     *
     * @param  array<int, int|string>  $channelIds
     */
    public static function findConflict(array $channelIds, CarbonInterface $startsAt, CarbonInterface $endsAt, ?int $ignoreId = null, bool $includePending = false): ?self
    {
        return static::query()
            ->whereIn('status', $includePending ? [EventScheduleStatus::Approved, EventScheduleStatus::Pending] : [EventScheduleStatus::Approved])
            ->where('starts_at', '<', $endsAt)
            ->where('ends_at', '>', $startsAt)
            ->whereHas('channels', fn (Builder $query) => $query->rooms()->whereKey($channelIds))
            ->when($ignoreId, fn (Builder $query) => $query->whereKeyNot($ignoreId))
            ->orderBy('starts_at')
            ->first();
    }

    public function roomNames(): string
    {
        return $this->channels->where('is_room', true)->pluck('name')->implode(', ');
    }

    public function roomPhotoUrl(): ?string
    {
        return $this->channels->where('is_room', true)->pluck('photo_url')->filter()->first();
    }

    public function timeRange(): string
    {
        return $this->starts_at->format('H.i').' – '.$this->ends_at->format('H.i');
    }

    /**
     * What admins are told about a new request. The phone number is left out on purpose.
     *
     * @return array{schedule_id: int, title: string, room: string, date: string, time: string, organizer: string, requester_name: string}
     */
    public function requestSummary(): array
    {
        return [
            'schedule_id' => $this->id,
            'title' => $this->title,
            'room' => $this->roomNames(),
            'date' => $this->starts_at->format('d/m/Y'),
            'time' => $this->timeRange(),
            'organizer' => $this->organizer,
            'requester_name' => $this->requester_name,
        ];
    }

    /**
     * Once a request is handled, no admin needs to look at its notification anymore.
     */
    public function markNotificationsAsRead(): void
    {
        DatabaseNotification::query()->unread()->where('data->schedule_id', $this->id)->update(['read_at' => now()]);
    }

    /** @param Builder<EventSchedule> $query */
    public function scopeApproved(Builder $query): void
    {
        $query->where('status', EventScheduleStatus::Approved);
    }

    /**
     * Events that take place in a meeting room, in the order they start.
     *
     * @param  Builder<EventSchedule>  $query
     */
    public function scopeInRooms(Builder $query): void
    {
        $query->with('channels')
            ->whereHas('channels', fn (Builder $query) => $query->rooms())
            ->orderBy('starts_at')
            ->orderBy('id');
    }

    /** @param Builder<EventSchedule> $query */
    public function scopeCurrentlyRunning(Builder $query): void
    {
        $now = now();
        $query->where('starts_at', '<=', $now)->where('ends_at', '>=', $now);
    }

    /**
     * Events starting within the given minutes from now.
     *
     * @param  Builder<EventSchedule>  $query
     */
    public function scopeUpcomingWithin(Builder $query, int $minutes = 60): void
    {
        $now = now();
        $query->whereBetween('starts_at', [$now, $now->copy()->addMinutes($minutes)])
            ->where('ends_at', '>=', $now);
    }
}
