<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tugas_pengantaran', function (Blueprint $table) {
            $table->id('id_tugas');
            $table->foreignId('id_jadwal_pickup')
                ->unique()
                ->constrained('jadwal_pickup', 'id_jadwal_pickup')
                ->cascadeOnDelete();
            $table->foreignId('id_relawan')
                ->nullable()
                ->constrained('pengguna', 'id_pengguna')
                ->nullOnDelete();
            $table->enum('status_pengantaran', ['Tersedia', 'Diambil', 'Selesai'])
                ->default('Tersedia');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tugas_pengantaran');
    }
};