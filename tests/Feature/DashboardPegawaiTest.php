<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\MembuatData;
use Tests\TestCase;

/**
 * Dashboard: pegawai dengan arsip terbanyak dan pegawai yang belum punya arsip.
 */
class DashboardPegawaiTest extends TestCase
{
    use RefreshDatabase, MembuatData;

    private $keuangan;
    private $kesehatan;
    private $keu1;
    private $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');

        $this->keuangan = $this->buatDivisi('Keuangan');
        $this->kesehatan = $this->buatDivisi('Kesehatan');
        $folder = $this->buatFolder('Jabatan');

        $this->keu1 = $this->buatUser($this->keuangan);
        $kes1 = $this->buatUser($this->kesehatan);
        $this->admin = $this->buatSuperadmin();

        // Keuangan: Alfa 3 arsip, Beta 1 arsip, Gamma & Delta belum punya arsip
        $alfa = $this->buatPegawai($this->keuangan, ['nama' => 'Alfa Keuangan']);
        $beta = $this->buatPegawai($this->keuangan, ['nama' => 'Beta Keuangan']);
        $this->buatPegawai($this->keuangan, ['nama' => 'Gamma Keuangan']);
        $this->buatPegawai($this->keuangan, ['nama' => 'Delta Keuangan']);

        foreach (range(1, 3) as $i) {
            $this->buatArsip($this->keuangan, $folder, $this->keu1, ['employee_id' => $alfa->id], 1);
        }
        $this->buatArsip($this->keuangan, $folder, $this->keu1, ['employee_id' => $beta->id], 1);

        // Kesehatan: Sigma 5 arsip (terbanyak se-instansi), Omega belum punya arsip
        $sigma = $this->buatPegawai($this->kesehatan, ['nama' => 'Sigma Kesehatan']);
        $this->buatPegawai($this->kesehatan, ['nama' => 'Omega Kesehatan']);
        foreach (range(1, 5) as $i) {
            $this->buatArsip($this->kesehatan, $folder, $kes1, ['employee_id' => $sigma->id], 1);
        }
    }

    public function test_user_melihat_peringkat_pegawai_divisinya_saja(): void
    {
        $response = $this->actingAs($this->keu1)->get(route('dashboard'))->assertOk();

        $terbanyak = $response->viewData('pegawaiTerbanyak');

        // Urut dari terbanyak, hanya yang punya arsip, hanya divisi sendiri
        $this->assertSame(['Alfa Keuangan', 'Beta Keuangan'], $terbanyak->pluck('nama')->all());
        $this->assertSame(3, $terbanyak->first()->archives_count);
        $this->assertSame(1, $terbanyak->last()->archives_count);

        $response->assertDontSee('Sigma Kesehatan');
    }

    public function test_user_melihat_pegawai_yang_belum_punya_arsip(): void
    {
        $response = $this->actingAs($this->keu1)->get(route('dashboard'))->assertOk();

        $kosong = $response->viewData('pegawaiKosong')->pluck('nama')->all();

        $this->assertEqualsCanonicalizing(['Delta Keuangan', 'Gamma Keuangan'], $kosong);
        $this->assertSame(2, $response->viewData('jumlahKosong'));
        $response->assertDontSee('Omega Kesehatan');
    }

    public function test_superadmin_melihat_peringkat_dan_pegawai_kosong_lintas_divisi(): void
    {
        $response = $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();

        $this->assertSame(
            ['Sigma Kesehatan', 'Alfa Keuangan', 'Beta Keuangan'],
            $response->viewData('pegawaiTerbanyak')->pluck('nama')->all()
        );

        $this->assertSame(3, $response->viewData('jumlahKosong')); // Gamma, Delta, Omega
        $this->assertSame(6, $response->viewData('totalPegawai'));
    }

    public function test_peringkat_dibatasi_lima_pegawai(): void
    {
        foreach (range(1, 6) as $i) {
            $pegawai = $this->buatPegawai($this->keuangan, ['nama' => "Pegawai Tambahan {$i}"]);
            $this->buatArsip($this->keuangan, \App\Models\Folder::first(), $this->keu1, ['employee_id' => $pegawai->id]);
        }

        $response = $this->actingAs($this->admin)->get(route('dashboard'));

        $this->assertCount(5, $response->viewData('pegawaiTerbanyak'));
    }

    public function test_pesan_kosong_muncul_jika_belum_ada_pegawai(): void
    {
        $divisiBaru = $this->buatDivisi('Dapur');
        $userBaru = $this->buatUser($divisiBaru);

        $this->actingAs($userBaru)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Belum ada pegawai yang memiliki arsip.')
            ->assertSee('Semua pegawai sudah memiliki arsip.');
    }
}
