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
        Schema::create('konfirmasi_serah_terima', function (Blueprint $table) {
            $table->id('id_konfirmasi');
            $table->unsignedBigInteger('id_jadwal_pickup');
            $table->string('kode_pickup');
            $table->enum('status_serah_terima', ['Menunggu', 'Berhasil', 'Gagal'])->default('Menunggu');
            $table->timestamps();

            // Foreign Key relasi ke tabel jadwal_pickup
            $table->foreign('id_jadwal_pickup')->references('id_jadwal_pickup')->on('jadwal_pickup')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('konfirmasi_serah_terima');
    }
};