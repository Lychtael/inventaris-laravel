<?php

use App\Models\Barang;
use App\Models\KodeBarang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master kode barang Permendagri. Diisi jenjang atas yang pasti, lalu
     * semua kode yang sudah dipakai aset didaftarkan (uraian = nama barang
     * terbanyak untuk kode itu, ditandai belum terverifikasi).
     */
    public function up(): void
    {
        Schema::create('kode_barang', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 50)->unique();
            $table->string('uraian');
            $table->unsignedTinyInteger('level');
            $table->string('kode_induk', 50)->nullable()->index();
            $table->enum('kib', ['A', 'B', 'C', 'D', 'E', 'F'])->nullable();
            // false = didaftarkan otomatis dari data aset, belum dicocokkan dengan daftar resmi
            $table->boolean('terverifikasi')->default(true);
            $table->timestamps();
        });

        $sekarang = now();
        $baris = function (string $kode, string $uraian, bool $terverifikasi) use ($sekarang) {
            return [
                'kode' => $kode,
                'uraian' => $uraian,
                'level' => count(explode('.', $kode)),
                'kode_induk' => KodeBarang::indukDari($kode),
                'kib' => Barang::kibDariKode($kode),
                'terverifikasi' => $terverifikasi,
                'created_at' => $sekarang,
                'updated_at' => $sekarang,
            ];
        };

        foreach (KodeBarang::REFERENSI_DASAR as $kode => $uraian) {
            DB::table('kode_barang')->insert($baris($kode, $uraian, true));
        }

        $dipakai = DB::table('barang')
            ->select('kode_barang', 'nama_barang', DB::raw('COUNT(*) as total'))
            ->whereNotNull('kode_barang')
            ->groupBy('kode_barang', 'nama_barang')
            ->orderByDesc('total')
            ->get()
            ->groupBy('kode_barang');

        foreach ($dipakai as $kode => $namaNama) {
            $kodeBersih = KodeBarang::normalisasi($kode);
            if (! KodeBarang::formatValid($kodeBersih)
                || DB::table('kode_barang')->where('kode', $kodeBersih)->exists()) {
                continue;
            }

            DB::table('kode_barang')->insert($baris($kodeBersih, $namaNama->first()->nama_barang, false));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kode_barang');
    }
};
