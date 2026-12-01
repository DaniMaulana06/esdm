<?php

use App\Models\Bku;
use App\Models\BkuKontrak;
use App\Models\Justifikasi;
use App\Models\Kontrak;
use App\Models\LaporanHarian;
use App\Models\User;
use App\Notifications\JustifikasiDiajukan;
use App\Notifications\JustifikasiDiproses;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Menyiapkan data minimal untuk menguji alur notifikasi justifikasi:
 * dua BKU, satu kontrak, satu laporan harian, dua admin, satu pimpinan,
 * dua operator pada BKU utama dan satu operator pada BKU lain.
 *
 * @return array<string, mixed>
 */
function siapkanDataNotifikasi(): array
{
    $bku = Bku::create([
        'nama' => 'PT Uji Musi',
        'penetapan' => 100,
    ]);

    $bkuLain = Bku::create([
        'nama' => 'PT Uji Ogan',
        'penetapan' => 80,
    ]);

    $kontrak = Kontrak::create([
        'nama' => 'Kontrak Uji',
    ]);

    $bkuKontrak = BkuKontrak::create([
        'bku_id' => $bku->id,
        'kontrak_id' => $kontrak->id,
        'jumlah_sumur' => 3,
    ]);

    $laporan = LaporanHarian::create([
        'bku_kontrak_id' => $bkuKontrak->id,
        'tanggal' => '2026-09-17',
        'total_produksi' => 100,
        'total_lifting' => 90,
    ]);

    $admin = User::factory()->create(['role' => 'admin']);
    $adminLain = User::factory()->create(['role' => 'admin']);
    $pimpinan = User::factory()->create(['role' => 'pimpinan']);

    $operator = User::factory()->create([
        'role' => 'operator_bku',
        'bku_id' => $bku->id,
    ]);

    $operatorSama = User::factory()->create([
        'role' => 'operator_bku',
        'bku_id' => $bku->id,
    ]);

    $operatorLain = User::factory()->create([
        'role' => 'operator_bku',
        'bku_id' => $bkuLain->id,
    ]);

    return compact(
        'bku',
        'bkuLain',
        'kontrak',
        'bkuKontrak',
        'laporan',
        'admin',
        'adminLain',
        'pimpinan',
        'operator',
        'operatorSama',
        'operatorLain',
    );
}

/**
 * Membuat baris notifikasi database untuk pengujian endpoint notifikasi.
 */
function buatNotifikasiUji(
    User $user,
    array $data = [],
    ?string $readAt = null,
    ?Carbon $createdAt = null,
): \Illuminate\Notifications\DatabaseNotification {
    $waktu = $createdAt ?? now();

    return $user->notifications()->create([
        'id' => (string) Str::uuid(),
        'type' => JustifikasiDiproses::class,
        'data' => array_merge([
            'title' => 'Justifikasi Disetujui',
            'message' => 'Pesan uji notifikasi.',
            'catatan_dinas' => null,
            'url' => '/justifikasi?status=approved',
            'type' => 'justifikasi_diproses',
            'status' => 'approved',
        ], $data),
        'read_at' => $readAt,
        'created_at' => $waktu,
        'updated_at' => $waktu,
    ]);
}

test('operator mengajukan justifikasi: seluruh admin menerima notifikasi', function () {
    Notification::fake();

    $data = siapkanDataNotifikasi();

    $this->actingAs($data['operator'])
        ->post(route('justifikasi.store'), [
            'laporan_harian_id' => $data['laporan']->id,
            'alasan_revisi' => 'Salah input volume produksi.',
            'produksi_usulan' => 120,
            'lifting_usulan' => 95,
        ])
        ->assertRedirect(route('laporan-harian.index'))
        ->assertSessionHas('success');

    foreach ([$data['admin'], $data['adminLain']] as $admin) {
        Notification::assertSentTo(
            $admin,
            JustifikasiDiajukan::class,
            function (JustifikasiDiajukan $notification, array $channels, User $notifiable) {
                $payload = $notification->toArray($notifiable);

                return $payload['title'] === 'Pengajuan Justifikasi Baru'
                    && $payload['message'] === 'PT Uji Musi mengajukan justifikasi untuk laporan tanggal 17/09/2026.'
                    && $payload['catatan_dinas'] === null
                    && $payload['url'] === '/justifikasi?status=pending'
                    && $payload['type'] === 'justifikasi_diajukan'
                    && $payload['status'] === 'pending';
            },
        );
    }

    Notification::assertNotSentTo($data['pimpinan'], JustifikasiDiajukan::class);
    Notification::assertNotSentTo($data['operator'], JustifikasiDiajukan::class);
    Notification::assertNotSentTo($data['operatorLain'], JustifikasiDiajukan::class);
});

