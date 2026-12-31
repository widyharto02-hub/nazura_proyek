<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Pengaturan\HakAksesController;
use App\Models\BarangMasukPembayaran;
use App\Models\Hutang;
use App\Models\LokasiKavling;
use App\Models\Pengeluaran;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Yajra\DataTables\Facades\DataTables;

class RekapHutangSupplierController extends Controller
{
    public function index(Request $request)
    {
        Carbon::setLocale('id');

        $permissions = HakAksesController::getUserPermissions();

        if ($request->ajax()) {
            $data = Hutang::with(['lokasi', 'supplier'])
                ->whereNotNull('id_supplier')
                ->orderByDesc('tanggal_hutang')
                ->orderByDesc('id');

            if ($request->filled('filter_tanggal')) {
                $data->whereDate('tanggal_hutang', $request->filter_tanggal);
            }

            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('tanggal_hutang', function ($row) {
                    return Carbon::parse($row->tanggal_hutang)->translatedFormat('j F Y');
                })
                ->addColumn('lokasi', function ($row) {
                    return $row->lokasi?->nama_kavling ?? '-';
                })
                ->editColumn('nominal', function ($row) {
                    return '
                    <div class="d-flex justify-content-between harga-format w-100">
                        <span>Rp.</span>
                        <span>' . number_format($row->nominal, 0, ',', '.') . '</span>
                    </div>';
                })
                ->editColumn('status', function ($row) {
                    $badge = match ((int) $row->status) {
                        1 => '<span class="badge bg-danger">Belum Lunas</span>',
                        2 => '<span class="badge bg-success">Sudah Lunas</span>',
                        default => '<span class="badge bg-warning">Status Tidak Dikenal</span>',
                    };

                    if ((int) $row->status === 1) {
                        $sisaBayar = number_format($row->sisa_bayar, 0, ',', '.');
                        return $badge . '<br><small class="text-muted">Sisa Bayar: Rp. ' . $sisaBayar . '</small>';
                    }

                    if ($row->tgl_pelunasan) {
                        $tglPelunasan = Carbon::parse($row->tgl_pelunasan)->translatedFormat('j F Y');
                        return $badge . '<br><small class="text-muted">Tgl Pelunasan: ' . $tglPelunasan . '</small>';
                    }

                    return $badge;
                })
                ->filterColumn('tanggal_hutang', function ($query, $keyword) {
                    $query->whereDate('tanggal_hutang', 'like', "%{$keyword}%");
                })
                ->addColumn('action', function ($row) use ($permissions) {
                    $editUrl = route('rekap-hutang-supplier.edit', $row->id);
                    $riwayatUrl = route('rekap-hutang-supplier.riwayat', $row->id);

                    $btn = '<div class="d-flex justify-content-center flex-wrap">';
                    $btn .= '<button type="button" class="btn btn-info btn-xs mx-1 riwayat-button"
                            data-id="' . e($row->id) . '"
                            data-url="' . e($riwayatUrl) . '">Riwayat</button>';

                    if (!empty($permissions['edit'])) {
                        $btn .= '<button type="button" class="btn btn-primary btn-xs mx-1 edit-button"
                                data-id="' . e($row->id) . '"
                                data-url="' . e($editUrl) . '">Edit</button>';
                    }

                    $btn .= '</div>';
                    return $btn;
                })
                ->rawColumns(['action', 'tanggal_hutang', 'nominal', 'status'])
                ->make(true);
        }

        $lokasiList = LokasiKavling::orderBy('urutan')->orderBy('nama_kavling')->get();

        return view('admin.rekap_hutang_supplier.index', compact('permissions', 'lokasiList'));
    }

