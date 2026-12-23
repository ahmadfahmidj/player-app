<?php

namespace App\Support;

enum ParticipantOrigin: string
{
    case Internal = 'internal';
    case External = 'external';

    public function label(): string
    {
        return match ($this) {
            self::Internal => 'Internal RSUD',
            self::External => 'Eksternal RSUD',
        };
    }
}
