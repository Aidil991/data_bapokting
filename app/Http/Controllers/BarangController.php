<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Pengamatan;
use App\Models\PerubahanHarga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class BarangController extends Controller
{
    private function daftar()
    {
        return Pengamatan::orderByDesc('tanggal')->orderByDesc('id')->get();
    }

    // Dipakai JS admin
    public function index(Request $request)
    {
        $list  = $this->daftar();
        $aktif = $list->firstWhere('id', (int) $request->query('pengamatan')) ?? $list->first();

        $items = $aktif
            ? Barang::where('pengamatan_id', $aktif->id)->orderBy('kategori')->orderBy('nama')->get()
                ->map(fn ($b) => $this->format($b))->values()
            : [];

        return response()->json([
            'pengamatans' => $list,
            'aktif'       => $aktif?->id,
            'items'       => $items,
        ]);
    }

    public function dashboardUser(Request $request)
    {
        $list  = $this->daftar();
        $aktif = $list->firstWhere('id', (int) $request->query('p')) ?? $list->first();

        $items = $aktif
            ? Barang::where('pengamatan_id', $aktif->id)->orderBy('kategori')->orderBy('nama')->get()
            : collect();

        $meta = [
            'tanggal' => $aktif?->tanggal?->format('Y-m-d') ?? '',
            'pasar'   => $aktif->pasar ?? '',
            'alamat'  => $aktif->alamat ?? '',
        ];

        return view('user.dashboard', [
            'items' => $items,
            'meta'  => $meta,
            'list'  => $list,
            'aktif' => $aktif,
        ]);
    }

    // ---- Pengamatan (tanggal, pasar, alamat) ----
    public function storePengamatan(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'pasar'   => 'required|string|max:150',
            'alamat'  => 'nullable|string|max:255',
        ]);

        return response()->json(Pengamatan::create($data));
    }

    public function updatePengamatan(Request $request, Pengamatan $pengamatan)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'pasar'   => 'required|string|max:150',
            'alamat'  => 'nullable|string|max:255',
        ]);

        $pengamatan->update($data);

        $this->catat([
            'aksi'    => 'ubah',
            'pasar'   => $pengamatan->pasar,
            'tanggal' => $pengamatan->tanggal,
            'catatan' => "Data pengamatan {$pengamatan->pasar} diubah",
        ]);

        return response()->json($pengamatan->fresh());
    }

    public function impor(Request $request)
    {
        $data = $request->validate([
            'pasar'                   => 'required|string|max:150',
            'alamat'                  => 'nullable|string|max:255',
            'hari'                    => 'required|array|min:1|max:31',
            'hari.*.tanggal'          => 'required|date',
            'hari.*.items'            => 'required|array|min:1',
            'hari.*.items.*.kategori' => 'required|string|max:100',
            'hari.*.items.*.nama'     => 'required|string|max:150',
            'hari.*.items.*.satuan'   => 'required|string|max:30',
            'hari.*.items.*.harga'    => 'required|integer|min:0',
        ]);

        $hasil = DB::transaction(function () use ($data) {
            $pasar  = trim($data['pasar']);
            $alamat = $data['alamat'] ?? null;
            $hari   = collect($data['hari'])->sortBy('tanggal')->values();
            $kunci  = fn ($i) => mb_strtolower(trim($i['kategori'] . '|' . $i['nama'] . '|' . $i['satuan']));

            // Harga hari sebelumnya: mulai dari pengamatan terakhir sebelum tanggal pertama
            $prev = [];
            $awal = Pengamatan::whereRaw('LOWER(pasar) = ?', [mb_strtolower($pasar)])
                ->where('tanggal', '<', $hari[0]['tanggal'])
                ->orderByDesc('tanggal')->first();
            if ($awal) {
                foreach (Barang::where('pengamatan_id', $awal->id)->get() as $b) {
                    $prev[mb_strtolower(trim($b->kategori . '|' . $b->nama . '|' . $b->satuan))] = $b->harga_hari;
                }
            }

            $dibuat = 0;
            $diperbarui = 0;
            $barang = 0;

            // Bila tidak ada data bulan sebelumnya: tanggal 1 mengikuti selisih pasangan (1,2)
            $awalKemarin = [];
            if (!$awal && isset($hari[1])) {
                $h2 = [];
                foreach ($hari[1]['items'] as $i) {
                    $h2[$kunci($i)] = $i['harga'];
                }
                foreach ($hari[0]['items'] as $i) {
                    $k = $kunci($i);
                    if (isset($h2[$k])) {
                        // kemarin - sekarang = harga1 - harga2  (sama dengan hasil tanggal 2)
                        $awalKemarin[$k] = max(0, 2 * $i['harga'] - $h2[$k]);
                    }
                }
            }

            foreach ($hari as $h) {
                $p = Pengamatan::whereRaw('LOWER(pasar) = ?', [mb_strtolower($pasar)])
                    ->whereDate('tanggal', $h['tanggal'])->first();
                if ($p) {
                    $p->update(['alamat' => $alamat ?: $p->alamat]);
                    Barang::where('pengamatan_id', $p->id)->delete();
                    $diperbarui++;
                } else {
                    $p = Pengamatan::create(['tanggal' => $h['tanggal'], 'pasar' => $pasar, 'alamat' => $alamat]);
                    $dibuat++;
                }

                $sekarang = [];
                foreach ($h['items'] as $i) {
                    $k = $kunci($i);
                    Barang::create([
                        'pengamatan_id' => $p->id,
                        'kategori'      => $i['kategori'],
                        'nama'          => $i['nama'],
                        'satuan'        => $i['satuan'],
                        'harga_kemarin' => $prev[$k] ?? ($awalKemarin[$k] ?? null),
                        'harga_hari'    => $i['harga'],
                    ]);
                    $sekarang[$k] = $i['harga'];
                    $barang++;
                }
                $prev = $sekarang + $prev; // barang tanpa data hari ini tetap membawa harga terakhir
            }

            return [
                'dibuat'     => $dibuat,
                'diperbarui' => $diperbarui,
                'barang'     => $barang,
                'id'         => Pengamatan::whereRaw('LOWER(pasar) = ?', [mb_strtolower($pasar)])
                    ->orderByDesc('tanggal')->value('id'),
            ];
        });

        $this->catat([
            'aksi'    => 'impor',
            'pasar'   => trim($data['pasar']),
            'catatan' => "Impor Excel {$hasil['barang']} data harga ({$hasil['dibuat']} pengamatan baru, {$hasil['diperbarui']} diperbarui)",
        ]);

        return response()->json($hasil);
    }

    public function destroyPengamatan(Pengamatan $pengamatan)
    {
        $jumlah  = Barang::where('pengamatan_id', $pengamatan->id)->count();
        $pasar   = $pengamatan->pasar;
        $tanggal = $pengamatan->tanggal;

        $pengamatan->delete(); // barang miliknya ikut terhapus (cascade)

        $this->catat([
            'aksi'    => 'hapus',
            'pasar'   => $pasar,
            'tanggal' => $tanggal,
            'catatan' => "Pengamatan {$pasar} dihapus beserta {$jumlah} barang",
        ]);

        return response()->json(['ok' => true]);
    }

    // ---- Barang ----
    public function store(Request $request)
    {
        $barang = new Barang($this->atribut($this->validasi($request)));
        if ($request->hasFile('gambar')) {
            $barang->gambar = $this->simpanGambar($request->file('gambar'));
        }
        $barang->save();

        $this->catat(['aksi' => 'tambah', 'harga_baru' => $barang->harga_hari] + $this->infoBarang($barang));

        return response()->json($this->format($barang));
    }

    public function update(Request $request, Barang $barang)
    {
        $n = fn ($v) => $v === null ? null : (int) $v;
        $lama = $n($barang->harga_hari);

        $barang->fill($this->atribut($this->validasi($request)));
        if ($request->hasFile('gambar')) {
            $this->hapusGambar($barang);
            $barang->gambar = $this->simpanGambar($request->file('gambar'));
        }
        $barang->save();

        $baru = $n($barang->harga_hari);
        if ($lama !== $baru) {
            $this->catat(['aksi' => 'ubah', 'harga_lama' => $lama, 'harga_baru' => $baru] + $this->infoBarang($barang));
        }

        return response()->json($this->format($barang));
    }

    public function destroy(Barang $barang)
    {
        $info  = $this->infoBarang($barang);
        $harga = $barang->harga_hari;

        $this->hapusGambar($barang);
        $barang->delete();

        $this->catat(['aksi' => 'hapus', 'harga_lama' => $harga] + $info);

        return response()->json(['ok' => true]);
    }

    public function destroyAll(Request $request)
    {
        $data = $request->validate(['pengamatan_id' => 'required|exists:pengamatans,id']);

        $pengamatan = Pengamatan::find($data['pengamatan_id']);
        $jumlah     = Barang::where('pengamatan_id', $pengamatan->id)->delete();

        $this->catat([
            'aksi'    => 'hapus',
            'pasar'   => $pengamatan->pasar,
            'tanggal' => $pengamatan->tanggal,
            'catatan' => "{$jumlah} barang di {$pengamatan->pasar} dihapus",
        ]);

        return response()->json(['ok' => true]);
    }

    public function semuaPengamatan()
    {
        $list  = $this->daftar();
        $items = Barang::orderBy('kategori')->orderBy('nama')->get()
            ->groupBy('pengamatan_id');

        return response()->json($list->map(fn ($p) => [
            'id'      => $p->id,
            'tanggal' => $p->tanggal->format('Y-m-d'),
            'pasar'   => $p->pasar,
            'alamat'  => $p->alamat,
            'items'   => ($items[$p->id] ?? collect())->map(fn ($b) => $this->format($b))->values(),
        ])->values());
    }

    // ---- Fungsi bantu ----
    private function validasi(Request $request): array
    {
        return $request->validate([
            'pengamatan_id' => 'required|exists:pengamatans,id',
            'kategori'      => 'required|string|max:100',
            'nama'          => 'required|string|max:150',
            'satuan'        => 'required|string|max:30',
            'kemarin'       => 'nullable|integer|min:0',
            'hari'          => 'nullable|integer|min:0',
            'ket'           => 'nullable|string|max:255',
            'status'        => 'nullable|in:naik,stabil,turun',
            'gambar'        => 'nullable|image|max:2048',
        ]);
    }

    private function atribut(array $d): array
    {
        return [
            'pengamatan_id' => $d['pengamatan_id'],
            'kategori'      => $d['kategori'],
            'nama'          => $d['nama'],
            'satuan'        => $d['satuan'],
            'harga_kemarin' => $d['kemarin'] ?? null,
            'harga_hari'    => $d['hari'] ?? null,
            'keterangan'    => $d['ket'] ?? null,
            'status'        => $d['status'] ?? null,
        ];
    }

    private function format(Barang $b): array
    {
        return [
            'id'       => $b->id,
            'kategori' => $b->kategori,
            'nama'     => $b->nama,
            'satuan'   => $b->satuan,
            'kemarin'  => $b->harga_kemarin,
            'hari'     => $b->harga_hari,
            'ket'      => $b->keterangan,
            'status'   => $b->status,
            'gambar'   => $b->gambar ? asset('uploads/barang/' . $b->gambar) : null,
        ];
    }

    private function simpanGambar($file): string
    {
        $nama = Str::random(20) . '.' . $file->extension();
        $file->move(public_path('uploads/barang'), $nama);

        return $nama;
    }

    private function hapusGambar(Barang $b): void
    {
        if ($b->gambar) {
            File::delete(public_path('uploads/barang/' . $b->gambar));
        }
    }

    private function catat(array $d): void
    {
        PerubahanHarga::create($d + ['user_id' => Auth::id()]);
    }

    private function infoBarang(Barang $b): array
    {
        $p = Pengamatan::find($b->pengamatan_id);

        return [
            'pasar'    => $p?->pasar,
            'tanggal'  => $p?->tanggal,
            'kategori' => $b->kategori,
            'nama'     => $b->nama,
            'satuan'   => $b->satuan,
        ];
    }
}
