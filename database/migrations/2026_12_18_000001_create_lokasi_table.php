<?php

use App\Models\Lokasi;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Membuat master lokasi/ruangan dan memindahkan kolom teks barang.lokasi
     * menjadi relasi barang.id_lokasi.
     */
    public function up(): void
    {
        Schema::create('lokasi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_lokasi', 50)->nullable(); // contoh: 12.02.10
            $table->string('nama_lokasi', 150)->unique();
            $table->foreignId('id_bidang')->nullable()->constrained('bidang')->nullOnDelete();
            $table->string('gedung', 100)->nullable();
            $table->string('lantai', 20)->nullable();
            // Sementara teks; akan jadi FK ke tabel pegawai di tahap berikutnya
            $table->string('penanggung_jawab', 150)->nullable();
            $table->timestamps();
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->foreignId('id_lokasi')->nullable()->after('id_status_aset')
                  ->constrained('lokasi')->nullOnDelete();
        });

        // Pindahkan teks lokasi lama ke tabel master (nama dinormalisasi
        // supaya "BMD-KORPRI" dan "BMD - KORPRI" jadi satu lokasi)
        $daftarLokasi = DB::table('barang')
            ->whereNotNull('lokasi')
            ->where('lokasi', '<>', '')
            ->distinct()
            ->pluck('lokasi');

        foreach ($daftarLokasi as $teks) {
            $nama = Lokasi::normalisasiNama($teks);
            if ($nama === null) {
                continue;
            }

            $id = DB::table('lokasi')->where('nama_lokasi', $nama)->value('id');
            if (! $id) {
                $id = DB::table('lokasi')->insertGetId([
                    'nama_lokasi' => $nama,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::table('barang')->where('lokasi', $teks)->update(['id_lokasi' => $id]);
        }

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('lokasi');
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('lokasi')->nullable()->after('satuan');
        });

        foreach (DB::table('lokasi')->get(['id', 'nama_lokasi']) as $lokasi) {
            DB::table('barang')->where('id_lokasi', $lokasi->id)->update(['lokasi' => $lokasi->nama_lokasi]);
        }

        Schema::table('barang', function (Blueprint $table) {
            $table->dropForeign(['id_lokasi']);
            $table->dropColumn('id_lokasi');
        });

        Schema::dropIfExists('lokasi');
    }
};
