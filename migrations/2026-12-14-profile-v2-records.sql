-- ============================================================================
-- MIGRASI MANUAL: sumber data Profil untuk delapan formulir V2
-- Database target: Gig (MariaDB 10.11)
--
-- File ini belum dijalankan. Jangan menerapkan isi file ini dari bootstrap PHP.
-- Tidak ada INSERT, UPDATE, atau DELETE. Data pengguna lama tidak dipindahkan.
--
-- profile_v2_records adalah sumber data Profil untuk delapan target V2.
-- user_profiling_entries tetap hanya metadata verifikasi. source_ref yang
-- menunjuk riwayat ini berbentuk {target_key}:{id}, misalnya education:15.
--
-- Satu baris marital_status per pengguna. Keahlian satu baris per nama.
-- Sertifikasi, pencapaian, bahasa, pendidikan, pelatihan, dan pengalaman
-- kerja boleh banyak baris. id baris bersifat stabil.
-- Kelengkapan target = minimal satu baris valid, bukan jumlah baris.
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
    `record_slot`       VARCHAR(191)
        AS (
            CASE
                WHEN `target_key` = 'marital_status' THEN CONCAT('m:', `user_id`)
                WHEN `target_key` = 'skills' AND `skill_name` IS NOT NULL AND CHAR_LENGTH(`skill_name`) > 0
                    THEN CONCAT('s:', `user_id`, ':', LOWER(`skill_name`))
                ELSE NULL
            END
        ) STORED,
    `created_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profile_v2_record_slot` (`record_slot`),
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
