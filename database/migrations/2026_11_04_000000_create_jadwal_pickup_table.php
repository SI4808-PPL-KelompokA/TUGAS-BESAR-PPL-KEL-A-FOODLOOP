<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_pickup', function (Blueprint $table) {
            $table->id('id_jadwal_pickup');
            $table->unsignedBigInteger('id_titik')->nullable();
            $table->unsignedBigInteger('id_permintaan')->nullable();
            $table->dateTime('waktu_pickup');
            $table->enum('status_pickup', [
                'Dijadwalkan', 
                'Dalam pengantaran', 
                'Diserahkan', 
                'Selesai', 
                'Dibatalkan'
            ])->default('Dijadwalkan');
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_pickup');
    }
};