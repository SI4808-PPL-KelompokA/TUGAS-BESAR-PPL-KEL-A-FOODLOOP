<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('permintaan', function (Blueprint $table) {
            $table->id('id_permintaan');
            $table->foreignId('id_listing')->constrained('listing', 'id_listing');
            $table->foreignId('id_penerima')->constrained('pengguna', 'id_pengguna');
            $table->unsignedInteger('jumlah_porsi');
            $table->string('catatan')->nullable();
            $table->string('status_permintaan', 20)->default('Menunggu');
            $table->dateTime('waktu_pengajuan')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('permintaan');
    }
};