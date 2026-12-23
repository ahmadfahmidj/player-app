<?php

namespace App\Support;

enum RoomSetup: string
{
    case None = 'none';
    case Classical = 'classical';
    case UShape = 'u_shape';
    case ZoomMeeting = 'zoom_meeting';
    case Transit = 'transit';
    case ExtraSoundSystem = 'extra_sound_system';
    case Podium = 'podium';

    public function label(): string
    {
        return match ($this) {
            self::None => 'Tidak ada',
            self::Classical => 'Klasikal',
            self::UShape => 'Setting U',
            self::ZoomMeeting => 'Zoom Meeting Set',
            self::Transit => 'Transit Set',
            self::ExtraSoundSystem => 'Sound system tambahan',
            self::Podium => 'Podium',
        };
    }
}
