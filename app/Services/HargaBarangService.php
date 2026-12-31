<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\BarangMasuk;
use App\Models\BarangMasukDetail;
use App\Models\LogHargaBarang;
use App\Models\MutasiStok;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;

class HargaBarangService
{
    public function handleCreate(BarangMasuk $barangMasuk): void
    {
        $groupedDetails = $barangMasuk->detail->groupBy('id_barang');

        foreach ($groupedDetails as $barangId => $details) {
            $barang = Barang::lockForUpdate()->find($barangId);

            if (! $barang) {
                continue;
            }

            $qtyBaru = round((float) $details->sum('jumlah'), 2);

            if ($qtyBaru <= 0) {
                continue;
            }

            $stokSesudah = round((float) $barang->stok, 2);
            $stokSebelum = max(round($stokSesudah - $qtyBaru, 2), 0);
            $hargaSebelum = (int) $barang->harga_beli;
            $hargaBaruInput = (int) round($this->resolveUnitPrice($details));
            $hargaSesudah = $this->calculateAveragePrice($stokSebelum, $hargaSebelum, $qtyBaru, $hargaBaruInput);

            $barang->update([
                'harga_beli' => $hargaSesudah,
            ]);

            $this->writeLog([
                'barang' => $barang,
                'barang_masuk' => $barangMasuk,
                'proses' => 'create',
                'stok_sebelum' => $stokSebelum,
                'harga_sebelum' => $hargaSebelum,
                'qty_lama' => 0,
                'harga_lama' => null,
                'qty_baru' => $qtyBaru,
                'harga_baru_input' => $hargaBaruInput,
                'stok_sesudah' => $stokSesudah,
                'harga_sesudah' => $hargaSesudah,
                'keterangan' => 'Harga beli barang dihitung menggunakan rumus rata-rata tertimbang saat barang masuk dibuat.',
            ]);
        }
    }

    public function handleUpdate(BarangMasuk $barangMasuk, Collection $oldDetails): void
    {
        $oldGrouped = $oldDetails->groupBy('id_barang');
        $newGrouped = $barangMasuk->detail->groupBy('id_barang');
        $barangIds = $oldGrouped->keys()->merge($newGrouped->keys())->unique();

        foreach ($barangIds as $barangId) {
            $barang = Barang::lockForUpdate()->find($barangId);

            if (! $barang) {
                continue;
            }

            $oldItemDetails = $oldGrouped->get($barangId, collect());
            $newItemDetails = $newGrouped->get($barangId, collect());

            $qtyLama = round((float) $oldItemDetails->sum('jumlah'), 2);
            $hargaLama = $qtyLama > 0 ? (int) round($this->resolveUnitPrice($oldItemDetails)) : null;
            $qtyBaru = round((float) $newItemDetails->sum('jumlah'), 2);
            $hargaBaru = $qtyBaru > 0 ? (int) round($this->resolveUnitPrice($newItemDetails)) : null;

            $stokSesudah = round((float) $barang->stok, 2);
            $hargaSebelum = (int) $barang->harga_beli;

            [$hargaSesudah, $stokSebelum, $keterangan] = $this->recalculateFromAnchorOrFallback(
                $barang,
                $barangMasuk->id,
                'update',
                $qtyLama,
                $hargaLama,
                $qtyBaru,
                $hargaBaru
            );

            $barang->update([
                'harga_beli' => $hargaSesudah,
            ]);

            $this->writeLog([
                'barang' => $barang,
                'barang_masuk' => $barangMasuk,
                'proses' => 'update',
                'stok_sebelum' => $stokSebelum,
                'harga_sebelum' => $hargaSebelum,
                'qty_lama' => $qtyLama,
                'harga_lama' => $hargaLama,
                'qty_baru' => $qtyBaru,
                'harga_baru_input' => $hargaBaru,
                'stok_sesudah' => $stokSesudah,
                'harga_sesudah' => $hargaSesudah,
                'keterangan' => $keterangan,
            ]);
        }
    }

    public function handleDelete(BarangMasuk $barangMasuk, Collection $deletedDetails): void
    {
        $groupedDetails = $deletedDetails->groupBy('id_barang');

        foreach ($groupedDetails as $barangId => $details) {
            $barang = Barang::lockForUpdate()->find($barangId);

            if (! $barang) {
                continue;
            }

            $qtyLama = round((float) $details->sum('jumlah'), 2);
            $hargaLama = $qtyLama > 0 ? (int) round($this->resolveUnitPrice($details)) : null;
            $stokSesudah = round((float) $barang->stok, 2);
            $hargaSebelum = (int) $barang->harga_beli;

            [$hargaSesudah, $stokSebelum, $keterangan] = $this->recalculateFromAnchorOrFallback(
                $barang,
                $barangMasuk->id,
                'delete',
                $qtyLama,
                $hargaLama,
                0,
                null
            );

            $barang->update([
                'harga_beli' => $hargaSesudah,
            ]);

            $this->writeLog([
                'barang' => $barang,
                'barang_masuk' => $barangMasuk,
                'proses' => 'delete',
                'stok_sebelum' => $stokSebelum,
                'harga_sebelum' => $hargaSebelum,
                'qty_lama' => $qtyLama,
                'harga_lama' => $hargaLama,
                'qty_baru' => 0,
                'harga_baru_input' => null,
                'stok_sesudah' => $stokSesudah,
                'harga_sesudah' => $hargaSesudah,
                'keterangan' => $keterangan,
            ]);
        }
    }

