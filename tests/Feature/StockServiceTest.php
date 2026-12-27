<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\BarangKeluar;
use App\Models\BarangMasuk;
use App\Models\HistoryBarang;
use App\Models\MutasiStok;
use App\Services\StockService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('barang', function (Blueprint $table) {
            $table->id();
            $table->string('nama')->nullable();
            $table->unsignedInteger('stok_awal')->default(0);
            $table->unsignedInteger('stok_minimal')->default(0);
            $table->unsignedInteger('stok')->default(0);
            $table->unsignedBigInteger('harga_beli')->default(0);
        });

        Schema::create('barang_masuk', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
        });

        Schema::create('barang_masuk_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_masuk');
            $table->unsignedBigInteger('id_barang');
            $table->unsignedInteger('jumlah');
        });

        Schema::create('barang_keluar', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
        });

        Schema::create('barang_keluar_detail', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_barang_keluar');
            $table->unsignedBigInteger('id_barang');
            $table->unsignedInteger('jumlah');
        });

        Schema::create('mutasi_stok', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->nullable();
            $table->unsignedBigInteger('id_barang_masuk')->nullable();
            $table->unsignedBigInteger('id_barang_keluar')->nullable();
            $table->unsignedBigInteger('id_realisasi_bahan')->nullable();
            $table->unsignedBigInteger('id_barang');
            $table->integer('jumlah');
            $table->integer('stok_sisa')->default(0);
        });

        Schema::create('history_barang', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal')->nullable();
            $table->unsignedBigInteger('id_barang');
            $table->unsignedBigInteger('id_barang_masuk')->nullable();
            $table->unsignedBigInteger('id_barang_keluar')->nullable();
            $table->unsignedBigInteger('id_mutasi_stok');
            $table->string('tipe');
            $table->unsignedInteger('masuk')->default(0);
            $table->unsignedInteger('keluar')->default(0);
            $table->integer('stok')->default(0);
        });
    }

    public function test_saldo_stok_dihitung_ulang_saat_transaksi_ditambah_diubah_dan_dihapus(): void
    {
        $barang = Barang::create([
            'nama' => 'Barang tes',
            'stok_awal' => 0,
            'stok' => 0,
            'stok_minimal' => 0,
            'harga_beli' => 1000,
        ]);

        $barangMasuk = BarangMasuk::create(['tanggal' => '2026-01-01']);
        $barangMasuk->detail()->create(['id_barang' => $barang->id, 'jumlah' => 10]);
        $barangMasuk->load('detail');

        $barangKeluar = BarangKeluar::create(['tanggal' => '2026-01-02']);
        $barangKeluar->detail()->create(['id_barang' => $barang->id, 'jumlah' => 4]);
        $barangKeluar->load('detail');

        $stockService = app(StockService::class);
        $stockService->addBarangMasuk($barangMasuk);
        $stockService->addBarangKeluar($barangKeluar);

        $this->assertSame(6, (int) $barang->fresh()->stok);

        $barangKeluar->detail()->delete();
        $barangKeluar->detail()->create(['id_barang' => $barang->id, 'jumlah' => 7]);
        $barangKeluar->load('detail');
        $stockService->updateBarangKeluar($barangKeluar);

        $this->assertSame(3, (int) $barang->fresh()->stok);
        $this->assertSame(2, HistoryBarang::count());
        $this->assertSame(7, (int) HistoryBarang::where('tipe', 'KELUAR')->value('keluar'));

        $stockService->deleteBarangKeluar($barangKeluar);
        $this->assertSame(10, (int) $barang->fresh()->stok);

        $stockService->deleteBarangMasuk($barangMasuk);
        $this->assertSame(0, (int) $barang->fresh()->stok);
        $this->assertSame(0, MutasiStok::count());
        $this->assertSame(0, HistoryBarang::count());
    }
}
