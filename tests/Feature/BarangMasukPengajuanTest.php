<?php

namespace Tests\Feature;

use App\Http\Controllers\BarangMasukController;
use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\PengajuanBarang;
use App\Models\PengajuanBarangDetail;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class BarangMasukPengajuanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('supplier', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
        });

        Schema::create('satuan', function (Blueprint $table) {
            $table->id();
            $table->string('nama_satuan');
        });

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->unsignedBigInteger('id_satuan')->nullable();
        });

        Schema::create('pengajuan_barang', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->unsignedBigInteger('id_supplier');
            $table->unsignedBigInteger('total_harga')->default(0);
            $table->unsignedInteger('jum_item')->default(0);
            $table->unsignedTinyInteger('status')->default(0);
            $table->text('keterangan')->nullable();
        });

        Schema::create('pengajuan_barang_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan');
            $table->unsignedBigInteger('id_barang');
            $table->unsignedInteger('jumlah');
            $table->unsignedBigInteger('harga_beli');
            $table->unsignedBigInteger('sub_total');
            $table->text('keterangan')->nullable();
        });

        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_pengajuan')->nullable();
        });
    }

    public function test_detail_pengajuan_disetujui_dikirim_untuk_mengisi_barang_masuk(): void
    {
        $supplier = \App\Models\Supplier::create(['nama' => 'Supplier Tes']);
        $satuan = \App\Models\Satuan::create(['nama_satuan' => 'PCS']);
        $barang = Barang::create(['nama' => 'Semen', 'id_satuan' => $satuan->id]);
        $pengajuan = PengajuanBarang::create([
            'tanggal' => '2026-12-27',
            'id_supplier' => $supplier->id,
            'status' => 1,
        ]);

        PengajuanBarangDetail::create([
            'id_pengajuan' => $pengajuan->id,
            'id_barang' => $barang->id,
            'jumlah' => 12,
            'harga_beli' => 70000,
            'sub_total' => 840000,
            'keterangan' => 'Pengadaan tahap awal',
        ]);

        $response = app(BarangMasukController::class)->detailPengajuan((string) $pengajuan->id);
        $payload = $response->getData(true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($supplier->id, $payload['data']['id_supplier']);
        $this->assertSame($barang->id, $payload['data']['details'][0]['id_barang']);
        $this->assertSame(12, $payload['data']['details'][0]['jumlah']);
        $this->assertSame(70000, $payload['data']['details'][0]['harga_beli']);
        $this->assertSame('PCS', $payload['data']['details'][0]['satuan']);

        $barangMasuk = BarangMasuk::create(['id_pengajuan' => $pengajuan->id]);
        $this->assertSame($pengajuan->id, (int) $barangMasuk->pengajuan->id);
    }

    public function test_pengajuan_yang_belum_disetujui_tidak_bisa_dipakai(): void
    {
        $supplier = \App\Models\Supplier::create(['nama' => 'Supplier Tes']);
        $pengajuan = PengajuanBarang::create([
            'tanggal' => '2026-12-27',
            'id_supplier' => $supplier->id,
            'status' => 0,
        ]);

        $response = app(BarangMasukController::class)->detailPengajuan((string) $pengajuan->id);

        $this->assertSame(422, $response->getStatusCode());
    }
}
