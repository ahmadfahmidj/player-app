<?php

namespace App\Support;

use App\Models\Channel;
use App\Models\EventSchedule;
use App\Models\Setting;

class WhatsAppMessage
{
    public const DEFAULT_APPROVED = <<<'TEXT'
        Yth. {nama},

        Pengajuan jadwal ruang rapat Anda telah *DISETUJUI*.

        Keperluan: {keperluan}
        Ruang: {ruang}
        Tanggal: {tanggal}
        Waktu: {waktu}

        Terima kasih.
        TEXT;

    public const DEFAULT_REJECTED = <<<'TEXT'
        Yth. {nama},

        Mohon maaf, pengajuan jadwal ruang rapat Anda *TIDAK DISETUJUI*.

        Keperluan: {keperluan}
        Ruang: {ruang}
        Tanggal: {tanggal}
        Waktu: {waktu}
        Alasan: {alasan}

        Silakan ajukan kembali dengan jadwal lain. Terima kasih.
        TEXT;

    public function __construct(
        public readonly string $approvedTemplate,
        public readonly string $rejectedTemplate,
    ) {}

    /**
     * The templates apply to every room, so they are stored on the main channel.
     */
    public static function fromSettings(): self
    {
        $mainChannelId = (int) Channel::query()->where('is_main', true)->value('id');

        return new self(
            Setting::get($mainChannelId, 'wa_template_approved', self::DEFAULT_APPROVED),
            Setting::get($mainChannelId, 'wa_template_rejected', self::DEFAULT_REJECTED),
        );
    }

    /**
     * The wa.me link that tells the requester about the decision, or null while there is nobody to tell or nothing decided.
     */
    public function url(EventSchedule $schedule): ?string
    {
        $template = match ($schedule->status) {
            EventScheduleStatus::Approved => $this->approvedTemplate,
            EventScheduleStatus::Rejected => $this->rejectedTemplate,
            default => null,
        };

        if ($template === null || ! $schedule->requester_phone) {
            return null;
        }

        $message = strtr($template, [
            '{nama}' => $schedule->requester_name,
            '{keperluan}' => $schedule->title,
            '{ruang}' => $schedule->roomNames(),
            '{tanggal}' => $schedule->starts_at->locale('id')->translatedFormat('l, d F Y'),
            '{waktu}' => $schedule->timeRange().' WIB',
            '{alasan}' => $schedule->rejection_reason ?? '-',
        ]);

        return 'https://wa.me/'.$schedule->requester_phone.'?text='.rawurlencode($message);
    }
}