    public function edit(string $id)
    {
        $data = Hutang::whereNotNull('id_supplier')->findOrFail($id);

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function update(Request $request, string $id)
    {
        $data = Hutang::whereNotNull('id_supplier')->findOrFail($id);

        $request->validate([
            'tanggal_hutang' => 'required|date',
            'nominal' => 'required',
            'id_lokasi' => 'nullable|integer|exists:lokasi_kavling,id_lokasi',
            'deskripsi' => 'required|string',
        ], [
            'tanggal_hutang.required' => 'Tanggal hutang wajib diisi.',
            'tanggal_hutang.date' => 'Tanggal hutang harus berupa tanggal.',
            'nominal.required' => 'Nominal wajib diisi.',
            'id_lokasi.exists' => 'Lokasi yang dipilih tidak valid.',
            'deskripsi.required' => 'Deskripsi wajib diisi.',
        ]);

        DB::beginTransaction();
        try {
            $nominalBaru = (int) str_replace('.', '', (string) $request->nominal);
            $terbayar = (int) $data->terbayar;
            $sisaBayar = max(0, $nominalBaru - $terbayar);

            $data->update([
                'tanggal_hutang' => $request->tanggal_hutang,
                'deskripsi' => $request->deskripsi,
                'nominal' => $nominalBaru,
                'id_lokasi' => $request->id_lokasi ?: null,
                'sisa_bayar' => $sisaBayar,
                'status' => $sisaBayar === 0 ? 2 : 1,
                'tgl_pelunasan' => $sisaBayar === 0 ? ($data->tgl_pelunasan ?? Carbon::now()->format('Y-m-d')) : null,
            ]);

            DB::commit();

            return response()->json(['status' => 'success']);
        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Error Update Rekap Hutang Supplier: ' . $e->getMessage());

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui data hutang supplier.',
            ], 500);
        }
    }

    public function riwayat(string $id)
    {
        $hutang = Hutang::whereNotNull('id_supplier')->find($id);

        if (! $hutang) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data hutang tidak ditemukan.',
            ], 404);
        }

        $pembayaranBarangMasuk = BarangMasukPembayaran::whereHas('barangMasuk', function ($query) use ($hutang) {
            $query->where('id_supplier', $hutang->id_supplier);
        })
            ->orderBy('tanggal_pembayaran')
            ->orderBy('id')
            ->get()
            ->map(function ($row) {
                return [
                    'tanggal_raw' => $row->tanggal_pembayaran,
                    'tanggal' => Carbon::parse($row->tanggal_pembayaran)->translatedFormat('j F Y'),
                    'nominal_raw' => (int) $row->jumlah_bayar,
                    'nominal' => number_format((int) $row->jumlah_bayar, 0, ',', '.'),
                    'sumber' => 'Pembayaran Barang Masuk',
                    'keterangan' => $row->keterangan ?: '-',
                    'lampiran_url' => $row->bukti_bayar
                        ? asset('assets/barang-masuk/pembayaran/' . $row->bukti_bayar)
                        : null,
                ];
            });

        $pembayaranPengeluaran = Pengeluaran::where('id_hutang', $hutang->id)
            ->where('id_kategori_transaksi', 10)
            ->orderBy('tanggal')
            ->orderBy('id')
            ->get()
            ->map(function ($row) {
                return [
                    'tanggal_raw' => $row->tanggal,
                    'tanggal' => Carbon::parse($row->tanggal)->translatedFormat('j F Y'),
                    'nominal_raw' => (int) $row->nominal,
                    'nominal' => number_format((int) $row->nominal, 0, ',', '.'),
                    'sumber' => 'Pengeluaran Perum',
                    'keterangan' => $row->keterangan ?: '-',
                    'lampiran_url' => $row->lampiran
                        ? asset('assets/keuangan/pengeluaran/' . $row->lampiran)
                        : null,
                ];
            });

        $pembayaran = $pembayaranBarangMasuk
            ->concat($pembayaranPengeluaran)
            ->sortBy('tanggal_raw')
            ->values();

        $totalBayar = $pembayaran->sum('nominal_raw');

        return response()->json([
            'status' => 'success',
            'data' => [
                'hutang' => [
                    'id' => $hutang->id,
                    'deskripsi' => $hutang->deskripsi,
                    'nominal' => number_format((int) $hutang->nominal, 0, ',', '.'),
                    'terbayar' => number_format((int) $hutang->terbayar, 0, ',', '.'),
                    'sisa_bayar' => number_format((int) $hutang->sisa_bayar, 0, ',', '.'),
                ],
                'pembayaran' => $pembayaran,
                'total' => number_format((int) $totalBayar, 0, ',', '.'),
            ],
        ]);
    }
}
