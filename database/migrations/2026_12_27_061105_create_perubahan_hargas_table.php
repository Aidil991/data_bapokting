<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('perubahan_hargas', function (Blueprint $table) {
            $table->id();
            $table->string('aksi', 10);              // tambah, ubah, hapus, impor
            $table->string('pasar', 150)->nullable();
            $table->date('tanggal')->nullable();     // tanggal pengamatan
            $table->string('kategori', 100)->nullable();
            $table->string('nama', 150)->nullable();
            $table->string('satuan', 30)->nullable();
            $table->unsignedBigInteger('harga_lama')->nullable();
            $table->unsignedBigInteger('harga_baru')->nullable();
            $table->string('catatan')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();                    // created_at = waktu perubahan
            $table->index('created_at');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('notif_dilihat_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('notif_dilihat_at');
        });
        Schema::dropIfExists('perubahan_hargas');
    }
};
