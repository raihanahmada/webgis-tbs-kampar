<?php

namespace Tests\Feature;

use App\Models\Pengiriman;
use App\Models\Pks;
use App\Models\User;
use App\Services\MutuTbs;
use Database\Seeders\PksSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BongkarTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $supir;

    private Pks $pks;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PksSeeder::class);
        $this->pks = Pks::firstOrFail();
        $this->admin = User::factory()->create(['role' => User::ADMIN_RAM]);
        $this->supir = User::factory()->create(['role' => User::SUPIR, 'plat' => 'BM 1 A']);
    }

    private function pengiriman(array $atribut = []): Pengiriman
    {
        return Pengiriman::create($atribut + [
            'admin_id' => $this->admin->id, 'supir_id' => $this->supir->id, 'pks_id' => $this->pks->id_pks, 'plat' => 'BM 1 A',
            'tonase' => 6, 'waktu_panen' => now()->subHours(15), 'fraksi' => 2, 'estimasi_dari_menit' => 30, 'estimasi_menit' => 60,
            'status' => Pengiriman::MENUNGGU, 'dikirim_at' => now()->subHours(3),
        ]);
    }

    /** Pengiriman yang sudah tiba 90 menit lalu, saat umur TBS 13,5 jam (Hijau). */
    private function sudahTiba(): Pengiriman
    {
        $nilai = MutuTbs::nilai(13.5, 2);

        return $this->pengiriman([
            'status' => Pengiriman::TIBA, 'berangkat_at' => now()->subHours(2)->subMinutes(30), 'tiba_at' => now()->subMinutes(90),
            'jarak_tiba_km' => 0.2, 'umur_jam' => 13.5, 'alb' => $nilai['alb'], 'status_mutu' => $nilai['status'],
        ]);
    }

    public function test_alb_dan_status_dihitung_ulang_sampai_jam_bongkar(): void
    {
        $p = $this->sudahTiba();

        $this->actingAs($this->supir)->get(route('supir.show', $p))->assertOk()->assertSee('Muatan sudah dibongkar');
        $this->actingAs($this->supir)->post(route('supir.bongkar', $p))->assertRedirect(route('supir.show', $p));

        $p->refresh();
        $harapan = MutuTbs::nilai(15.0, 2);
        $this->assertNotNull($p->bongkar_at);
        $this->assertEqualsWithDelta(15.0, $p->umur_bongkar_jam, 0.02);
        $this->assertEqualsWithDelta($harapan['alb'], $p->alb_bongkar, 0.001);
        $this->assertSame(MutuTbs::HIJAU, $p->status_mutu_bongkar);

        // nilai saat tiba tetap tersimpan
        $this->assertEqualsWithDelta(13.5, $p->umur_jam, 0.001);
        $this->assertSame(Pengiriman::TIBA, $p->status);
    }

    public function test_status_bisa_berubah_dari_hijau_saat_tiba_menjadi_kuning_saat_bongkar(): void
    {
        $p = $this->pengiriman([
            'waktu_panen' => now()->subHours(17), 'status' => Pengiriman::TIBA,
            'berangkat_at' => now()->subHours(3), 'tiba_at' => now()->subHours(2),
            'umur_jam' => 15, 'alb' => 1.88, 'status_mutu' => MutuTbs::HIJAU,
        ]);

        $this->actingAs($this->supir)->post(route('supir.bongkar', $p));

        $p->refresh();
        $this->assertSame(MutuTbs::HIJAU, $p->status_mutu);
        $this->assertSame(MutuTbs::KUNING, $p->status_mutu_bongkar);
        $this->assertSame(MutuTbs::KUNING, $p->statusMutuAkhir());
    }

    public function test_bongkar_hanya_setelah_tiba_sekali_dan_oleh_supirnya(): void
    {
        $jalan = $this->pengiriman(['status' => Pengiriman::BERANGKAT, 'berangkat_at' => now()->subHour()]);
        $this->actingAs($this->supir)->post(route('supir.bongkar', $jalan))->assertStatus(409);

        $tiba = $this->sudahTiba();
        $lain = User::factory()->create(['role' => User::SUPIR]);
        $this->actingAs($lain)->post(route('supir.bongkar', $tiba))->assertForbidden();

        $this->actingAs($this->supir)->post(route('supir.bongkar', $tiba))->assertRedirect();
        $this->actingAs($this->supir)->post(route('supir.bongkar', $tiba))->assertStatus(409);
    }

    public function test_tugas_tetap_aktif_di_hp_supir_sampai_dibongkar(): void
    {
        $p = $this->sudahTiba();

        $this->actingAs($this->supir)->get(route('supir.index'))->assertOk()->assertSee('Menunggu bongkar');

        $this->actingAs($this->supir)->post(route('supir.bongkar', $p));

        $this->actingAs($this->supir)->get(route('supir.index'))->assertOk()
            ->assertDontSee('Menunggu bongkar')->assertSee('Selesai hari ini')->assertSee('dibongkar');
    }

    public function test_monitoring_rekap_dan_csv_memakai_status_akhir(): void
    {
        $belum = $this->sudahTiba();
        $sudah = $this->pengiriman([
            'waktu_panen' => now()->subHours(17), 'status' => Pengiriman::TIBA,
            'berangkat_at' => now()->subHours(3), 'tiba_at' => now()->subHours(2), 'jarak_tiba_km' => 0.3,
            'umur_jam' => 15, 'alb' => 1.88, 'status_mutu' => MutuTbs::HIJAU,
            'bongkar_at' => now()->subHour(), 'umur_bongkar_jam' => 16, 'alb_bongkar' => 1.87, 'status_mutu_bongkar' => MutuTbs::KUNING,
        ]);

        $this->actingAs($this->admin)->get(route('admin.monitoring'))->assertOk()
            ->assertSee('Menunggu bongkar di PKS')->assertSee('Umur TBS sekarang')->assertSee('Status akhir');

        // filter Kuning: hanya yang Kuning saat bongkar; filter Hijau: yang belum dibongkar dan Hijau saat tiba
        $this->actingAs($this->admin)->get(route('admin.rekap', ['status' => 'Kuning']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$sudah->id]);
        $this->actingAs($this->admin)->get(route('admin.rekap', ['status' => 'Hijau']))->assertOk()
            ->assertViewHas('rows', fn ($rows) => $rows->pluck('id')->all() === [$belum->id]);
        $this->actingAs($this->admin)->get(route('admin.rekap'))->assertOk()
            ->assertViewHas('jumlah', fn ($jumlah) => $jumlah['Hijau'] === 1 && $jumlah['Kuning'] === 1);

        $csv = $this->actingAs($this->admin)->get(route('admin.rekap.ekspor'))->assertOk()->streamedContent();
        $this->assertStringContainsString('Status saat bongkar', $csv);
        $this->assertStringContainsString('belum', $csv);
    }
}
