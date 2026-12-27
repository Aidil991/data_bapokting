<?php

namespace App\Http\Controllers;

use App\Models\PerubahanHarga;
use Illuminate\Http\Request;

class NotifController extends Controller
{
    public function index(Request $request)
    {
        $user  = $request->user();
        $batas = $user->notif_dilihat_at ?? $user->created_at;

        $belum = PerubahanHarga::where('created_at', '>', $batas)->count();

        $data = PerubahanHarga::orderByDesc('id')->limit(30)->get()->map(fn ($n) => [
            'id'       => $n->id,
            'aksi'     => $n->aksi,
            'pasar'    => $n->pasar,
            'tanggal'  => $n->tanggal?->format('Y-m-d'),
            'kategori' => $n->kategori,
            'nama'     => $n->nama,
            'satuan'   => $n->satuan,
            'lama'     => $n->harga_lama,
            'baru'     => $n->harga_baru,
            'catatan'  => $n->catatan,
            'waktu'    => $n->created_at->toIso8601String(),
            'baru_dibaca' => $n->created_at->gt($batas),
        ]);

        return response()->json(['belum' => $belum, 'data' => $data]);
    }

    public function baca(Request $request)
    {
        $request->user()->forceFill(['notif_dilihat_at' => now()])->save();

        return response()->json(['ok' => true]);
    }
}