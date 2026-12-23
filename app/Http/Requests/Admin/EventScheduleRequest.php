<?php

namespace App\Http\Requests\Admin;

use App\Concerns\ParticipantValidationRules;
use App\Models\EventSchedule;
use App\Support\DateInput;
use App\Support\EventScheduleStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Validator;

class EventScheduleRequest extends FormRequest
{
    use ParticipantValidationRules;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Blank inputs arrive as null, but these columns are not nullable. The form sends the date and the time separately.
     */
    protected function prepareForValidation(): void
    {
        foreach (['location', 'subtitle', 'time_display', 'organizer'] as $field) {
            if ($this->exists($field) && $this->input($field) === null) {
                $this->merge([$field => '']);
            }
        }

        foreach (['starts_at', 'ends_at'] as $field) {
            if (! $this->hasAny(["{$field}_date", "{$field}_time"])) {
                continue;
            }

            $date = DateInput::toIso($this->input("{$field}_date"));
            $time = $this->input("{$field}_time");

            $this->merge([$field => is_string($date) && is_string($time) ? "{$date} {$time}" : null]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'location' => ['nullable', 'string', 'max:100'],
            'subtitle' => ['nullable', 'string', 'max:100'],
            'time_display' => ['nullable', 'string', 'max:100'],
            'organizer' => ['nullable', 'string', 'max:200'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'channel_ids' => ['required', 'array', 'min:1'],
            'channel_ids.*' => ['integer', 'exists:channels,id'],
            ...$this->participantRules(isRequired: false),
        ];
    }

    /**
     * A room holds one event at a time. A rejected request does not occupy its room, so it is not checked.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->hasContradictingRoomSetups()) {
                    $validator->errors()->add('room_setups', __('"No special setup" cannot be combined with another room setup.'));
                }
            },
            function (Validator $validator): void {
                $eventSchedule = $this->route('event_schedule');

                if ($validator->errors()->isNotEmpty() || $eventSchedule?->status === EventScheduleStatus::Rejected) {
                    return;
                }

                $conflict = EventSchedule::findConflict(
                    $this->input('channel_ids'),
                    Carbon::parse($this->input('starts_at')),
                    Carbon::parse($this->input('ends_at')),
                    $eventSchedule?->id,
                );

                if ($conflict) {
                    $validator->errors()->add('starts_at', __('The room is already used by ":title" at :time.', [
                        'title' => $conflict->title,
                        'time' => $conflict->timeRange(),
                    ]));
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ends_at.after' => 'The end time must be after the start time.',
            'channel_ids.required' => 'Please select at least one channel.',
            'channel_ids.min' => 'Please select at least one channel.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'participant_count' => __('Participants'),
            'participant_origins' => __('Participant origin'),
            'participant_origins.*' => __('Participant origin'),
            'room_setups' => __('Special room setup'),
            'room_setups.*' => __('Special room setup'),
            'notes' => __('Notes'),
        ];
    }
}
