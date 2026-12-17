-- ============================================================================
-- MIGRASI MANUAL (pra-syarat): buat tabel user_profiling_entries bila belum ada
-- Database target: Gig (MariaDB 10.11+)
--
-- File migrations/2026-12-14-user-profiling-entries.sql hanya ALTER TABLE.
-- Jangan jalankan ALTER jika SHOW TABLES / information_schema menunjukkan
-- tabel ini belum ada — jalankan file CREATE ini terlebih dahulu.
--
-- Struktur dasar = keadaan pra-migrasi source_ref (payload JSON legacy pada
-- entry_json, tanpa source_ref). Setelah CREATE, lanjutkan dengan file ALTER
-- verifikasi progressive profiling V2.
--
-- Tidak ada INSERT/UPDATE/DELETE data profil di file ini.
-- ============================================================================

USE `Gig`;

CREATE TABLE IF NOT EXISTS `user_profiling_entries` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED NOT NULL,
    `target_key`        VARCHAR(64) NOT NULL,
    `entry_json`        LONGTEXT NOT NULL COMMENT 'Payload lama progressive profiling (pra-penunjuk source_ref).',
    `last_verified_at`  DATETIME NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user_target` (`user_id`, `target_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;