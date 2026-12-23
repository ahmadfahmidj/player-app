<?php

namespace App\Http\Requests;

use App\Models\EventSchedule;
use App\Support\DateInput;
use App\Support\EventScheduleStatus;
use App\Support\ParticipantOrigin;
use App\Support\RoomSetup;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ScheduleRequestRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Store phone numbers the way wa.me expects them: 0812-3456-7890 becomes 6281234567890.
     */
    protected function prepareForValidation(): void
    {
        $phone = $this->input('requester_phone');

        if (is_string($phone)) {
            $digits = preg_replace('/[\s().+-]/', '', $phone);
            $this->merge(['requester_phone' => preg_replace('/^(?:0|(?=8))/', '62', $digits)]);
        }

        if ($this->has('date')) {
            $this->merge(['date' => DateInput::toIso($this->input('date'))]);
        }
    }

    /**
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'channel_id' => ['required', 'integer', Rule::exists('channels', 'id')->where('is_room', true)],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'organizer' => ['required', 'string', 'max:200'],
            'title' => ['required', 'string', 'max:200'],
            'requester_name' => ['required', 'string', 'max:100'],
            'requester_phone' => ['required', 'string', 'regex:/^628\d{7,11}$/'],
            'participant_count' => ['required', 'integer', 'min:1', 'max:9999'],
            'participant_origins' => ['required', 'list'],
            'participant_origins.*' => ['required', 'distinct', Rule::enum(ParticipantOrigin::class)],
            'room_setups' => ['required', 'list'],
            'room_setups.*' => ['required', 'distinct', Rule::enum(RoomSetup::class)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $roomSetups = $this->input('room_setups');

                if (is_array($roomSetups) && count($roomSetups) > 1 && in_array(RoomSetup::None->value, $roomSetups, true)) {
                    $validator->errors()->add('room_setups', '"Tidak ada" tidak bisa dipilih bersama kebutuhan lain.');
                }
            },
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                if ($this->startsAt()->isPast()) {
                    $validator->errors()->add('start_time', 'Jam mulai sudah lewat.');

                    return;
                }

                $conflict = EventSchedule::findConflict(
                    [$this->integer('channel_id')],
                    $this->startsAt(),
                    $this->endsAt(),
                    includePending: true,
                );

                if ($conflict) {
                    $usage = $conflict->status === EventScheduleStatus::Pending
                        ? 'sudah diajukan (menunggu persetujuan)'
                        : 'sudah dipakai';

                    $validator->errors()->add(
                        'start_time',
                        "Jadwal bentrok: ruang ini {$usage} pukul {$conflict->timeRange()} untuk {$conflict->title}. Silakan pilih jam atau ruang lain.",
                    );
                }
            },
        ];
    }

    public function startsAt(): Carbon
    {
        return Carbon::parse($this->input('date').' '.$this->input('start_time'));
    }

    public function endsAt(): Carbon
    {
        return Carbon::parse($this->input('date').' '.$this->input('end_time'));
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute tidak valid.',
            'max' => ':attribute maksimal :max karakter.',
            'date_format' => 'Format :attribute tidak valid.',
            'channel_id.integer' => 'Ruang tidak valid.',
            'channel_id.exists' => 'Ruang tidak tersedia.',
            'date.after_or_equal' => 'Tanggal tidak boleh sebelum hari ini.',
            'end_time.after' => 'Jam selesai harus setelah jam mulai.',
            'requester_phone.regex' => 'Nomor HP/WA tidak valid. Contoh: 081234567890.',
            'participant_count.integer' => 'Jumlah peserta harus berupa angka.',
            'participant_count.min' => 'Jumlah peserta minimal :min orang.',
            'participant_count.max' => 'Jumlah peserta maksimal :max orang.',
            'participant_origins.required' => 'Pilih minimal satu asal peserta.',
            'room_setups.required' => 'Pilih minimal satu kebutuhan setting tempat, atau "Tidak ada".',
            'list' => ':attribute tidak valid.',
            'distinct' => ':attribute tidak boleh dipilih dua kali.',
            'participant_origins.*.enum' => 'Asal peserta tidak valid.',
            'room_setups.*.enum' => 'Kebutuhan setting tempat khusus tidak valid.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'channel_id' => 'Ruang',
            'date' => 'Tanggal',
            'start_time' => 'Jam mulai',
            'end_time' => 'Jam selesai',
            'organizer' => 'Unit pengguna',
            'title' => 'Keperluan',
            'requester_name' => 'Nama pengusul',
            'requester_phone' => 'Nomor HP/WA',
            'participant_count' => 'Jumlah peserta',
            'participant_origins' => 'Asal peserta',
            'participant_origins.*' => 'Asal peserta',
            'room_setups' => 'Kebutuhan setting tempat khusus',
            'room_setups.*' => 'Kebutuhan setting tempat khusus',
            'notes' => 'Keterangan',
        ];
    }
}
