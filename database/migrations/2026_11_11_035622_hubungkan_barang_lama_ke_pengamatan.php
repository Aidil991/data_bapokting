<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Pengamatan terbaru dipakai sebagai tujuan barang lama
        $id = DB::table('pengamatans')
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->value('id');

        if ($id) {
            DB::table('barangs')
                ->whereNull('pengamatan_id')
                ->update(['pengamatan_id' => $id]);
        }
    }

    public function down(): void
    {
        // tidak ada yang dikembalikan
    }
};