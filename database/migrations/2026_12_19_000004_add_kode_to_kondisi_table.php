<?php

use App\Models\Kondisi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kondisi punya kode singkat (B/KB/RB) untuk format cetak resmi, terpisah
     * dari nama panjang. Variasi penulisan lama ("Baik", "Baik (B)", "KB", ...)
     * digabung jadi satu baris per kode; aset dipindahkan ke baris yang dipakai.
     */
    public function up(): void
    {
        Schema::table('kondisi', function (Blueprint $table) {
            $table->string('kode', 10)->nullable()->unique()->after('id');
        });

        $perKode = DB::table('kondisi')->orderBy('id')->get()
            ->groupBy(fn ($k) => Kondisi::kodeDariTeks($k->nama_kondisi) ?? '');
        $perKode->forget('');

        foreach ($perKode as $kode => $baris) {
            $utama = $baris->first();

            // 1. Gabungkan duplikat penulisan ke baris utama (id terkecil)
            foreach ($baris->slice(1) as $duplikat) {
                DB::table('barang')->where('id_kondisi', $duplikat->id)->update(['id_kondisi' => $utama->id]);
                DB::table('kondisi')->where('id', $duplikat->id)->delete();
            }

            // 2. Baru ganti nama (duplikat sudah hilang, jadi unique nama aman)
            DB::table('kondisi')->where('id', $utama->id)->update([
                'kode' => $kode,
                'nama_kondisi' => Kondisi::KODE_STANDAR[$kode],
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('kondisi', function (Blueprint $table) {
            $table->dropUnique(['kode']);
            $table->dropColumn('kode');
        });
    }
};
