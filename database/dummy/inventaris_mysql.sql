-- =====================================================================
-- Database Inventaris BMD (MySQL 8 / MariaDB 10.4+), dibuat 2026-12-19
-- Skema = hasil semua migration sampai 2026_12_22_000005 (tabel `migrations`
-- sudah terisi, jadi `php artisan migrate` tidak mengulang apa pun).
--
-- Isi: master data, kode barang, masa manfaat, 3 user, dan contoh aset
-- Dinas Kesehatan. Data Diskominfo sengaja kosong: isi lewat impor
-- dummy_buku_inventaris.xlsx agar fitur impor ikut teruji.
--
-- Login (password semua: password123)
--   admin@gmail.com      Administrator (semua dinas)
--   user@gmail.com       Pengguna tanpa dinas (melihat semua dinas)
--   dinkes@gmail.com     Pengguna Dinas Kesehatan (hanya aset Dinkes)
--
-- Cara pakai: buat database kosong (mis. inventaris), import file ini,
-- lalu di .env: DB_CONNECTION=mysql, DB_DATABASE=inventaris, dst.
-- Semua data fiktif.
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';
SET time_zone = '+07:00';
-- ------------------------------------------------------------ hapus tabel lama
DROP TABLE IF EXISTS `masa_manfaat`, `lampiran_barang`, `mutasi_barang`, `sensus_detail`, `sensus`, `kendaraan`, `riwayat_pengguna`, `log_aktivitas`, `peminjaman`, `barang`, `kode_barang`, `lokasi`, `pegawai`, `kondisi`, `status_aset`, `sumber_barang`, `jenis_barang`, `bidang`, `failed_jobs`, `job_batches`, `jobs`, `cache_locks`, `cache`, `sessions`, `password_reset_tokens`, `users`, `dinas`, `peran`, `migrations`;

