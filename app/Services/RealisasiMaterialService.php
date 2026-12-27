<?php

namespace App\Services;

use App\Models\BarangKeluar;
use App\Models\MasterProjectDetail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class RealisasiMaterialService
{
    public function totalUntukUnit(int $idKavling, ?string $dari = null, ?string $sampai = null): int
    {
        return $this->totalUntuk('id_kavling', $idKavling, $dari, $sampai);
    }

    public function totalUntukProject(int $idProject, ?string $dari = null, ?string $sampai = null): int
    {
        return $this->totalUntuk('id_project', $idProject, $dari, $sampai);
    }

    public function totalPerUnit(): Collection
    {
        return $this->query()
            ->whereNotNull('barang_keluar.id_kavling')
            ->selectRaw('barang_keluar.id_kavling as id, SUM(d.jumlah * COALESCE(rab.harga_rab, b.harga_beli, 0)) as total')
            ->groupBy('barang_keluar.id_kavling')
            ->pluck('total', 'id');
    }

    public function totalPerProject(): Collection
    {
        return $this->query()
            ->whereNotNull('barang_keluar.id_project')
            ->selectRaw('barang_keluar.id_project as id, SUM(d.jumlah * COALESCE(rab.harga_rab, b.harga_beli, 0)) as total')
            ->groupBy('barang_keluar.id_project')
            ->pluck('total', 'id');
    }

    private function totalUntuk(string $kolom, int $id, ?string $dari, ?string $sampai): int
    {
        $query = $this->query()->where('barang_keluar.'.$kolom, $id);

        if ($dari && $sampai) {
            $query->whereBetween('barang_keluar.tanggal', [$dari, $sampai]);
        }

        return (int) $query
            ->selectRaw('SUM(d.jumlah * COALESCE(rab.harga_rab, b.harga_beli, 0)) as total')
            ->value('total');
    }

    private function query(): Builder
    {
        $rabRates = MasterProjectDetail::query()
            ->selectRaw('id_master_project_pekerjaan, id_barang, COALESCE(SUM(sub_total), 0) / NULLIF(SUM(qty), 0) as harga_rab')
            ->where('tipe', 'material')
            ->whereNotNull('id_barang')
            ->groupBy('id_master_project_pekerjaan', 'id_barang');

        return BarangKeluar::query()
            ->join('barang_keluar_detail as d', 'barang_keluar.id', '=', 'd.id_barang_keluar')
            ->leftJoinSub($rabRates, 'rab', function ($join) {
                $join->on('rab.id_master_project_pekerjaan', '=', 'd.id_master_project_pekerjaan')
                    ->on('rab.id_barang', '=', 'd.id_barang');
            })
            ->leftJoin('barang as b', 'd.id_barang', '=', 'b.id');
    }
}
