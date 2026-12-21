<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ApiHargaController extends Controller
{
    private function dasar(Request $r)
    {
        $q = Barang::query()
            ->join('pengamatans as p', 'p.id', '=', 'barangs.pengamatan_id');

        foreach (['pasar' => 'p.pasar', 'kategori' => 'barangs.kategori', 'nama' => 'barangs.nama'] as $param => $kolom) {
            if ($r->filled($param)) {
                $q->whereRaw("LOWER($kolom) = ?", [mb_strtolower(trim($r->query($param)))]);
            }
        }
        return $q;
    }

    // GET /api/v1/komoditas
    public function komoditas(Request $r)
    {
        $data = $this->dasar($r)
            ->select('barangs.kategori', 'barangs.nama', 'barangs.satuan')
            ->distinct()
            ->orderBy('barangs.kategori')->orderBy('barangs.nama')
            ->get();

        return response()->json(['jumlah' => $data->count(), 'data' => $data]);
    }

    // GET /api/v1/harga?bulan=2026-12
    public function harga(Request $r)
    {
        $r->validate(['bulan' => ['required', 'regex:/^\d{4}-(0[1-9]|1[0-2])$/']]);

        $awal  = $r->query('bulan') . '-01';
        $akhir = date('Y-m-t', strtotime($awal));

        $baris = $this->dasar($r)
            ->whereBetween('p.tanggal', [$awal, $akhir])
            ->select('p.tanggal', 'p.pasar', 'barangs.kategori', 'barangs.nama', 'barangs.satuan',
                     'barangs.harga_hari', 'barangs.harga_kemarin')
            ->orderBy('p.tanggal')
            ->get();

        $data = $baris
            ->groupBy(fn ($b) => implode('|', [$b->pasar, $b->kategori, $b->nama, $b->satuan]))
            ->map(function ($grup) {
                $f = $grup->first();
                $harga = $grup->pluck('harga_hari')->filter(fn ($h) => $h !== null);
                return [
                    'pasar'    => $f->pasar,
                    'kategori' => $f->kategori,
                    'nama'     => $f->nama,
                    'satuan'   => $f->satuan,
                    'rata_rata'=> $harga->isNotEmpty() ? round($harga->avg()) : null,
                    'terendah' => $harga->min(),
                    'tertinggi'=> $harga->max(),
                    'harian'   => $grup->map(fn ($b) => [
                        'tanggal' => date('Y-m-d', strtotime($b->tanggal)),
                        'harga'   => $b->harga_hari,
                        'kemarin' => $b->harga_kemarin,
                        'selisih' => ($b->harga_kemarin !== null && $b->harga_hari !== null)
                            ? $b->harga_kemarin - $b->harga_hari : null,
                    ])->values(),
                ];
            })->values();

        return response()->json(['bulan' => $r->query('bulan'), 'jumlah' => $data->count(), 'data' => $data]);
    }

    // GET /api/v1/harga/ringkasan?tahun=2026
    public function ringkasan(Request $r)
    {
        $r->validate(['tahun' => 'required|digits:4']);

        $data = $this->dasar($r)
            ->whereYear('p.tanggal', $r->query('tahun'))
            ->whereNotNull('barangs.harga_hari')
            ->select(
                DB::raw('MONTH(p.tanggal) as bulan'),
                'barangs.kategori', 'barangs.nama', 'barangs.satuan',
                DB::raw('ROUND(AVG(barangs.harga_hari)) as rata_rata'),
                DB::raw('MIN(barangs.harga_hari) as terendah'),
                DB::raw('MAX(barangs.harga_hari) as tertinggi'),
                DB::raw('COUNT(*) as jumlah_data')
            )
            ->groupBy('bulan', 'barangs.kategori', 'barangs.nama', 'barangs.satuan')
            ->orderBy('bulan')->orderBy('barangs.kategori')->orderBy('barangs.nama')
            ->get();

        return response()->json(['tahun' => (int) $r->query('tahun'), 'jumlah' => $data->count(), 'data' => $data]);
    }
}