<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengikut_mitra', function (Blueprint $table) {
            $table->id('id_pengikut');
            $table->foreignId('id_penerima')->constrained('pengguna', 'id_pengguna');
            $table->foreignId('id_mitra')->constrained('mitra', 'id_mitra');
            $table->dateTime('waktu_mengikuti')->useCurrent();

            // Satu Penerima hanya boleh mengikuti satu Mitra satu kali.
            $table->unique(['id_penerima', 'id_mitra']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengikut_mitra');
    }
};