    private function recalculateFromAnchorOrFallback(
        Barang $barang,
        int $barangMasukId,
        string $proses,
        float $qtyLama,
        ?int $hargaLama,
        float $qtyBaru,
        ?int $hargaBaru
    ): array {
        $anchor = LogHargaBarang::where('id_barang', $barang->id)
            ->orderBy('id')
            ->first();

        if ($anchor) {
            $result = $this->replayFromAnchor($barang->id, $anchor);

            if ($result !== null) {
                return [
                    $result['harga'],
                    $result['stok_awal'],
                    'Harga beli barang dihitung ulang dari log acuan dan mutasi stok setelah transaksi barang masuk diubah.',
                ];
            }
        }

        $fallback = $this->fallbackRecalculate($barang, $qtyLama, $hargaLama, $qtyBaru, $hargaBaru);

        return [
            $fallback['harga'],
            $fallback['stok_awal'],
            'Harga beli barang dihitung ulang dengan perhitungan koreksi transaksi karena belum ada log acuan harga sebelumnya.',
        ];
    }

    private function replayFromAnchor(int $barangId, LogHargaBarang $anchor): ?array
    {
        $stok = round((float) $anchor->stok_sebelum, 2);
        $harga = (int) $anchor->harga_sebelum;

        $mutasiList = MutasiStok::where('id_barang', $barangId)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get();

        $startFound = false;

        foreach ($mutasiList as $mutasi) {
            if (! $startFound) {
                if ((int) $mutasi->id_barang_masuk === (int) $anchor->id_barang_masuk) {
                    $startFound = true;
                } else {
                    continue;
                }
            }

            if ((float) $mutasi->jumlah > 0 && $mutasi->id_barang_masuk) {
                $detail = BarangMasukDetail::where('id_masuk', $mutasi->id_barang_masuk)
                    ->where('id_barang', $barangId)
                    ->first();

                $hargaMasuk = $detail ? (int) $detail->harga_beli : $harga;
                $harga = $this->calculateAveragePrice($stok, $harga, round((float) $mutasi->jumlah, 2), $hargaMasuk);
            }

            $stok = round($stok + (float) $mutasi->jumlah, 2);
        }

        if (! $startFound) {
            return null;
        }

        return [
            'stok_awal' => round((float) $anchor->stok_sebelum, 2),
            'harga' => max($harga, 0),
        ];
    }

    private function fallbackRecalculate(
        Barang $barang,
        float $qtyLama,
        ?int $hargaLama,
        float $qtyBaru,
        ?int $hargaBaru
    ): array {
        $stokSesudah = round((float) $barang->stok, 2);
        $hargaSebelum = (int) $barang->harga_beli;
        $stokSebelum = max(round($stokSesudah - $qtyBaru + $qtyLama, 2), 0);

        if ($qtyLama <= 0 || $hargaLama === null) {
            return [
                'stok_awal' => $stokSebelum,
                'harga' => $qtyBaru > 0 && $hargaBaru !== null
                    ? $this->calculateAveragePrice(max(round($stokSesudah - $qtyBaru, 2), 0), $hargaSebelum, $qtyBaru, $hargaBaru)
                    : $hargaSebelum,
            ];
        }

        $stokDasar = round($stokSebelum - $qtyLama, 2);
        $nilaiSebelum = ($stokSebelum * $hargaSebelum) - ($qtyLama * $hargaLama);

        if ($stokDasar < 0 || $nilaiSebelum < 0) {
            return [
                'stok_awal' => $stokSebelum,
                'harga' => $hargaSebelum,
            ];
        }

        $hargaDasar = $stokDasar > 0 ? (int) round($nilaiSebelum / $stokDasar) : 0;
        $hargaAkhir = $qtyBaru > 0 && $hargaBaru !== null
            ? $this->calculateAveragePrice($stokDasar, $hargaDasar, $qtyBaru, $hargaBaru)
            : $hargaDasar;

        return [
            'stok_awal' => $stokSebelum,
            'harga' => $hargaAkhir,
        ];
    }

    private function calculateAveragePrice(float $qtyLama, int $hargaLama, float $qtyBaru, int $hargaBaru): int
    {
        $totalQty = $qtyLama + $qtyBaru;

        if ($totalQty <= 0) {
            return 0;
        }

        $totalNilai = ($qtyLama * $hargaLama) + ($qtyBaru * $hargaBaru);

        return (int) round($totalNilai / $totalQty);
    }

    private function resolveUnitPrice(Collection $details): float
    {
        $qty = (float) $details->sum('jumlah');

        if ($qty <= 0) {
            return 0;
        }

        return (float) $details->sum('sub_total') / $qty;
    }

    private function writeLog(array $payload): void
    {
        LogHargaBarang::create([
            'id_barang' => $payload['barang']->id,
            'id_barang_masuk' => $payload['barang_masuk']->id,
            'id_user' => Auth::id(),
            'proses' => $payload['proses'],
            'stok_sebelum' => $payload['stok_sebelum'],
            'harga_sebelum' => $payload['harga_sebelum'],
            'qty_lama' => $payload['qty_lama'],
            'harga_lama' => $payload['harga_lama'],
            'qty_baru' => $payload['qty_baru'],
            'harga_baru_input' => $payload['harga_baru_input'],
            'stok_sesudah' => $payload['stok_sesudah'],
            'harga_sesudah' => $payload['harga_sesudah'],
            'keterangan' => $payload['keterangan'],
        ]);
    }
}
