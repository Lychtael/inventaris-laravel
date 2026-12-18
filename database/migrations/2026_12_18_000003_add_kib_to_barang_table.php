<?php

use App\Models\Barang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Klasifikasi KIB A-F, diisi otomatis dari golongan kode barang yang sudah ada.
     */
    public function up(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->enum('kib', ['A', 'B', 'C', 'D', 'E', 'F'])->nullable()->after('kode_barang')->index();
        });

        DB::table('barang')
            ->whereNotNull('kode_barang')
            ->distinct()
            ->pluck('kode_barang')
            ->each(function ($kode) {
                $kib = Barang::kibDariKode($kode);
                if ($kib !== null) {
                    DB::table('barang')->where('kode_barang', $kode)->update(['kib' => $kib]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropIndex(['kib']);
            $table->dropColumn('kib');
        });
    }
};