test('pimpinan tidak menerima notifikasi pengajuan justifikasi', function () {
    Notification::fake();

    $data = siapkanDataNotifikasi();

    $this->actingAs($data['operator'])
        ->post(route('justifikasi.store'), [
            'laporan_harian_id' => $data['laporan']->id,
            'alasan_revisi' => 'Revisi volume lifting.',
            'produksi_usulan' => 110,
            'lifting_usulan' => 100,
        ]);

    Notification::assertSentTo($data['admin'], JustifikasiDiajukan::class);
    Notification::assertNotSentTo($data['pimpinan'], JustifikasiDiajukan::class);
});

test('justifikasi disetujui: operator BKU terkait menerima notifikasi berisi catatan dinas', function () {
    Notification::fake();

    $data = siapkanDataNotifikasi();

    $justifikasi = Justifikasi::create([
        'laporan_harian_id' => $data['laporan']->id,
        'bku_id' => $data['bku']->id,
        'alasan_revisi' => 'Volume produksi perlu dikoreksi.',
        'produksi_usulan' => 120,
        'lifting_usulan' => 95,
        'status' => 'pending',
    ]);

    $this->actingAs($data['admin'])
        ->put(route('justifikasi.process', $justifikasi), [
            'status' => 'approved',
            'catatan_dinas' => 'Data sudah sesuai bukti lifting. Mohon konsisten.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    foreach ([$data['operator'], $data['operatorSama']] as $operator) {
        Notification::assertSentTo(
            $operator,
            JustifikasiDiproses::class,
            function (JustifikasiDiproses $notification, array $channels, User $notifiable) use ($data) {
                $payload = $notification->toArray($notifiable);

                return $payload['title'] === 'Justifikasi Disetujui'
                    && $payload['message'] === 'Pengajuan justifikasi laporan tanggal 17/09/2026 telah disetujui oleh '.$data['admin']->name.'.'
                    && $payload['catatan_dinas'] === 'Data sudah sesuai bukti lifting. Mohon konsisten.'
                    && $payload['url'] === '/justifikasi?status=approved'
                    && $payload['status'] === 'approved';
            },
        );
    }

    Notification::assertNotSentTo($data['operatorLain'], JustifikasiDiproses::class);
    Notification::assertNotSentTo($data['pimpinan'], JustifikasiDiproses::class);

    expect($data['laporan']->fresh()->total_produksi)->toBe('120.00');
});

test('justifikasi ditolak: operator menerima notifikasi penolakan beserta catatan dinas', function () {
    Notification::fake();

    $data = siapkanDataNotifikasi();

    $justifikasi = Justifikasi::create([
        'laporan_harian_id' => $data['laporan']->id,
        'bku_id' => $data['bku']->id,
        'alasan_revisi' => 'Minta ubah volume lifting.',
        'produksi_usulan' => 100,
        'lifting_usulan' => 80,
        'status' => 'pending',
    ]);

    $this->actingAs($data['admin'])
        ->put(route('justifikasi.process', $justifikasi), [
            'status' => 'rejected',
            'catatan_dinas' => 'Volume belum sesuai bukti penjualan.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    Notification::assertSentTo(
        $data['operator'],
        JustifikasiDiproses::class,
        function (JustifikasiDiproses $notification, array $channels, User $notifiable) {
            $payload = $notification->toArray($notifiable);

            return $payload['title'] === 'Justifikasi Ditolak'
                && $payload['catatan_dinas'] === 'Volume belum sesuai bukti penjualan.'
                && $payload['url'] === '/justifikasi?status=rejected'
                && $payload['status'] === 'rejected';
        },
    );

    Notification::assertNotSentTo($data['operatorLain'], JustifikasiDiproses::class);
});

test('kegagalan mengirim notifikasi tidak menggagalkan pengajuan justifikasi', function () {
    Log::spy();
    Notification::shouldReceive('send')->andThrow(new RuntimeException('Server notifikasi tidak tersedia.'));

    $data = siapkanDataNotifikasi();

    $this->actingAs($data['operator'])
        ->post(route('justifikasi.store'), [
            'laporan_harian_id' => $data['laporan']->id,
            'alasan_revisi' => 'Koreksi data produksi.',
            'produksi_usulan' => 115,
            'lifting_usulan' => 92,
        ])
        ->assertRedirect(route('laporan-harian.index'))
        ->assertSessionHas('success');

    expect(
        Justifikasi::where('laporan_harian_id', $data['laporan']->id)->exists()
    )->toBeTrue();

    Log::shouldHaveReceived('warning')->atLeast()->once();
});

test('endpoint notifikasi mengembalikan maksimal 10 item terbaru dan jumlah belum dibaca', function () {
    $data = siapkanDataNotifikasi();

    $awal = Carbon::parse('2026-11-01 08:00:00');

    for ($i = 0; $i < 12; $i++) {
        buatNotifikasiUji(
            $data['admin'],
            ['title' => "Notifikasi ke-{$i}"],
            createdAt: $awal->copy()->addMinutes($i),
        );
    }

    // Notifikasi milik user lain tidak boleh ikut terhitung.
    buatNotifikasiUji($data['operator']);

    $response = $this->actingAs($data['admin'])
        ->get(route('notifications.index'), ['Accept' => 'application/json']);

    $response->assertOk()
        ->assertJsonCount(10, 'notifications')
        ->assertJsonPath('unread_count', 12)
        ->assertJsonPath('notifications.0.title', 'Notifikasi ke-11')
        ->assertJsonPath('notifications.9.title', 'Notifikasi ke-2');
});

test('notifikasi dapat ditandai dibaca dan diarahkan ke halaman terkait', function () {
    $data = siapkanDataNotifikasi();

    $notification = buatNotifikasiUji($data['operator'], [
        'url' => '/justifikasi?status=rejected',
        'status' => 'rejected',
    ]);

    $this->actingAs($data['operator'])
        ->post(route('notifications.read', ['notification' => $notification->id]))
        ->assertRedirect('/justifikasi?status=rejected');

    expect($notification->fresh()->read_at)->not->toBeNull();
    expect($data['operator']->unreadNotifications()->count())->toBe(0);
});

test('notifikasi milik user lain tidak dapat ditandai dibaca', function () {
    $data = siapkanDataNotifikasi();

    $notificationMilikOperator = buatNotifikasiUji($data['operator']);

    $this->actingAs($data['admin'])
        ->post(route('notifications.read', ['notification' => $notificationMilikOperator->id]))
        ->assertNotFound();

    expect($notificationMilikOperator->fresh()->read_at)->toBeNull();
});

test('tandai semua dibaca hanya memengaruhi notifikasi milik sendiri', function () {
    $data = siapkanDataNotifikasi();

    buatNotifikasiUji($data['admin']);
    buatNotifikasiUji($data['admin']);
    $notifikasiOperator = buatNotifikasiUji($data['operator']);

    $this->actingAs($data['admin'])
        ->from('/dashboard')
        ->post(route('notifications.read-all'))
        ->assertRedirect('/dashboard');

    expect($data['admin']->unreadNotifications()->count())->toBe(0);
    expect($data['admin']->notifications()->count())->toBe(2);
    expect($notifikasiOperator->fresh()->read_at)->toBeNull();
});

test('shared props Inertia memuat notifikasi dan jumlah belum dibaca', function () {
    $data = siapkanDataNotifikasi();

    buatNotifikasiUji(
        $data['admin'],
        ['title' => 'Notifikasi Pertama'],
        createdAt: Carbon::parse('2026-11-01 08:00:00'),
    );

    buatNotifikasiUji(
        $data['admin'],
        [
            'title' => 'Notifikasi Kedua',
            'catatan_dinas' => 'Catatan dari dinas.',
        ],
        readAt: now()->toDateTimeString(),
        createdAt: Carbon::parse('2026-11-01 09:00:00'),
    );

    $this->actingAs($data['admin'])
        ->get('/dashboard')
        ->assertInertia(fn (Assert $page) => $page
            ->where('unreadNotificationsCount', 1)
            ->has('notifications', 2)
            ->where('notifications.0.title', 'Notifikasi Pertama')
            ->where('notifications.1.title', 'Notifikasi Kedua')
            ->where('notifications.1.catatan_dinas', 'Catatan dari dinas.')
        );
});

test('notifikasi belum dibaca ditampilkan lebih dulu meskipun lebih lama', function () {
    $data = siapkanDataNotifikasi();

    buatNotifikasiUji(
        $data['admin'],
        ['title' => 'Belum Dibaca (lebih lama)'],
        createdAt: Carbon::parse('2026-11-01 08:00:00'),
    );

    buatNotifikasiUji(
        $data['admin'],
        ['title' => 'Sudah Dibaca (lebih baru)'],
        readAt: now()->toDateTimeString(),
        createdAt: Carbon::parse('2026-11-02 08:00:00'),
    );

    $this->actingAs($data['admin'])
        ->get(route('notifications.index'), ['Accept' => 'application/json'])
        ->assertOk()
        ->assertJsonPath('notifications.0.title', 'Belum Dibaca (lebih lama)')
        ->assertJsonPath('notifications.1.title', 'Sudah Dibaca (lebih baru)')
        ->assertJsonPath('unread_count', 1);
});
