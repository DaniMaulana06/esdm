<?php

use App\Models\AuditLogs;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('tamu diarahkan ke halaman login', function () {
    $this->get('/audit-logs')->assertRedirect('/login');
});

test('operator BKU tidak boleh mengakses audit log', function () {
    $user = User::factory()->create(['role' => 'operator_bku']);

    $this->actingAs($user)
        ->get('/audit-logs')
        ->assertForbidden();
});

test('pimpinan dapat melihat halaman audit log', function () {
    $user = User::factory()->create(['role' => 'pimpinan']);

    AuditLogs::create([
        'user_id' => $user->id,
        'action' => 'APPROVE_REVISI_LAPORAN_HARIAN',
        'auditable_type' => 'App\\Models\\LaporanHarian',
        'auditable_id' => 10,
        'old_values' => ['total_produksi' => 100],
        'new_values' => ['total_produksi' => 120],
        'ip_address' => '127.0.0.1',
    ]);

    $this->actingAs($user)
        ->get('/audit-logs')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('AuditLogs/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'APPROVE_REVISI_LAPORAN_HARIAN')
            ->where('logs.data.0.user.name', $user->name)
        );
});

test('admin dapat memfilter audit log berdasarkan aksi', function () {
    $user = User::factory()->create(['role' => 'admin']);

    AuditLogs::create([
        'user_id' => $user->id,
        'action' => 'APPROVE_REVISI_LAPORAN_HARIAN',
        'auditable_type' => 'App\\Models\\LaporanHarian',
        'auditable_id' => 1,
        'old_values' => ['total_lifting' => 80],
        'new_values' => ['total_lifting' => 90],
    ]);

    AuditLogs::create([
        'user_id' => $user->id,
        'action' => 'UPDATE_LAPORAN_HARIAN',
        'auditable_type' => 'App\\Models\\LaporanHarian',
        'auditable_id' => 2,
        'old_values' => ['total_lifting' => 70],
        'new_values' => ['total_lifting' => 75],
    ]);

    $this->actingAs($user)
        ->get('/audit-logs?action=APPROVE_REVISI_LAPORAN_HARIAN')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('AuditLogs/Index')
            ->has('logs.data', 1)
            ->where('logs.data.0.action', 'APPROVE_REVISI_LAPORAN_HARIAN')
            ->where('filters.action', 'APPROVE_REVISI_LAPORAN_HARIAN')
        );
});
