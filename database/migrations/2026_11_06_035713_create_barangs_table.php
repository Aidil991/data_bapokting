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
        Schema::create('barangs', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 100);
             $table->string('nama', 150);
            $table->string('satuan', 30);
            $table->unsignedBigInteger('harga_kemarin')->nullable();
            $table->unsignedBigInteger('harga_hari')->nullable();
            $table->string('keterangan')->nullable();
            $table->enum('status', ['naik', 'stabil', 'turun'])->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('barangs');
    }
};
