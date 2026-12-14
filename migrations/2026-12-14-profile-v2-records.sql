-- ============================================================================
-- MIGRASI MANUAL: sumber data Profil untuk delapan formulir V2
-- Database target: Gig (MariaDB 10.11)
--
-- File ini belum dijalankan. Jangan menerapkan isi file ini dari bootstrap PHP.
-- Jalankan dengan klien mariadb/mysql karena file ini memakai DELIMITER.
-- Tidak ada INSERT, UPDATE, atau DELETE. Data pengguna lama tidak dipindahkan.
--
-- profile_v2_records adalah sumber data Profil untuk delapan target V2.
-- user_profiling_entries tetap hanya metadata verifikasi. source_ref yang
-- menunjuk riwayat ini berbentuk {target_key}:{id}, misalnya education:15.
--
-- Satu baris marital_status per pengguna. Keahlian satu baris per nama.
-- Sertifikasi, pencapaian, bahasa, pendidikan, pelatihan, dan pengalaman
-- kerja boleh banyak baris. id baris bersifat stabil (AUTO_INCREMENT).
-- Kelengkapan target = minimal satu baris valid, bukan jumlah baris.
--
-- ERROR 1901 muncul bila generated column membaca kolom yang sama dengan
-- foreign key. Kolom generated tidak diperlukan:
--   keahlian memakai indeks unik (user_id, skill_name) pada collation
--   utf8mb4_unicode_ci, jadi perbedaan huruf besar tidak membuat baris baru;
--   baris selain keahlian menyimpan skill_name NULL, dan banyak NULL diizinkan;
--   satu status perkawinan dijaga trigger karena MariaDB 10.11 tidak memiliki
--   indeks unik bersyarat.
-- Kepemilikan data dijaga fk_profile_v2_records_user. Nama ini belum ada di Gig.
-- ============================================================================

USE `Gig`;

CREATE TABLE IF NOT EXISTS `profile_v2_records` (
    `id`                INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`           INT UNSIGNED NOT NULL,
    `target_key`        VARCHAR(32) NOT NULL,
    `marital_value`     VARCHAR(40) NULL,
    `skill_name`        VARCHAR(120) NULL,
    `language_name`     VARCHAR(120) NULL,
    `language_level`    VARCHAR(120) NULL,
    `title_name`        VARCHAR(255) NULL,
    `program_name`      VARCHAR(255) NULL,
    `issuer_name`       VARCHAR(255) NULL,
    `job_title`         VARCHAR(255) NULL,
    `company_name`      VARCHAR(255) NULL,
    `work_type`         VARCHAR(80) NULL,
    `edu_level`         VARCHAR(120) NULL,
    `school_name`       VARCHAR(255) NULL,
    `major_name`        VARCHAR(255) NULL,
    `gpa`               VARCHAR(10) NULL,
    `score_value`       VARCHAR(20) NULL,
    `kejuruan`          VARCHAR(150) NULL,
    `sub_kejuruan`      VARCHAR(150) NULL,
    `description`       TEXT NULL,
    `activities`        TEXT NULL,
    `location_type`     VARCHAR(20) NULL,
    `province`          VARCHAR(120) NULL,
    `city`              VARCHAR(120) NULL,
    `district`          VARCHAR(120) NULL,
    `village`           VARCHAR(120) NULL,
    `country`           VARCHAR(120) NULL,
    `foreign_city`      VARCHAR(120) NULL,
    `location_display`  VARCHAR(255) NULL,
    `start_month`       VARCHAR(20) NULL,
    `start_year`        CHAR(4) NULL,
    `end_month`         VARCHAR(20) NULL,
    `end_year`          CHAR(4) NULL,
    `is_current`        TINYINT(1) NOT NULL DEFAULT 0,
    `has_expiry`        TINYINT(1) NOT NULL DEFAULT 0,
    `issue_month`       VARCHAR(20) NULL,
    `issue_year`        CHAR(4) NULL,
    `expiry_month`      VARCHAR(20) NULL,
    `expiry_year`       CHAR(4) NULL,
    `document_name`     VARCHAR(255) NULL,
    `document_size`     INT UNSIGNED NULL,
    `document_mime`     VARCHAR(80) NULL,
    `document_path`     VARCHAR(255) NULL,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profile_v2_skill` (`user_id`, `skill_name`),
    KEY `idx_profile_v2_user_target` (`user_id`, `target_key`),
    CONSTRAINT `fk_profile_v2_records_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT `chk_profile_v2_target`
        CHECK (`target_key` IN (
            'marital_status',
            'certification',
            'achievement',
            'language',
            'education',
            'training',
            'work_experience',
            'skills'
        )),
    CONSTRAINT `chk_profile_v2_document_path`
        CHECK (
            `document_path` IS NULL
            OR `document_path` REGEXP '^uploads/profile-v2/[0-9]+/[0-9]+-[a-f0-9]+\\.(pdf|jpg|png)$'
        )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DELIMITER $$

DROP TRIGGER IF EXISTS `bi_profile_v2_one_marital` $$
CREATE TRIGGER `bi_profile_v2_one_marital`
BEFORE INSERT ON `profile_v2_records`
FOR EACH ROW
BEGIN
    IF NEW.`target_key` = 'marital_status' AND (
        SELECT COUNT(*) FROM `profile_v2_records`
        WHERE `user_id` = NEW.`user_id` AND `target_key` = 'marital_status'
    ) > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Satu pengguna hanya memiliki satu status perkawinan.';
    END IF;
END $$

DROP TRIGGER IF EXISTS `bu_profile_v2_one_marital` $$
CREATE TRIGGER `bu_profile_v2_one_marital`
BEFORE UPDATE ON `profile_v2_records`
FOR EACH ROW
BEGIN
    IF NEW.`target_key` = 'marital_status' AND (
        SELECT COUNT(*) FROM `profile_v2_records`
        WHERE `user_id` = NEW.`user_id`
          AND `target_key` = 'marital_status'
          AND `id` <> OLD.`id`
    ) > 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Satu pengguna hanya memiliki satu status perkawinan.';
    END IF;
END $$

DELIMITER ;
