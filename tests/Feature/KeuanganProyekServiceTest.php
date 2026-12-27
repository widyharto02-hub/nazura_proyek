<?php

namespace Tests\Feature;

use App\Models\Pengeluaran;
use App\Services\KeuanganProyekService;
use App\Services\RealisasiMaterialService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Tests\TestCase;

class KeuanganProyekServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('kategori_transaksi', function (Blueprint $table) {
            $table->id();
            $table->string('kode');
        });

        Schema::create('pengeluaran', function (Blueprint $table) {
            $table->id();
            $table->string('app_source')->nullable();
            $table->unsignedBigInteger('id_project')->nullable();
            $table->string('sumber');
            $table->unsignedBigInteger('ref_id');
            $table->date('tanggal');
            $table->unsignedBigInteger('nominal');
            $table->unsignedBigInteger('id_kategori_transaksi');
            $table->unsignedBigInteger('id_metode_bayar')->nullable();
            $table->unsignedBigInteger('id_bank')->nullable();
            $table->unsignedBigInteger('id_lokasi')->nullable();
            $table->string('lampiran')->nullable();
            $table->text('keterangan')->nullable();
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('harga_beli')->default(0);
        });

        Schema::create('master_project_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_master_project');
            $table->unsignedBigInteger('id_master_project_pekerjaan')->nullable();
            $table->string('tipe');
            $table->unsignedBigInteger('id_barang')->nullable();
            $table->string('nama_item')->nullable();
            $table->string('satuan')->nullable();
            $table->decimal('qty', 12, 2)->default(0);
            $table->unsignedBigInteger('harga_satuan')->default(0);
            $table->unsignedBigInteger('sub_total')->default(0);
        });

        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->unsignedBigInteger('id_project')->nullable();
            $table->unsignedBigInteger('id_lokasi')->nullable();
            $table->unsignedBigInteger('id_kavling')->nullable();
            $table->unsignedBigInteger('id_tukang')->nullable();
            $table->text('keterangan')->nullable();
            $table->string('lampiran')->nullable();
        });

        Schema::create('barang_keluar_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_barang_keluar');
            $table->unsignedBigInteger('id_barang');
            $table->unsignedBigInteger('id_master_project_pekerjaan')->nullable();
            $table->unsignedInteger('jumlah');
            $table->text('keterangan')->nullable();
        });
    }

    public function test_pencatatan_gagal_jika_kategori_keuangan_tidak_ada(): void
    {
        $this->expectException(RuntimeException::class);

        KeuanganProyekService::catat(
            KeuanganProyekService::SUMBER_PEMBAYARAN_TUKANG,
            12,
            '2026-12-27',
            500000
        );
    }

    public function test_pencatatan_menulis_pengeluaran_proyek_dengan_kategori_yang_benar(): void
    {
        $kategoriId = \App\Models\KategoriTransaksi::create(['kode' => '4003'])->id;

        $pengeluaranId = KeuanganProyekService::catat(
            KeuanganProyekService::SUMBER_PEMBAYARAN_TUKANG,
            12,
            '2026-12-27',
            500000,
            'Upah tukang'
        );

        $pengeluaran = Pengeluaran::findOrFail($pengeluaranId);

        $this->assertSame('PROYEK', $pengeluaran->app_source);
        $this->assertSame($kategoriId, (int) $pengeluaran->id_kategori_transaksi);
        $this->assertSame(500000, (int) $pengeluaran->nominal);
    }

    public function test_realisasi_material_menggabungkan_rab_berulang_tanpa_menghitung_pengeluaran_ganda(): void
    {
        \App\Models\Barang::create(['harga_beli' => 200]);
        \App\Models\MasterProjectDetail::create([
            'id_master_project' => 3,
            'id_master_project_pekerjaan' => 8,
            'tipe' => 'material',
            'id_barang' => 1,
            'qty' => 5,
            'harga_satuan' => 100,
            'sub_total' => 500,
        ]);
        \App\Models\MasterProjectDetail::create([
            'id_master_project' => 3,
            'id_master_project_pekerjaan' => 8,
            'tipe' => 'material',
            'id_barang' => 1,
            'qty' => 5,
            'harga_satuan' => 100,
            'sub_total' => 500,
        ]);

        $barangKeluar = \App\Models\BarangKeluar::create([
            'tanggal' => '2026-12-27',
            'id_kavling' => 5,
        ]);

        \App\Models\BarangKeluarDetail::create([
            'id_barang_keluar' => $barangKeluar->id,
            'id_barang' => 1,
            'id_master_project_pekerjaan' => 8,
            'jumlah' => 4,
        ]);
        \App\Models\BarangKeluarDetail::create([
            'id_barang_keluar' => $barangKeluar->id,
            'id_barang' => 1,
            'id_master_project_pekerjaan' => 8,
            'jumlah' => 3,
        ]);

        $this->assertSame(700, app(RealisasiMaterialService::class)->totalUntukUnit(5));
    }
}
