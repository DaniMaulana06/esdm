<?php

namespace App\Notifications;

use App\Models\Justifikasi;
use Illuminate\Notifications\Notification;

class JustifikasiDiajukan extends Notification
{
    public function __construct(
        private readonly Justifikasi $justifikasi
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $tanggal = $this->justifikasi->laporanHarian?->tanggal?->format('d/m/Y') ?? '-';
        $namaBku = $this->justifikasi->bku?->nama ?? 'BKU';

        return [
            'title' => 'Pengajuan Justifikasi Baru',
            'message' => "{$namaBku} mengajukan justifikasi untuk laporan tanggal {$tanggal}.",
            'catatan_dinas' => null,
            'url' => route('justifikasi.index', ['status' => 'pending'], false),
            'type' => 'justifikasi_diajukan',
            'status' => 'pending',
            'justifikasi_id' => $this->justifikasi->id,
        ];
    }
}
