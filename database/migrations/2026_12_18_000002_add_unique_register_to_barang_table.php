<?php

use App\Models\Barang;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Register harus unik per kode barang. Data lama dirapikan dulu
     * (register angka dipad 6 digit, nilai kosong/"-" jadi NULL), lalu dicek
     * duplikatnya sebelum unique index dipasang.
     */
    public function up(): void
    {
        DB::table('barang')->whereIn('kode_barang', ['', '-'])->update(['kode_barang' => null]);
        DB::table('barang')->whereIn('register', ['', '-'])->update(['register' => null]);

        DB::table('barang')
            ->whereNotNull('register')
            ->select('id', 'kode_barang', 'register')
            ->orderBy('id')
            ->chunkById(500, function ($baris) {
                foreach ($baris as $b) {
                    $kode = trim((string) $b->kode_barang);
                    $register = Barang::formatRegister($b->register);

                    if ($kode !== $b->kode_barang || $register !== $b->register) {
                        DB::table('barang')->where('id', $b->id)->update([
                            'kode_barang' => $kode === '' ? null : $kode,
                            'register' => $register,
                        ]);
                    }
                }
            });

        $duplikat = DB::table('barang')
            ->select('kode_barang', 'register', DB::raw('COUNT(*) as total'))
            ->whereNotNull('kode_barang')
            ->whereNotNull('register')
            ->groupBy('kode_barang', 'register')
            ->havingRaw('COUNT(*) > 1')
            ->limit(20)
            ->get();

        if ($duplikat->isNotEmpty()) {
            $daftar = $duplikat
                ->map(fn ($d) => "  - kode {$d->kode_barang} register {$d->register} ({$d->total} data)")
                ->implode(PHP_EOL);

            throw new RuntimeException(
                'Migrasi dibatalkan: ada register ganda dalam satu kode barang. '
                . 'Perbaiki/hapus data berikut lalu jalankan migrate lagi:' . PHP_EOL . $daftar
            );
        }

        Schema::table('barang', function (Blueprint $table) {
            $table->unique(['kode_barang', 'register'], 'barang_kode_register_unique');
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->dropUnique('barang_kode_register_unique');
        });
    }
};
