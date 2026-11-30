<?php

namespace App\Notifications;

use App\Models\Justifikasi;
use Illuminate\Notifications\Notification;

class JustifikasiDiproses extends Notification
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
        $disetujui = $this->justifikasi->status === 'approved';
        $statusLabel = $disetujui ? 'disetujui' : 'ditolak';
        $peninjau = $this->justifikasi->peninjau?->name;

        $message = "Pengajuan justifikasi laporan tanggal {$tanggal} telah {$statusLabel}";
        $message .= $peninjau ? " oleh {$peninjau}." : '.';

        return [
            'title' => $disetujui ? 'Justifikasi Disetujui' : 'Justifikasi Ditolak',
            'message' => $message,
            'catatan_dinas' => $this->justifikasi->catatan_dinas,
            'url' => route('justifikasi.index', ['status' => $this->justifikasi->status], false),
            'type' => 'justifikasi_diproses',
            'status' => $this->justifikasi->status,
            'justifikasi_id' => $this->justifikasi->id,
        ];
    }
}
