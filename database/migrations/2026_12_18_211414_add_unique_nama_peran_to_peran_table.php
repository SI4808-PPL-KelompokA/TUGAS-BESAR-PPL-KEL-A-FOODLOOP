<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Menambahkan unique index pada nama peran.
     */
    public function up(): void
    {
        Schema::table('peran', function (Blueprint $table) {
            $table->unique('nama_peran', 'peran_nama_peran_unique');
        });
    }

    /**
     * Menghapus unique index jika migration di-rollback.
     */
    public function down(): void
    {
        Schema::table('peran', function (Blueprint $table) {
            $table->dropUnique('peran_nama_peran_unique');
        });
    }
};
