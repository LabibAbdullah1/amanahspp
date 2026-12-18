<?php

namespace Tests\Feature;

use App\Models\Pengguna;
use App\Models\RiwayatKelasSantri;
use App\Models\Santri;
use App\Models\TagihanSpp;
use App\Models\TahunAjaran;
use App\Models\TransaksiPembayaran;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AmanahSppTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Uji langsung terhadap MySQL db_spp_mda karena aplikasi memakai stored procedure & trigger.
        config([
            'database.default' => 'mysql',
            'database.connections.mysql.host' => '127.0.0.1',
            'database.connections.mysql.database' => 'db_spp_mda',
            'database.connections.mysql.username' => 'root',
            'database.connections.mysql.password' => '',
        ]);
        DB::purge('mysql');
    }

    public function test_login_dan_rbac_berfungsi_sesuai_peran(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');

        $response = $this->post('/login', [
            'username' => 'penerima',
            'password' => 'password123',
            'remember' => '1',
        ]);
        $response->assertRedirect('/dashboard');

        $penerima = Pengguna::where('username', 'penerima')->firstOrFail();

        // Penerima bisa buka pembayaran, tapi ditolak (403) di master santri & audit log
        $this->actingAs($penerima)->get('/pembayaran')->assertOk();
        $this->actingAs($penerima)->get('/santri')->assertForbidden();
        $this->actingAs($penerima)->get('/audit-log')->assertForbidden();

        // Kepala bisa buka dashboard, laporan, audit log, tapi ditolak (403) di pembayaran
        $kepala = Pengguna::where('username', 'kepala')->firstOrFail();
        $this->actingAs($kepala)->get('/dashboard')->assertOk();
        $this->actingAs($kepala)->get('/laporan/rekap')->assertOk();
        $this->actingAs($kepala)->get('/audit-log')->assertOk();
        $this->actingAs($kepala)->get('/pembayaran')->assertForbidden();

        // Admin bisa buka master data
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $this->actingAs($admin)->get('/santri')->assertOk();
        $this->actingAs($admin)->get('/tahun-ajaran')->assertOk();
    }

    public function test_bayar_tunggal_rapel_dan_pembatalan_kuitansi_mengikuti_aturan_bisnis(): void
    {
        $penerima = Pengguna::where('username', 'penerima')->firstOrFail();
        $bendahara = Pengguna::where('username', 'bendahara')->firstOrFail();
        $tahunAktif = TahunAjaran::where('is_aktif', 1)->firstOrFail();

        $santri = Santri::create([
            'nis' => 'TEST-'.now()->format('His'),
            'nama_lengkap' => 'Santri Uji Automated',
            'jenis_kelamin' => 'L',
            'nama_wali' => 'Wali Uji',
            'no_hp_wali' => '081200009999',
            'status' => 'aktif',
            'tanggal_masuk' => '2026-07-01',
        ]);

        $riwayat = RiwayatKelasSantri::create([
            'id_santri' => $santri->id_santri,
            'id_kelas' => 1,
            'id_tahun_ajaran' => $tahunAktif->id_tahun_ajaran,
            'id_tarif' => 1,
        ]);

        $tagihan1 = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 1,
            'tahun' => 2026,
            'nominal_tagihan' => 40000,
            'status' => 'belum_bayar',
            'tanggal_jatuh_tempo' => '2026-01-10',
        ]);
        $tagihan2 = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 2,
            'tahun' => 2026,
            'nominal_tagihan' => 40000,
            'status' => 'belum_bayar',
            'tanggal_jatuh_tempo' => '2026-02-10',
        ]);
        $tagihan3 = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 3,
            'tahun' => 2026,
            'nominal_tagihan' => 40000,
            'status' => 'belum_bayar',
            'tanggal_jatuh_tempo' => '2026-03-10',
        ]);

        try {
            // 1. Bayar rapel 2 bulan: harus melunasi bulan 1 & 2 (terlama), bulan 3 tetap belum_bayar
            $this->actingAs($penerima)->post('/pembayaran/rapel', [
                'id_santri' => $santri->id_santri,
                'jumlah_bulan' => 2,
                'tanggal_bayar' => '2026-12-18',
                'metode_bayar' => 'tunai',
            ])->assertRedirect();

            $this->assertSame('lunas', $tagihan1->fresh()->status);
            $this->assertSame('lunas', $tagihan2->fresh()->status);
            $this->assertSame('belum_bayar', $tagihan3->fresh()->status);

            // 2. Bayar tunggal bulan 3
            $this->actingAs($penerima)->post('/pembayaran/tunggal', [
                'id_tagihan' => $tagihan3->id_tagihan,
                'tanggal_bayar' => '2026-12-18',
                'metode_bayar' => 'qris',
            ])->assertRedirect();

            $this->assertSame('lunas', $tagihan3->fresh()->status);

            // 3. Upaya bayar ganda pada tagihan3 harus ditolak oleh stored procedure (SQLSTATE 45000)
            $this->actingAs($penerima)->from('/pembayaran')->post('/pembayaran/tunggal', [
                'id_tagihan' => $tagihan3->id_tagihan,
                'tanggal_bayar' => '2026-12-18',
                'metode_bayar' => 'tunai',
            ])->assertRedirect('/pembayaran')->assertSessionHas('toast_error');

            // 4. Pembatalan kuitansi oleh bendahara mengembalikan status tagihan ke belum_bayar
            $trxList = TransaksiPembayaran::where('id_santri', $santri->id_santri)->get();
            foreach ($trxList as $trx) {
                $this->actingAs($bendahara)->delete("/transaksi/{$trx->id_transaksi}")->assertRedirect('/transaksi');
            }

            $this->assertSame('belum_bayar', $tagihan1->fresh()->status);
            $this->assertSame('belum_bayar', $tagihan2->fresh()->status);
            $this->assertSame('belum_bayar', $tagihan3->fresh()->status);
        } finally {
            $trxIds = TransaksiPembayaran::where('id_santri', $santri->id_santri)->pluck('id_transaksi')->all();
            TransaksiPembayaran::where('id_santri', $santri->id_santri)->delete();
            if ($trxIds !== []) {
                DB::table('log_aktivitas_spp')
                    ->where('tabel_terkait', 'transaksi_pembayaran')
                    ->whereIn('id_record', $trxIds)
                    ->delete();
            }
            DB::table('log_aktivitas_spp')
                ->where('tabel_terkait', 'transaksi_pembayaran')
                ->where(function ($q) use ($santri): void {
                    $q->where('data_lama', 'like', '%"id_santri":'.$santri->id_santri.'%')
                        ->orWhere('data_baru', 'like', '%"id_santri":'.$santri->id_santri.'%');
                })
                ->delete();
            TagihanSpp::where('id_riwayat', $riwayat->id_riwayat)->delete();
            $riwayat->delete();
            $santri->delete();
        }
    }

    public function test_laporan_rekap_bulanan_memanggil_stored_procedure(): void
    {
        $bendahara = Pengguna::where('username', 'bendahara')->firstOrFail();

        $this->actingAs($bendahara)
            ->get('/laporan/rekap?bulan=12&tahun=2026')
            ->assertOk()
            ->assertSee('Kelas 1');
    }

    public function test_admin_dapat_melakukan_crud_pengguna(): void
    {
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $uname = 'petugas_uji_'.now()->format('His');

        $this->actingAs($admin)->post('/pengguna', [
            'nama_lengkap' => 'Petugas Uji CRUD',
            'username' => $uname,
            'password' => 'rahasia123',
            'peran' => 'penerima',
        ])->assertRedirect();

        $created = Pengguna::where('username', $uname)->firstOrFail();

        try {
            $this->actingAs($admin)->get("/pengguna/{$created->id_pengguna}/edit")->assertOk();

            $this->actingAs($admin)->put("/pengguna/{$created->id_pengguna}", [
                'nama_lengkap' => 'Petugas Uji Diubah',
                'username' => $uname,
                'peran' => 'bendahara',
                'aktif' => '1',
            ])->assertRedirect('/pengguna');

            $this->assertSame('Petugas Uji Diubah', $created->fresh()->nama_lengkap);
            $this->assertSame('bendahara', $created->fresh()->peran);

            $this->actingAs($admin)->delete("/pengguna/{$created->id_pengguna}")->assertRedirect('/pengguna');
            $this->assertNull(Pengguna::find($created->id_pengguna));
        } finally {
            Pengguna::where('username', $uname)->delete();
        }
    }

    public function test_ubah_tarif_santri_tidak_mengubah_tagihan_yang_sudah_lunas(): void
    {
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $tahunAktif = TahunAjaran::where('is_aktif', 1)->firstOrFail();

        $santri = Santri::create([
            'nis' => 'TRF-'.now()->format('His'),
            'nama_lengkap' => 'Santri Uji Tarif',
            'jenis_kelamin' => 'P',
            'nama_wali' => 'Wali Uji Tarif',
            'status' => 'aktif',
            'tanggal_masuk' => '2026-07-01',
        ]);

        $riwayat = RiwayatKelasSantri::create([
            'id_santri' => $santri->id_santri,
            'id_kelas' => 1,
            'id_tahun_ajaran' => $tahunAktif->id_tahun_ajaran,
            'id_tarif' => 1, // 40.000
        ]);

        $tagihanLunas = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 4,
            'tahun' => 2026,
            'nominal_tagihan' => 40000,
            'status' => 'lunas',
            'tanggal_jatuh_tempo' => '2026-04-10',
        ]);

        $tagihanBelum = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 5,
            'tahun' => 2026,
            'nominal_tagihan' => 40000,
            'status' => 'belum_bayar',
            'tanggal_jatuh_tempo' => '2026-05-10',
        ]);

        try {
            $this->actingAs($admin)->get("/riwayat-kelas/{$riwayat->id_riwayat}/edit")->assertOk();

            $this->actingAs($admin)->put("/riwayat-kelas/{$riwayat->id_riwayat}", [
                'id_kelas' => 2,
                'id_tarif' => 3, // 60.000
                'terapkan_ke_belum_bayar' => '1',
            ])->assertRedirect();

            $this->assertSame(3, (int) $riwayat->fresh()->id_tarif);
            $this->assertEquals(40000.00, (float) $tagihanLunas->fresh()->nominal_tagihan);
            $this->assertEquals(60000.00, (float) $tagihanBelum->fresh()->nominal_tagihan);
        } finally {
            TagihanSpp::where('id_riwayat', $riwayat->id_riwayat)->delete();
            $riwayat->delete();
            $santri->delete();
        }
    }

    public function test_kuitansi_publik_signed_og_dan_rate_limit_20_per_menit(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $trx = TransaksiPembayaran::query()->firstOrFail();

        // Tanpa signature harus ditolak 403
        $this->get("/kuitansi-publik/{$trx->id_transaksi}")->assertForbidden();

        $signedUrl = URL::temporarySignedRoute(
            'kuitansi.publik',
            now()->addMinutes(30),
            ['transaksi' => $trx->id_transaksi]
        );

        $imageUrl = URL::temporarySignedRoute(
            'kuitansi.publik.image',
            now()->addMinutes(30),
            ['transaksi' => $trx->id_transaksi]
        );

        // Gambar Open Graph PNG valid
        $this->get($imageUrl)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png');

        // 1 (unsigned) + 1 (imageUrl) + 18 (signedUrl) = 20 akses; akses ke-21 terkena 429
        for ($i = 0; $i < 18; $i++) {
            $res = $this->get($signedUrl);
            $res->assertOk();
            if ($i === 0) {
                $res->assertSee('og:title', false);
                $res->assertSee('og:description', false);
                $res->assertSee('og:image', false);
            }
        }

        $this->get($signedUrl)->assertStatus(429);
    }

    public function test_logout_membersihkan_session_dan_mencegah_cache_dashboard(): void
    {
        $penerima = Pengguna::where('username', 'penerima')->firstOrFail();

        $dashboard = $this->actingAs($penerima)->get('/dashboard');
        $dashboard->assertOk();
        $this->assertStringContainsString('no-store', (string) $dashboard->headers->get('Cache-Control'));

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();

        $this->get('/dashboard')->assertRedirect('/login');
    }

    public function test_admin_dapat_melakukan_crud_tahun_ajaran(): void
    {
        $admin = Pengguna::where('username', 'admin')->firstOrFail();
        $namaTahun = '2099/'.now()->format('His');

        $this->actingAs($admin)->post('/tahun-ajaran', [
            'nama_tahun' => $namaTahun,
            'tanggal_mulai' => '2099-07-01',
            'tanggal_selesai' => '2100-06-30',
        ])->assertRedirect();

        $ta = TahunAjaran::where('nama_tahun', $namaTahun)->firstOrFail();

        try {
            $this->actingAs($admin)->get("/tahun-ajaran/{$ta->id_tahun_ajaran}/edit")->assertOk();

            $this->actingAs($admin)->put("/tahun-ajaran/{$ta->id_tahun_ajaran}", [
                'nama_tahun' => $namaTahun.'-U',
                'tanggal_mulai' => '2099-07-05',
                'tanggal_selesai' => '2100-06-25',
            ])->assertRedirect('/tahun-ajaran');

            $this->assertSame($namaTahun.'-U', $ta->fresh()->nama_tahun);

            $this->actingAs($admin)->delete("/tahun-ajaran/{$ta->id_tahun_ajaran}")->assertRedirect();
            $this->assertNull(TahunAjaran::find($ta->id_tahun_ajaran));
        } finally {
            TahunAjaran::where('id_tahun_ajaran', $ta->id_tahun_ajaran)->delete();
        }
    }

    public function test_kartu_spp_profil_sandi_dan_ekspor_tunggakan(): void
    {
        $penerima = Pengguna::where('username', 'penerima')->firstOrFail();
        $bendahara = Pengguna::where('username', 'bendahara')->firstOrFail();
        $santri = Santri::query()->firstOrFail();

        $this->actingAs($penerima)
            ->get("/santri/{$santri->id_santri}/kartu-spp?tahun=2026")
            ->assertOk()
            ->assertSee('Kartu Pembayaran SPP Tahun 2026');

        $this->actingAs($penerima)
            ->get('/profil/sandi')
            ->assertOk();

        $this->actingAs($bendahara)
            ->get('/laporan/tunggakan/export')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_penyesuaian_tarif_tunggakan_saat_bayar_hanya_ubah_belum_bayar_dan_tercatat_audit_log(): void
    {
        $penerima = Pengguna::where('username', 'penerima')->firstOrFail();
        $tahunAktif = TahunAjaran::where('is_aktif', 1)->firstOrFail();

        $santri = Santri::create([
            'nis' => 'ADJ-'.now()->format('His'),
            'nama_lengkap' => 'Santri Penyesuaian Tarif',
            'jenis_kelamin' => 'L',
            'nama_wali' => 'Wali Penyesuaian',
            'status' => 'aktif',
            'tanggal_masuk' => '2026-07-01',
        ]);

        $riwayat = RiwayatKelasSantri::create([
            'id_santri' => $santri->id_santri,
            'id_kelas' => 1,
            'id_tahun_ajaran' => $tahunAktif->id_tahun_ajaran,
            'id_tarif' => 2, // 50.000
        ]);

        $lunas = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 6,
            'tahun' => 2026,
            'nominal_tagihan' => 50000,
            'status' => 'lunas',
            'tanggal_jatuh_tempo' => '2026-06-10',
        ]);

        $belum = TagihanSpp::create([
            'id_riwayat' => $riwayat->id_riwayat,
            'bulan' => 7,
            'tahun' => 2026,
            'nominal_tagihan' => 50000,
            'status' => 'belum_bayar',
            'tanggal_jatuh_tempo' => '2026-07-10',
        ]);

        try {
            $this->actingAs($penerima)->post('/pembayaran/sesuaikan-tarif', [
                'id_santri' => $santri->id_santri,
                'id_tarif' => 1, // 40.000
                'alasan' => 'Keringanan biaya wali santri',
                'simpan_ke_riwayat' => '1',
            ])->assertRedirect();

            $this->assertEquals(50000.00, (float) $lunas->fresh()->nominal_tagihan);
            $this->assertEquals(40000.00, (float) $belum->fresh()->nominal_tagihan);
            $this->assertSame(1, (int) $riwayat->fresh()->id_tarif);

            $this->assertDatabaseHas('log_aktivitas_spp', [
                'tabel_terkait' => 'tagihan_spp',
                'id_record' => $belum->id_tagihan,
                'aksi' => 'UPDATE',
            ]);
        } finally {
            DB::table('log_aktivitas_spp')
                ->where('tabel_terkait', 'tagihan_spp')
                ->where('id_record', $belum->id_tagihan)
                ->delete();
            TagihanSpp::where('id_riwayat', $riwayat->id_riwayat)->delete();
            $riwayat->delete();
            $santri->delete();
        }
    }
}
