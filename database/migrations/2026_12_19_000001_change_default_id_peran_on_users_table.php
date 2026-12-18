<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Default peran user baru = 2 (Pengguna), bukan 1 (Administrator).
     * Sebelumnya siapa pun yang mendaftar otomatis menjadi admin.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('id_peran')->default(2)->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedBigInteger('id_peran')->default(1)->change();
        });
    }
};
