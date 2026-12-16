-- Progressive Profiling V2 catalog (jalankan sekali di database Gig setelah backup).
-- Setelah migrasi, buka dashboard-admin.php?tab=profiling&subtab=settings agar PHP sync memverifikasi teks katalog.

ALTER TABLE `profiling_questions`
    MODIFY COLUMN `input_type` VARCHAR(64) NOT NULL DEFAULT 'text';

-- Tambahkan kolom is_v2 / is_catalog_default jika belum ada (abaikan error duplikat).
-- ALTER TABLE `profiling_questions` ADD COLUMN `is_v2` TINYINT(1) NOT NULL DEFAULT 1;
-- ALTER TABLE `profiling_questions` ADD COLUMN `is_catalog_default` TINYINT(1) NOT NULL DEFAULT 0;

CREATE TABLE IF NOT EXISTS `profiling_meta` (
    `meta_key` VARCHAR(64) NOT NULL PRIMARY KEY,
    `meta_value` VARCHAR(255) NOT NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Nonaktifkan kandidat V1 (riwayat jawaban tetap di tabel lain).
UPDATE `profiling_questions`
SET `is_active` = 0, `is_v2` = 0
WHERE `target_column` NOT IN (
    'marital_status', 'certification', 'achievement', 'language',
    'education', 'training', 'work_experience', 'skills'
);