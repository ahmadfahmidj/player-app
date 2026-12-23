<?php

namespace App\Concerns;

use App\Support\ParticipantOrigin;
use App\Support\RoomSetup;
use Illuminate\Validation\Rule;

trait ParticipantValidationRules
{
    /**
     * Get the validation rules for the participants, the room setup and the notes.
     *
     * @return array<string, array<int, \Illuminate\Contracts\Validation\ValidationRule|\Illuminate\Validation\Rules\Enum|string>>
     */
    protected function participantRules(bool $isRequired): array
    {
        $presence = $isRequired ? 'required' : 'nullable';

        return [
            'participant_count' => [$presence, 'integer', 'min:1', 'max:9999'],
            'participant_origins' => [$presence, 'list'],
            'participant_origins.*' => ['required', 'distinct', Rule::enum(ParticipantOrigin::class)],
            'room_setups' => [$presence, 'list'],
            'room_setups.*' => ['required', 'distinct', Rule::enum(RoomSetup::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Whether "no special setup" was chosen together with an actual setup.
     */
    protected function hasContradictingRoomSetups(): bool
    {
        $roomSetups = $this->input('room_setups');

        return is_array($roomSetups) && count($roomSetups) > 1 && in_array(RoomSetup::None->value, $roomSetups, true);
    }
}
