<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Penghapusan aset BMD harus tetap terekam, dan aset yang pernah dipinjam
     * tidak bisa dihapus permanen (FK peminjaman). Hapus = soft delete.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
