-- ============================================================================
-- MIGRASI MANUAL: user_profiling_entries sebagai catatan verifikasi
-- Database target: Gig (MariaDB 10.11)
--
-- File ini belum dijalankan. Jangan menerapkan isi file ini dari bootstrap PHP.
-- Jalankan nanti dengan klien mariadb/mysql. Tidak ada INSERT, UPDATE, atau DELETE.
-- Empat baris JSON yang sudah ada tidak diubah dan tidak dihitung sebagai profil.
--
-- Tabel ini bukan sumber data Profil. Nilai dan riwayat delapan target V2
-- disimpan pada Profil SIAPKerja. question_new menulis ke Profil hanya bila
-- target itu belum punya satu data valid. Satu data valid membuat target
-- lengkap. Riwayat tambahan diurus dari halaman Profil, bukan dari tabel ini.
--
-- source_ref hanya penunjuk ke data Profil yang sudah ada:
--   {target_key}:{id}
-- id diberikan oleh struktur Profil terbaru, baik untuk satu nilai
-- (marital_status, skills) maupun untuk satu riwayat
-- (certification, achievement, language, education, training, work_experience).
-- Penunjuk ini tidak menyalin isi profil dan tidak dikunci ke kolom users lama.
--
-- question_verify membaca data Profil pada source_ref tersebut.
-- Konfirmasi hanya memperbarui last_verified_at pada penunjuk yang sama,
-- tidak membuat entri profil, dan tidak memverifikasi riwayat lain.
--
-- Kelengkapan = jumlah target valid dari 8, bukan jumlah riwayat, pertanyaan,
-- atau baris tabel ini.
--
-- "Belum Memiliki" tetap di user_profiling_snoozes (reason not_have, unik per
-- user_id + target_key, kolom snoozed_until). Tabel itu tidak diubah di sini.
-- Penundaan satu bulan untuk pengalaman, pelatihan, sertifikasi, dan pencapaian
-- adalah aturan aplikasi. File ini tidak menghitung tanggal.
-- ============================================================================

USE `Gig`;

ALTER TABLE `user_profiling_entries`
    ADD COLUMN IF NOT EXISTS `source_ref` VARCHAR(191) NULL
        COMMENT 'Penunjuk target_key:id ke satu nilai atau satu riwayat Profil. Bukan salinan data profil. Kosong hanya pada baris JSON lama.'
        AFTER `target_key`;

ALTER TABLE `user_profiling_entries`
    ADD COLUMN IF NOT EXISTS `verification_slot` VARCHAR(191)
        AS (
            CASE
                WHEN `source_ref` IS NOT NULL AND CHAR_LENGTH(`source_ref`) > 0
                    THEN `source_ref`
                ELSE NULL
            END
        ) STORED
        COMMENT 'Satu slot verifikasi per penunjuk Profil. NULL pada baris lama agar tidak ikut unik.'
        AFTER `source_ref`;

ALTER TABLE `user_profiling_entries`
    MODIFY COLUMN `entry_json` LONGTEXT NULL
        COMMENT 'Payload lama. Baris verifikasi baru wajib NULL. Bukan sumber data Profil.';

ALTER TABLE `user_profiling_entries`
    ADD UNIQUE INDEX IF NOT EXISTS `uq_verification_source` (`user_id`, `verification_slot`),
    ADD INDEX IF NOT EXISTS `idx_user_target_source` (`user_id`, `target_key`, `source_ref`);

ALTER TABLE `user_profiling_entries`
    ADD CONSTRAINT IF NOT EXISTS `fk_user_profiling_entries_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE CASCADE
        ON UPDATE CASCADE;

ALTER TABLE `user_profiling_entries`
    ADD CONSTRAINT IF NOT EXISTS `chk_profiling_target_key`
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
    ADD CONSTRAINT IF NOT EXISTS `chk_profiling_source_ref`
        CHECK (
            `source_ref` IS NULL
            OR `source_ref` REGEXP BINARY CONCAT(
                '^',
                `target_key`,
                ':[A-Za-z0-9][A-Za-z0-9_-]*$'
            )
        ),
    ADD CONSTRAINT IF NOT EXISTS `chk_profiling_no_copied_payload`
        CHECK (
            (`source_ref` IS NULL AND `entry_json` IS NOT NULL)
            OR (`source_ref` IS NOT NULL AND `entry_json` IS NULL)
        );

DELIMITER $$

DROP TRIGGER IF EXISTS `bi_user_profiling_entries_verify_only` $$
CREATE TRIGGER `bi_user_profiling_entries_verify_only`
BEFORE INSERT ON `user_profiling_entries`
FOR EACH ROW
BEGIN
    IF NEW.`entry_json` IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'user_profiling_entries tidak menyimpan data profil. Simpan jawaban pada Profil SIAPKerja.';
    END IF;
    IF NEW.`source_ref` IS NULL OR CHAR_LENGTH(NEW.`source_ref`) = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Catatan verifikasi wajib menunjuk source_ref pada Profil.';
    END IF;
END $$

DROP TRIGGER IF EXISTS `bu_user_profiling_entries_verify_only` $$
CREATE TRIGGER `bu_user_profiling_entries_verify_only`
BEFORE UPDATE ON `user_profiling_entries`
FOR EACH ROW
BEGIN
    IF NEW.`entry_json` IS NOT NULL AND OLD.`entry_json` IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Payload profil tidak boleh ditambahkan ke catatan verifikasi.';
    END IF;
END $$

DELIMITER ;
