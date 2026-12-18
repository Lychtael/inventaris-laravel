<?php

use App\Models\Pegawai;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Master pegawai menggantikan teks bebas barang.pengguna dan
     * lokasi.penanggung_jawab, ditambah riwayat pengguna aset.
     */
    public function up(): void
    {
        Schema::create('pegawai', function (Blueprint $table) {
            $table->id();
            $table->string('nip', 30)->nullable()->unique();
            $table->string('nama', 150)->index();
            $table->string('jabatan', 150)->nullable();
            $table->foreignId('id_bidang')->nullable()->constrained('bidang')->nullOnDelete();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('aktif')->default(true);
            $table->timestamps();
        });

        Schema::table('barang', function (Blueprint $table) {
            $table->foreignId('id_pengguna')->nullable()->after('id_lokasi')
                  ->constrained('pegawai')->nullOnDelete();
        });

        Schema::table('lokasi', function (Blueprint $table) {
            $table->foreignId('id_penanggung_jawab')->nullable()->after('lantai')
                  ->constrained('pegawai')->nullOnDelete();
        });

        Schema::create('riwayat_pengguna', function (Blueprint $table) {
            $table->id();
            $table->foreignId('id_barang')->constrained('barang')->cascadeOnDelete();
            $table->foreignId('id_pegawai')->nullable()->constrained('pegawai')->nullOnDelete();
            $table->foreignId('id_lokasi')->nullable()->constrained('lokasi')->nullOnDelete();
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai')->nullable();
            $table->foreignId('id_user')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['id_barang', 'tanggal_selesai']);
        });

        // --- Pindahkan teks lama ke master pegawai (nama sama tanpa beda huruf = satu pegawai)
        $idPegawai = function (?string $teks): ?int {
            $nama = Pegawai::normalisasiNama($teks);
            if ($nama === null) {
                return null;
            }

            $id = DB::table('pegawai')->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->value('id');

            return $id ?? DB::table('pegawai')->insertGetId([
                'nama' => $nama, 'aktif' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        };

        foreach (DB::table('barang')->whereNotNull('pengguna')->distinct()->pluck('pengguna') as $teks) {
            if ($id = $idPegawai($teks)) {
                DB::table('barang')->where('pengguna', $teks)->update(['id_pengguna' => $id]);
            }
        }

        foreach (DB::table('lokasi')->whereNotNull('penanggung_jawab')->distinct()->pluck('penanggung_jawab') as $teks) {
            if ($id = $idPegawai($teks)) {
                DB::table('lokasi')->where('penanggung_jawab', $teks)->update(['id_penanggung_jawab' => $id]);
            }
        }

        // --- Riwayat awal: kondisi saat ini dicatat sebagai periode berjalan
        DB::table('barang')
            ->where(fn ($q) => $q->whereNotNull('id_pengguna')->orWhereNotNull('id_lokasi'))
            ->orderBy('id')
            ->select('id', 'id_pengguna', 'id_lokasi', 'created_at')
            ->chunkById(500, function ($baris) {
                DB::table('riwayat_pengguna')->insert($baris->map(fn ($b) => [
                    'id_barang' => $b->id,
                    'id_pegawai' => $b->id_pengguna,
                    'id_lokasi' => $b->id_lokasi,
                    'tanggal_mulai' => substr((string) ($b->created_at ?? now()), 0, 10),
                    'created_at' => now(),
                    'updated_at' => now(),
                ])->all());
            });

        Schema::table('barang', function (Blueprint $table) {
            $table->dropColumn('pengguna');
        });
        Schema::table('lokasi', function (Blueprint $table) {
            $table->dropColumn('penanggung_jawab');
        });
    }

    public function down(): void
    {
        Schema::table('barang', function (Blueprint $table) {
            $table->string('pengguna')->nullable();
        });
        Schema::table('lokasi', function (Blueprint $table) {
            $table->string('penanggung_jawab', 150)->nullable();
        });

        foreach (DB::table('pegawai')->get(['id', 'nama']) as $p) {
            DB::table('barang')->where('id_pengguna', $p->id)->update(['pengguna' => $p->nama]);
            DB::table('lokasi')->where('id_penanggung_jawab', $p->id)->update(['penanggung_jawab' => $p->nama]);
        }

        Schema::dropIfExists('riwayat_pengguna');
        Schema::table('lokasi', function (Blueprint $table) {
            $table->dropForeign(['id_penanggung_jawab']);
            $table->dropColumn('id_penanggung_jawab');
        });
        Schema::table('barang', function (Blueprint $table) {
            $table->dropForeign(['id_pengguna']);
            $table->dropColumn('id_pengguna');
        });
        Schema::dropIfExists('pegawai');
    }
};