-- ------------------------------------------------------------ struktur
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `peran` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_peran` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `peran_nama_peran_unique` (`nama_peran`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `dinas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_dinas` varchar(150) NOT NULL,
  `kode_lokasi` varchar(50) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dinas_nama_dinas_unique` (`nama_dinas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_peran` bigint unsigned NOT NULL DEFAULT 2,
  `id_dinas` bigint unsigned DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_id_peran_foreign` (`id_peran`),
  KEY `users_id_dinas_foreign` (`id_dinas`),
  CONSTRAINT `users_id_peran_foreign` FOREIGN KEY (`id_peran`) REFERENCES `peran` (`id`),
  CONSTRAINT `users_id_dinas_foreign` FOREIGN KEY (`id_dinas`) REFERENCES `dinas` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `bidang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_dinas` bigint unsigned NOT NULL,
  `nama_bidang` varchar(150) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bidang_id_dinas_foreign` (`id_dinas`),
  CONSTRAINT `bidang_id_dinas_foreign` FOREIGN KEY (`id_dinas`) REFERENCES `dinas` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `jenis_barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_jenis` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jenis_barang_nama_jenis_unique` (`nama_jenis`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sumber_barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_sumber` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sumber_barang_nama_sumber_unique` (`nama_sumber`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `status_aset` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama_status` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `status_aset_nama_status_unique` (`nama_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kondisi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(10) DEFAULT NULL,
  `nama_kondisi` varchar(50) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kondisi_nama_kondisi_unique` (`nama_kondisi`),
  UNIQUE KEY `kondisi_kode_unique` (`kode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pegawai` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nip` varchar(30) DEFAULT NULL,
  `nama` varchar(150) NOT NULL,
  `jabatan` varchar(150) DEFAULT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `id_user` bigint unsigned DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pegawai_nip_unique` (`nip`),
  KEY `pegawai_nama_index` (`nama`),
  KEY `pegawai_id_bidang_foreign` (`id_bidang`),
  KEY `pegawai_id_user_foreign` (`id_user`),
  CONSTRAINT `pegawai_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pegawai_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lokasi` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_lokasi` varchar(50) DEFAULT NULL,
  `nama_lokasi` varchar(150) NOT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `gedung` varchar(100) DEFAULT NULL,
  `lantai` varchar(20) DEFAULT NULL,
  `id_penanggung_jawab` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `lokasi_nama_lokasi_unique` (`nama_lokasi`),
  KEY `lokasi_id_bidang_foreign` (`id_bidang`),
  KEY `lokasi_id_penanggung_jawab_foreign` (`id_penanggung_jawab`),
  CONSTRAINT `lokasi_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id`) ON DELETE SET NULL,
  CONSTRAINT `lokasi_id_penanggung_jawab_foreign` FOREIGN KEY (`id_penanggung_jawab`) REFERENCES `pegawai` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kode_barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(50) NOT NULL,
  `uraian` varchar(255) NOT NULL,
  `level` tinyint unsigned NOT NULL,
  `kode_induk` varchar(50) DEFAULT NULL,
  `kib` enum('A','B','C','D','E','F') DEFAULT NULL,
  `terverifikasi` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode_barang_kode_unique` (`kode`),
  KEY `kode_barang_kode_induk_index` (`kode_induk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_dinas` bigint unsigned DEFAULT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `id_jenis` bigint unsigned DEFAULT NULL,
  `id_sumber` bigint unsigned DEFAULT NULL,
  `id_kondisi` bigint unsigned DEFAULT NULL,
  `id_status_aset` bigint unsigned DEFAULT NULL,
  `id_lokasi` bigint unsigned DEFAULT NULL,
  `id_pengguna` bigint unsigned DEFAULT NULL,
  `nama_barang` varchar(255) NOT NULL,
  `kode_barang` varchar(255) DEFAULT NULL,
  `kib` enum('A','B','C','D','E','F') DEFAULT NULL,
  `register` varchar(255) DEFAULT NULL,
  `merk_type` varchar(255) DEFAULT NULL,
  `nomor_spek` varchar(255) DEFAULT NULL,
  `bahan` varchar(255) DEFAULT NULL,
  `ukuran` varchar(255) DEFAULT NULL,
  `satuan` varchar(255) DEFAULT NULL,
  `keterangan` text,
  `tahun_pembelian` year DEFAULT NULL,
  `harga` decimal(15,2) DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `sudah_label` tinyint(1) NOT NULL DEFAULT 0,
  `tanggal_label` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `barang_kode_register_unique` (`kode_barang`,`register`),
  KEY `barang_kib_index` (`kib`),
  KEY `barang_sudah_label_index` (`sudah_label`),
  KEY `barang_nama_barang_index` (`nama_barang`),
  KEY `barang_tahun_pembelian_index` (`tahun_pembelian`),
  KEY `barang_id_dinas_id_bidang_index` (`id_dinas`,`id_bidang`),
  KEY `barang_id_bidang_foreign` (`id_bidang`),
  KEY `barang_id_jenis_foreign` (`id_jenis`),
  KEY `barang_id_sumber_foreign` (`id_sumber`),
  KEY `barang_id_kondisi_foreign` (`id_kondisi`),
  KEY `barang_id_status_aset_foreign` (`id_status_aset`),
  KEY `barang_id_lokasi_foreign` (`id_lokasi`),
  KEY `barang_id_pengguna_foreign` (`id_pengguna`),
  CONSTRAINT `barang_id_dinas_foreign` FOREIGN KEY (`id_dinas`) REFERENCES `dinas` (`id`),
  CONSTRAINT `barang_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id`),
  CONSTRAINT `barang_id_jenis_foreign` FOREIGN KEY (`id_jenis`) REFERENCES `jenis_barang` (`id`),
  CONSTRAINT `barang_id_sumber_foreign` FOREIGN KEY (`id_sumber`) REFERENCES `sumber_barang` (`id`),
  CONSTRAINT `barang_id_kondisi_foreign` FOREIGN KEY (`id_kondisi`) REFERENCES `kondisi` (`id`),
  CONSTRAINT `barang_id_status_aset_foreign` FOREIGN KEY (`id_status_aset`) REFERENCES `status_aset` (`id`),
  CONSTRAINT `barang_id_lokasi_foreign` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `barang_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `pegawai` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `peminjaman` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_barang` bigint unsigned NOT NULL,
  `id_user_peminjam` bigint unsigned DEFAULT NULL,
  `peminjam_eksternal` varchar(255) DEFAULT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `keterangan` text,
  `status_pinjam` enum('Dipinjam','Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `peminjaman_status_pinjam_index` (`status_pinjam`),
  KEY `peminjaman_id_barang_foreign` (`id_barang`),
  KEY `peminjaman_id_user_peminjam_foreign` (`id_user_peminjam`),
  CONSTRAINT `peminjaman_id_barang_foreign` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id`),
  CONSTRAINT `peminjaman_id_user_peminjam_foreign` FOREIGN KEY (`id_user_peminjam`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `log_aktivitas` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_pengguna` bigint unsigned DEFAULT NULL,
  `aksi` varchar(50) NOT NULL,
  `tabel` varchar(50) NOT NULL,
  `id_record` bigint unsigned DEFAULT NULL,
  `keterangan` text NOT NULL,
  `nilai_lama` json DEFAULT NULL,
  `nilai_baru` json DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `dibuat_pada` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `log_aktivitas_dibuat_pada_index` (`dibuat_pada`),
  KEY `log_aktivitas_tabel_index` (`tabel`),
  KEY `log_aktivitas_tabel_id_record_index` (`tabel`,`id_record`),
  KEY `log_aktivitas_id_pengguna_foreign` (`id_pengguna`),
  CONSTRAINT `log_aktivitas_id_pengguna_foreign` FOREIGN KEY (`id_pengguna`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `riwayat_pengguna` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_barang` bigint unsigned NOT NULL,
  `id_pegawai` bigint unsigned DEFAULT NULL,
  `id_lokasi` bigint unsigned DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `id_user` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_pengguna_id_barang_tanggal_selesai_index` (`id_barang`,`tanggal_selesai`),
  KEY `riwayat_pengguna_id_pegawai_foreign` (`id_pegawai`),
  KEY `riwayat_pengguna_id_lokasi_foreign` (`id_lokasi`),
  KEY `riwayat_pengguna_id_user_foreign` (`id_user`),
  CONSTRAINT `riwayat_pengguna_id_barang_foreign` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `riwayat_pengguna_id_pegawai_foreign` FOREIGN KEY (`id_pegawai`) REFERENCES `pegawai` (`id`) ON DELETE SET NULL,
  CONSTRAINT `riwayat_pengguna_id_lokasi_foreign` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `riwayat_pengguna_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `kendaraan` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_barang` bigint unsigned NOT NULL,
  `jenis_roda` tinyint unsigned DEFAULT NULL,
  `no_polisi` varchar(20) DEFAULT NULL,
  `no_polisi_lama` varchar(20) DEFAULT NULL,
  `no_rangka` varchar(50) DEFAULT NULL,
  `no_mesin` varchar(50) DEFAULT NULL,
  `no_bpkb` varchar(50) DEFAULT NULL,
  `isi_silinder` varchar(20) DEFAULT NULL,
  `warna` varchar(50) DEFAULT NULL,
  `tahun_pembuatan` smallint unsigned DEFAULT NULL,
  `masa_berlaku_stnk` date DEFAULT NULL,
  `peruntukan` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kendaraan_id_barang_unique` (`id_barang`),
  KEY `kendaraan_no_polisi_index` (`no_polisi`),
  KEY `kendaraan_masa_berlaku_stnk_index` (`masa_berlaku_stnk`),
  CONSTRAINT `kendaraan_id_barang_foreign` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sensus` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(150) NOT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'berjalan',
  `id_dinas` bigint unsigned DEFAULT NULL,
  `id_bidang` bigint unsigned DEFAULT NULL,
  `id_lokasi` bigint unsigned DEFAULT NULL,
  `catatan` text,
  `id_user` bigint unsigned DEFAULT NULL,
  `diterapkan_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sensus_status_index` (`status`),
  KEY `sensus_id_dinas_foreign` (`id_dinas`),
  KEY `sensus_id_bidang_foreign` (`id_bidang`),
  KEY `sensus_id_lokasi_foreign` (`id_lokasi`),
  KEY `sensus_id_user_foreign` (`id_user`),
  CONSTRAINT `sensus_id_dinas_foreign` FOREIGN KEY (`id_dinas`) REFERENCES `dinas` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_id_bidang_foreign` FOREIGN KEY (`id_bidang`) REFERENCES `bidang` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_id_lokasi_foreign` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sensus_detail` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_sensus` bigint unsigned NOT NULL,
  `id_barang` bigint unsigned NOT NULL,
  `hasil` varchar(20) NOT NULL,
  `id_kondisi_buku` bigint unsigned DEFAULT NULL,
  `id_lokasi_buku` bigint unsigned DEFAULT NULL,
  `id_kondisi` bigint unsigned DEFAULT NULL,
  `id_lokasi` bigint unsigned DEFAULT NULL,
  `label_terpasang` tinyint(1) DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `id_user` bigint unsigned DEFAULT NULL,
  `dicek_pada` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sensus_detail_id_sensus_id_barang_unique` (`id_sensus`,`id_barang`),
  KEY `sensus_detail_id_sensus_hasil_index` (`id_sensus`,`hasil`),
  KEY `sensus_detail_id_barang_foreign` (`id_barang`),
  KEY `sensus_detail_id_kondisi_buku_foreign` (`id_kondisi_buku`),
  KEY `sensus_detail_id_lokasi_buku_foreign` (`id_lokasi_buku`),
  KEY `sensus_detail_id_kondisi_foreign` (`id_kondisi`),
  KEY `sensus_detail_id_lokasi_foreign` (`id_lokasi`),
  KEY `sensus_detail_id_user_foreign` (`id_user`),
  CONSTRAINT `sensus_detail_id_sensus_foreign` FOREIGN KEY (`id_sensus`) REFERENCES `sensus` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sensus_detail_id_barang_foreign` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sensus_detail_id_kondisi_buku_foreign` FOREIGN KEY (`id_kondisi_buku`) REFERENCES `kondisi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_detail_id_lokasi_buku_foreign` FOREIGN KEY (`id_lokasi_buku`) REFERENCES `lokasi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_detail_id_kondisi_foreign` FOREIGN KEY (`id_kondisi`) REFERENCES `kondisi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_detail_id_lokasi_foreign` FOREIGN KEY (`id_lokasi`) REFERENCES `lokasi` (`id`) ON DELETE SET NULL,
  CONSTRAINT `sensus_detail_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `mutasi_barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_barang` bigint unsigned NOT NULL,
  `jenis` varchar(30) NOT NULL,
  `tanggal` date NOT NULL,
  `nomor_dokumen` varchar(100) DEFAULT NULL,
  `alasan` varchar(100) DEFAULT NULL,
  `nilai_lama` decimal(15,2) DEFAULT NULL,
  `nilai_baru` decimal(15,2) DEFAULT NULL,
  `data_lama` json DEFAULT NULL,
  `data_baru` json DEFAULT NULL,
  `keterangan` text,
  `id_user` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `mutasi_barang_jenis_index` (`jenis`),
  KEY `mutasi_barang_tanggal_index` (`tanggal`),
  KEY `mutasi_barang_id_barang_jenis_index` (`id_barang`,`jenis`),
  KEY `mutasi_barang_id_user_foreign` (`id_user`),
  CONSTRAINT `mutasi_barang_id_barang_foreign` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mutasi_barang_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `lampiran_barang` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `id_barang` bigint unsigned NOT NULL,
  `jenis` varchar(30) NOT NULL,
  `nama_asli` varchar(255) NOT NULL,
  `path` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `ukuran` bigint unsigned NOT NULL DEFAULT 0,
  `keterangan` varchar(255) DEFAULT NULL,
  `id_user` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lampiran_barang_id_barang_jenis_index` (`id_barang`,`jenis`),
  KEY `lampiran_barang_id_user_foreign` (`id_user`),
  CONSTRAINT `lampiran_barang_id_barang_foreign` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id`) ON DELETE CASCADE,
  CONSTRAINT `lampiran_barang_id_user_foreign` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `masa_manfaat` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `kode_awalan` varchar(50) NOT NULL,
  `uraian` varchar(255) NOT NULL,
  `tahun` smallint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `masa_manfaat_kode_awalan_unique` (`kode_awalan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ data
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2025_11_09_004726_create_sistem_inventaris_pemda_tables', 1),
(5, '2026_12_18_000001_create_lokasi_table', 1),
(6, '2026_12_18_000002_add_unique_register_to_barang_table', 1),
(7, '2026_12_18_000003_add_kib_to_barang_table', 1),
(8, '2026_12_19_000001_change_default_id_peran_on_users_table', 1),
(9, '2026_12_19_000002_add_aktif_to_users_table', 1),
(10, '2026_12_19_000003_add_soft_deletes_to_barang_table', 1),
(11, '2026_12_19_000004_add_kode_to_kondisi_table', 1),
(12, '2026_12_20_000001_create_kode_barang_table', 1),
(13, '2026_12_20_000002_create_pegawai_table', 1),
(14, '2026_12_21_000001_create_kendaraan_table', 1),
(15, '2026_12_21_000002_add_label_columns', 1),
(16, '2026_12_21_000003_create_sensus_tables', 1),
(17, '2026_12_21_000004_create_mutasi_barang_table', 1),
(18, '2026_12_22_000001_add_search_indexes', 1),
(19, '2026_12_22_000002_add_id_dinas_to_users_table', 1),
(20, '2026_12_22_000003_add_audit_columns_to_log_aktivitas', 1),
(21, '2026_12_22_000004_create_lampiran_barang_table', 1),
(22, '2026_12_22_000005_create_masa_manfaat_table', 1);

INSERT INTO `peran` (`id`, `nama_peran`, `created_at`, `updated_at`) VALUES
(1, 'Administrator', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 'Pengguna', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `dinas` (`id`, `nama_dinas`, `kode_lokasi`, `created_at`, `updated_at`) VALUES
(1, 'Diskominfo', '12.10.02.16.01.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 'Dinas Pendidikan', '12.10.01.01.01.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 'Dinas Kesehatan', '12.10.02.01.01.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `bidang` (`id`, `id_dinas`, `nama_bidang`, `created_at`, `updated_at`) VALUES
(1, 1, 'Bidang TIK', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 1, 'Bidang Aptika', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 1, 'Sekretariat', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, 3, 'Sekretariat Dinkes', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(5, 3, 'Bidang Pelayanan Kesehatan', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(6, 2, 'Sekretariat Disdik', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `jenis_barang` (`id`, `nama_jenis`, `created_at`, `updated_at`) VALUES
(1, 'Elektronik', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 'Mebel', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 'Habis Pakai (ATK)', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, 'Kendaraan', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(5, 'Televisi', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `sumber_barang` (`id`, `nama_sumber`, `created_at`, `updated_at`) VALUES
(1, 'Pembelian', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 'Hibah', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 'Bantuan Pusat', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `kondisi` (`id`, `kode`, `nama_kondisi`, `created_at`, `updated_at`) VALUES
(1, 'B', 'Baik', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 'KB', 'Kurang Baik', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 'RB', 'Rusak Berat', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `status_aset` (`id`, `nama_status`, `created_at`, `updated_at`) VALUES
(1, 'Tersedia', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 'Dipinjam', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 'Hilang', '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, 'Dihapuskan', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `users` (`id`, `id_peran`, `id_dinas`, `aktif`, `name`, `email`, `email_verified_at`, `password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 1, NULL, 1, 'Administrator', 'admin@gmail.com', '2026-12-19 08:00:00', '$2y$12$024SpijzdY1X8yWrCKLu0eeOhvbaPxMWqWXh1lITYEtrpc/SgboEy', NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 2, NULL, 1, 'User Biasa', 'user@gmail.com', '2026-12-19 08:00:00', '$2y$12$024SpijzdY1X8yWrCKLu0eeOhvbaPxMWqWXh1lITYEtrpc/SgboEy', NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 2, 3, 1, 'Pengurus Barang Dinkes', 'dinkes@gmail.com', '2026-12-19 08:00:00', '$2y$12$024SpijzdY1X8yWrCKLu0eeOhvbaPxMWqWXh1lITYEtrpc/SgboEy', NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `kode_barang` (`id`, `kode`, `uraian`, `level`, `kode_induk`, `kib`, `terverifikasi`, `created_at`, `updated_at`) VALUES
(1, '1', 'Aset', 1, NULL, NULL, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, '1.3', 'Aset Tetap', 2, '1', NULL, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, '1.3.1', 'Tanah', 3, '1.3', 'A', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, '1.3.2', 'Peralatan dan Mesin', 3, '1.3', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(5, '1.3.3', 'Gedung dan Bangunan', 3, '1.3', 'C', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(6, '1.3.4', 'Jalan, Irigasi dan Jaringan', 3, '1.3', 'D', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(7, '1.3.5', 'Aset Tetap Lainnya', 3, '1.3', 'E', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(8, '1.3.6', 'Konstruksi Dalam Pengerjaan', 3, '1.3', 'F', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(9, '1.3.1.01.01.04.001', 'Tanah Bangunan Kantor Pemerintah', 7, '1.3.1.01.01.04', 'A', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(10, '1.3.2.02.01.01.003', 'Jeep', 7, '1.3.2.02.01.01', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(11, '1.3.2.02.01.01.004', 'Mini Bus (Penumpang 14 Orang Kebawah)', 7, '1.3.2.02.01.01', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(12, '1.3.2.02.01.04.001', 'Sepeda Motor', 7, '1.3.2.02.01.04', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(13, '1.3.2.05.01.04.002', 'Lemari Kayu', 7, '1.3.2.05.01.04', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(14, '1.3.2.05.02.01.002', 'Meja Kerja Kayu', 7, '1.3.2.05.02.01', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(15, '1.3.2.05.02.01.003', 'Kursi Kerja', 7, '1.3.2.05.02.01', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(16, '1.3.2.05.02.04.004', 'AC Split', 7, '1.3.2.05.02.04', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(17, '1.3.2.05.02.06.002', 'Televisi', 7, '1.3.2.05.02.06', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(18, '1.3.2.06.01.02.003', 'LCD Projector', 7, '1.3.2.06.01.02', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(19, '1.3.2.10.01.02.001', 'PC Unit', 7, '1.3.2.10.01.02', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(20, '1.3.2.10.01.02.002', 'Laptop', 7, '1.3.2.10.01.02', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(21, '1.3.2.10.02.03.003', 'Printer', 7, '1.3.2.10.02.03', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(22, '1.3.2.10.02.06.002', 'Switch Jaringan', 7, '1.3.2.10.02.06', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(23, '1.3.3.01.01.01.001', 'Bangunan Gedung Kantor Permanen', 7, '1.3.3.01.01.01', 'C', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(24, '1.3.4.04.03.01.001', 'Jaringan Listrik Tegangan Rendah', 7, '1.3.4.04.03.01', 'D', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(25, '1.3.4.04.04.01.001', 'Jaringan Fiber Optik', 7, '1.3.4.04.04.01', 'D', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(26, '1.3.5.01.01.01.001', 'Buku Umum', 7, '1.3.5.01.01.01', 'E', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(27, '1.3.6.01.01.01.001', 'Konstruksi Dalam Pengerjaan Bangunan Gedung', 7, '1.3.6.01.01.01', 'F', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(28, '1.3.1.01.01.04.002', 'Tanah Bangunan Puskesmas', 7, '1.3.1.01.01.04', 'A', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(29, '1.3.2.02.01.03.001', 'Ambulance', 7, '1.3.2.02.01.03', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(30, '1.3.2.05.02.04.005', 'Lemari Es / Kulkas Vaksin', 7, '1.3.2.05.02.04', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(31, '1.3.2.07.01.01.001', 'Tempat Tidur Pasien', 7, '1.3.2.07.01.01', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(32, '1.3.2.07.01.02.003', 'Tensimeter', 7, '1.3.2.07.01.02', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(33, '1.3.2.07.01.02.004', 'Stetoskop', 7, '1.3.2.07.01.02', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(34, '1.3.2.10.01.02.003', 'PC All in One', 7, '1.3.2.10.01.02', 'B', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(35, '1.3.3.01.01.03.001', 'Bangunan Gedung Puskesmas', 7, '1.3.3.01.01.03', 'C', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `masa_manfaat` (`id`, `kode_awalan`, `uraian`, `tahun`, `created_at`, `updated_at`) VALUES
(1, '1.3.1', 'Tanah', 0, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, '1.3.2', 'Peralatan dan Mesin (umum)', 5, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, '1.3.2.01', 'Alat Besar', 10, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, '1.3.2.02', 'Alat Angkutan', 7, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(5, '1.3.2.03', 'Alat Bengkel dan Alat Ukur', 5, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(6, '1.3.2.04', 'Alat Pertanian', 4, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(7, '1.3.2.05', 'Alat Kantor dan Rumah Tangga', 5, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(8, '1.3.2.06', 'Alat Studio, Komunikasi dan Pemancar', 5, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(9, '1.3.2.07', 'Alat Kedokteran dan Kesehatan', 5, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(10, '1.3.2.08', 'Alat Laboratorium', 8, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(11, '1.3.2.09', 'Alat Persenjataan', 10, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(12, '1.3.2.10', 'Komputer', 4, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(13, '1.3.2.15', 'Alat Keselamatan Kerja', 5, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(14, '1.3.2.16', 'Alat Peraga', 10, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(15, '1.3.2.19', 'Peralatan Olahraga', 10, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(16, '1.3.3', 'Gedung dan Bangunan (umum)', 50, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(17, '1.3.3.01', 'Bangunan Gedung', 50, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(18, '1.3.3.02', 'Monumen', 50, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(19, '1.3.3.03', 'Bangunan Menara', 40, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(20, '1.3.4', 'Jalan, Jaringan dan Irigasi (umum)', 30, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(21, '1.3.4.01', 'Jalan dan Jembatan', 10, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(22, '1.3.4.02', 'Bangunan Air', 30, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(23, '1.3.4.03', 'Instalasi', 30, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(24, '1.3.4.04', 'Jaringan', 30, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(25, '1.3.5', 'Aset Tetap Lainnya', 0, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(26, '1.3.6', 'Konstruksi Dalam Pengerjaan', 0, '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `pegawai` (`id`, `nip`, `nama`, `jabatan`, `id_bidang`, `id_user`, `aktif`, `created_at`, `updated_at`) VALUES
(1, '197805122005011003', 'dr. Hendra Gunawan', 'Kepala Dinas Kesehatan', 4, NULL, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, '198203142008012011', 'Siti Rahmawati, S.Kep', 'Kepala Seksi Pelayanan Kesehatan', 5, NULL, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, '199001232015031002', 'Rudi Hartono', 'Pengurus Barang', 4, 3, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, '198911052014022004', 'Nur Aisyah, A.Md.Kes', 'Perawat', 5, NULL, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(5, '198507302010011005', 'Agus Setiawan', 'Pengemudi Ambulance', 5, NULL, 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `lokasi` (`id`, `kode_lokasi`, `nama_lokasi`, `id_bidang`, `gedung`, `lantai`, `id_penanggung_jawab`, `created_at`, `updated_at`) VALUES
(1, '03.01', 'Ruang Kepala Dinas Kesehatan', 4, 'Gedung Dinkes', '2', 1, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, '03.02', 'Ruang Pelayanan Puskesmas', 5, 'Gedung Puskesmas', '1', 2, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, '03.03', 'Gudang Farmasi', 4, 'Gedung Puskesmas', '1', 3, '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `barang` (`id`, `id_dinas`, `id_bidang`, `id_jenis`, `id_sumber`, `id_kondisi`, `id_status_aset`, `id_lokasi`, `id_pengguna`, `nama_barang`, `kode_barang`, `kib`, `register`, `merk_type`, `nomor_spek`, `bahan`, `ukuran`, `satuan`, `keterangan`, `tahun_pembelian`, `harga`, `created_at`, `updated_at`, `deleted_at`, `sudah_label`, `tanggal_label`) VALUES
(1, 3, 4, NULL, 1, 1, 1, NULL, NULL, 'Tanah Bangunan Puskesmas', '1.3.1.01.01.04.002', 'A', '000001', NULL, 'SHM No. 10.12.04.01.1.00231', NULL, '1.500 M2', 'M2', 'Jl. Raya Contoh No. 12', 2008, '1875000000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 0, NULL),
(2, 3, 4, NULL, 1, 1, 1, NULL, NULL, 'Bangunan Gedung Puskesmas', '1.3.3.01.01.03.001', 'C', '000001', 'Permanen', 'IMB 644/0123/2010', 'Beton', '600 M2', 'Unit', NULL, 2010, '3450000000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 0, NULL),
(3, 3, 5, 4, 3, 1, 1, NULL, 5, 'Ambulance', '1.3.2.02.01.03.001', 'B', '000001', 'Toyota Hiace Ambulance', 'MHFJX12G5K0012345 / 2KDA123456', 'Besi', NULL, 'Unit', NULL, 2019, '685000000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(4, 3, 5, 1, 1, 1, 1, 2, NULL, 'Tempat Tidur Pasien', '1.3.2.07.01.01.001', 'B', '000001', 'Paramount Bed', NULL, 'Besi', NULL, 'Unit', NULL, 2018, '12500000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(5, 3, 5, 1, 1, 2, 1, 2, NULL, 'Tempat Tidur Pasien', '1.3.2.07.01.01.001', 'B', '000002', 'Paramount Bed', NULL, 'Besi', NULL, 'Unit', NULL, 2018, '12500000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(6, 3, 5, 1, 1, 1, 1, 2, NULL, 'Tempat Tidur Pasien', '1.3.2.07.01.01.001', 'B', '000003', 'Paramount Bed', NULL, 'Besi', NULL, 'Unit', NULL, 2018, '12500000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 0, NULL),
(7, 3, 5, 1, 1, 1, 1, 2, 4, 'Tensimeter Digital', '1.3.2.07.01.02.003', 'B', '000001', 'Omron HEM-7120', NULL, 'Plastik', NULL, 'Unit', NULL, 2021, '750000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(8, 3, 5, 1, 1, 1, 1, 2, 2, 'Tensimeter Digital', '1.3.2.07.01.02.003', 'B', '000002', 'Omron HEM-7120', NULL, 'Plastik', NULL, 'Unit', NULL, 2021, '750000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(9, 3, 5, 1, 1, 3, 1, 3, NULL, 'Tensimeter Digital', '1.3.2.07.01.02.003', 'B', '000003', 'Omron HEM-7120', NULL, 'Plastik', NULL, 'Unit', 'Layar mati', 2021, '750000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', '2026-06-15 10:00:00', 0, NULL),
(10, 3, 5, 1, 2, 1, 2, 2, 4, 'Stetoskop', '1.3.2.07.01.02.004', 'B', '000001', 'Littmann Classic III', NULL, 'Logam', NULL, 'Unit', NULL, 2022, '2350000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(11, 3, 5, 1, 2, 1, 1, 2, 2, 'Stetoskop', '1.3.2.07.01.02.004', 'B', '000002', 'Littmann Classic III', NULL, 'Logam', NULL, 'Unit', NULL, 2022, '2350000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(12, 3, 5, 1, 3, 1, 1, 3, 3, 'Kulkas Vaksin', '1.3.2.05.02.04.005', 'B', '000001', 'Haier HBC-260', 'SN HBC26020011', 'Logam', NULL, 'Unit', NULL, 2020, '28500000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(13, 3, 5, 1, 3, 2, 1, 3, 3, 'Kulkas Vaksin', '1.3.2.05.02.04.005', 'B', '000002', 'Haier HBC-260', 'SN HBC26020012', 'Logam', NULL, 'Unit', NULL, 2020, '28500000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 0, NULL),
(14, 3, 4, 1, 1, 1, 1, 1, 1, 'PC All in One', '1.3.2.10.01.02.003', 'B', '000001', 'Lenovo IdeaCentre AIO 3', 'SN PF3XK001', 'Plastik', NULL, 'Unit', NULL, 2023, '11250000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 1, '2026-11-20'),
(15, 3, 4, 1, 1, 1, 1, 1, 3, 'PC All in One', '1.3.2.10.01.02.003', 'B', '000002', 'Lenovo IdeaCentre AIO 3', 'SN PF3XK002', 'Plastik', NULL, 'Unit', NULL, 2023, '11250000.00', '2026-12-19 08:00:00', '2026-12-19 08:00:00', NULL, 0, NULL),
(16, 3, 5, 1, 1, 1, 1, 2, 2, 'PC All in One', '1.3.2.10.01.02.003', 'B', '000003', 'HP All-in-One 24', 'SN 8CC2460001', 'Plastik', NULL, 'Unit', NULL, 2026, '13900000.00', '2026-03-10 09:00:00', '2026-03-10 09:00:00', NULL, 0, NULL),
(17, 3, 5, 1, 1, 1, 1, 2, 4, 'PC All in One', '1.3.2.10.01.02.003', 'B', '000004', 'HP All-in-One 24', 'SN 8CC2460002', 'Plastik', NULL, 'Unit', NULL, 2026, '13900000.00', '2026-03-10 09:00:00', '2026-03-10 09:00:00', NULL, 0, NULL);

INSERT INTO `riwayat_pengguna` (`id`, `id_barang`, `id_pegawai`, `id_lokasi`, `tanggal_mulai`, `tanggal_selesai`, `id_user`, `created_at`, `updated_at`) VALUES
(1, 3, 5, NULL, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(2, 4, NULL, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(3, 5, NULL, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(4, 6, NULL, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(5, 7, 4, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(6, 8, 2, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(7, 9, NULL, 3, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(8, 10, 4, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(9, 11, 2, 2, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(10, 12, 3, 3, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(11, 13, 3, 3, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(12, 14, 1, 1, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(13, 15, 3, 1, '2026-12-19', NULL, NULL, '2026-12-19 08:00:00', '2026-12-19 08:00:00'),
(14, 16, 2, 2, '2026-03-10', NULL, NULL, '2026-03-10 09:00:00', '2026-03-10 09:00:00'),
(15, 17, 4, 2, '2026-03-10', NULL, NULL, '2026-03-10 09:00:00', '2026-03-10 09:00:00');

INSERT INTO `mutasi_barang` (`id`, `id_barang`, `jenis`, `tanggal`, `nomor_dokumen`, `alasan`, `nilai_lama`, `nilai_baru`, `data_lama`, `data_baru`, `keterangan`, `id_user`, `created_at`, `updated_at`) VALUES
(1, 9, 'penghapusan', '2026-06-15', '028/SK-HPS/DINKES/2026', 'Rusak berat / tidak dapat digunakan', '750000.00', NULL, NULL, NULL, NULL, 1, '2026-06-15 10:00:00', '2026-06-15 10:00:00'),
(2, 16, 'penambahan', '2026-03-10', 'BAST 027/BAST/DINKES/III/2026', NULL, NULL, '13900000.00', NULL, NULL, 'Pengadaan APBD 2026', 3, '2026-03-10 09:00:00', '2026-03-10 09:00:00'),
(3, 17, 'penambahan', '2026-03-10', 'BAST 027/BAST/DINKES/III/2026', NULL, NULL, '13900000.00', NULL, NULL, 'Pengadaan APBD 2026', 3, '2026-03-10 09:00:00', '2026-03-10 09:00:00');

INSERT INTO `kendaraan` (`id`, `id_barang`, `jenis_roda`, `no_polisi`, `no_polisi_lama`, `no_rangka`, `no_mesin`, `no_bpkb`, `isi_silinder`, `warna`, `tahun_pembuatan`, `masa_berlaku_stnk`, `peruntukan`, `created_at`, `updated_at`) VALUES
(1, 3, 4, 'D 1234 ABC', NULL, 'MHFJX12G5K0012345', '2KDA123456', 'P-01234567', '2.494 cc', 'Putih', 2019, '2026-10-01', 'Operasional Puskesmas', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `peminjaman` (`id`, `id_barang`, `id_user_peminjam`, `peminjam_eksternal`, `tanggal_pinjam`, `tanggal_kembali`, `keterangan`, `status_pinjam`, `created_at`, `updated_at`) VALUES
(1, 10, NULL, 'Puskesmas Pembantu Desa Sukamaju', '2026-12-01', '2026-12-31', 'Untuk kegiatan posyandu', 'Dipinjam', '2026-12-19 08:00:00', '2026-12-19 08:00:00');

INSERT INTO `log_aktivitas` (`id`, `id_pengguna`, `aksi`, `tabel`, `id_record`, `keterangan`, `nilai_lama`, `nilai_baru`, `ip_address`, `dibuat_pada`) VALUES
(1, 1, 'TAMBAH', 'barang', NULL, 'Data contoh dimuat dari inventaris_mysql.sql', NULL, NULL, NULL, '2026-12-19 08:00:00');

SET FOREIGN_KEY_CHECKS = 1;
