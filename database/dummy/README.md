# Data dummy untuk uji coba

Semua data di folder ini **fiktif**. Gunakan hanya untuk percobaan, jangan untuk produksi.

## 1. `inventaris_mysql.sql`: database siap pakai (MySQL 8 / MariaDB 10.4+)

Isinya:

- Struktur tabel hasil semua migration. Tabel `migrations` sudah terisi, jadi `php artisan migrate` tidak menjalankan ulang apa pun.
- Master data: peran, 3 dinas (dengan kode lokasi), 6 bidang, jenis, sumber, kondisi B/KB/RB, status aset, kode barang, dan masa manfaat.
- 3 akun. Password semuanya `password123`.

  | Email | Peran | Yang terlihat |
  |---|---|---|
  | admin@gmail.com | Administrator | semua dinas |
  | user@gmail.com | Pengguna tanpa dinas | semua dinas |
  | dinkes@gmail.com | Pengguna Dinas Kesehatan | hanya aset Dinkes |

- 17 aset contoh milik **Dinas Kesehatan**, yaitu:
  - pegawai, lokasi, dan riwayat pengguna;
  - ambulans dengan STNK yang sudah lewat, untuk peringatan di dashboard;
  - 1 tensimeter yang dihapuskan dengan SK (soft delete beserta mutasi penghapusan);
  - 2 PC yang ditambah tahun 2026 (mutasi penambahan);
  - 1 stetoskop yang sedang dipinjam.

Cara pakai:

```bash
# buat database kosong, lalu import (atau lewat phpMyAdmin > Import)
mysql -u root -p -e "CREATE DATABASE inventaris CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -p inventaris < database/dummy/inventaris_mysql.sql
```

Lalu ubah `.env`:

```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventaris
DB_USERNAME=root
DB_PASSWORD=
```

Terakhir jalankan `php artisan migrate:status`. Semua migration harus berstatus *Ran*.

> Catatan: file ini menghapus (`DROP TABLE`) tabel yang sudah ada di database tujuan. Jangan import ke database yang berisi data asli.

## 2. `dummy_buku_inventaris.xlsx`: uji impor (data Diskominfo)

| Sheet | Isi |
|---|---|
| BUKU INVENTARIS | Format asli Buku Inventaris: kop, header 2 baris, baris nomor kolom, baris total, dan blok tanda tangan. Ada 44 baris yang menghasilkan **74 unit**, mencakup KIB A sampai F. |
| KENDARAAN | Lampiran SK Penanggung Jawab Kendaraan: 3 kendaraan roda 4 dan 3 roda 2. |
| PETUNJUK | Langkah uji dan hasil yang diharapkan. |

Kasus yang sengaja dimasukkan:

- **Register rentang yang diulang per baris.** Contohnya `000001 s/d 000008`, yang dibaca sebagai 1 unit per baris.
- **Baris tanpa register dengan JUMLAH lebih dari 1.** Kolom Harga berisi harga total, lalu dibagi rata per unit.
- **Kode lama** `02.06.02.01.03`. KIB tetap terbaca dari kode, dan masa manfaatnya memakai nilai cadangan per KIB.
- **Status label.** Kolom Status berisi "Sudah Label" atau "Belum Label", yang menjadi penanda sudah dilabel.
- **Baris tidak lengkap.** Satu baris tanpa keadaan dan asal perolehan, yang dilewati dengan peringatan.
- **Kendaraan:**
  - 4 cocok persis;
  - 1 cocok perkiraan (nomor rangka Avanza salah ketik);
  - 1 tidak ada di buku (Honda Beat);
  - STNK Innova sudah lewat dan STNK NMAX segera habis.

Kode barang Diskominfo di Excel tidak ada yang sama dengan kode aset Dinkes di SQL, jadi impor tidak bentrok dengan data contoh.

Kode barang di kedua file hanya ilustrasi pola Permendagri 108/2016, bukan kutipan daftar resmi.
