<?php
/**
 * Sumber data Profil untuk delapan target Progressive Profiling V2.
 * Membaca dan menulis tabel profile_v2_records setelah skema V2 tersedia.
 * Tidak membuat tabel dan tidak menyalin data pengguna lama.
 */
declare(strict_types=1);

require_once __DIR__ . '/profile-v2-education-rules.php';

function gig_profile_v2_months(): array
{
    return ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
}

function gig_profile_v2_marital_options(): array
{
    return ['Kawin', 'Belum Kawin', 'Cerai Hidup', 'Cerai Mati'];
}

function gig_profile_v2_language_levels(): array
{
    return [
        'Tingkat Dasar',
        'Tingkat Menengah',
        'Tingkat Profesional',
        'Tingkat Profesional Mahir',
        'Tingkat Fasih atau Bahasa Ahli',
    ];
}

/** Daftar bahasa untuk formulir Bahasa (Profil & Pop-up Progressive Profiling). */
function gig_profile_v2_language_options(): array
{
    return [
        'العربية (Bahasa Arab)',
        'Čeština (Bahasa Ceko)',
        'Dansk (Bahasa Denmark)',
        'Deutsch (Bahasa Jerman)',
        'English (Bahasa Inggris)',
        'Español (Bahasa Spanyol)',
        'Français (Bahasa Prancis)',
        'हिंदी (Bahasa Hindi)',
        'Bahasa Indonesia',
        'Italiano (Bahasa Italia)',
        '日本語 (Bahasa Jepang)',
        '한국어 (Bahasa Korea)',
        'Bahasa Malaysia',
        'Nederlands (Bahasa Belanda)',
        'Norsk (Bahasa Norwegia)',
        'Polski (Bahasa Polandia)',
        'Português (Bahasa Portugis)',
        'Română (Bahasa Romania)',
        'Русский (Bahasa Rusia)',
        'Svenska (Bahasa Swedia)',
        'ภาษาไทย (Bahasa Thailand)',
        'Tagalog (Bahasa Tagalog)',
        'Türkçe (Bahasa Turki)',
        '简体中文 (Mandarin Sederhana)',
        '正體中文 (Mandarin Tradisional)',
    ];
}

/** Label tersimpan lama => label kanonik (hanya untuk tampilan/form; tidak mengubah DB). */
function gig_profile_v2_language_level_legacy_aliases(): array
{
    return [
        'Tingkat Pemula' => 'Tingkat Dasar',
        'Tingkat Menengah - Mahir (Professional Working Proficiency)' => 'Tingkat Profesional Mahir',
        'Tingkat Pemula (HSK 1-2)' => 'Tingkat Dasar',
        'Tingkat Menengah (HSK 3-4)' => 'Tingkat Menengah',
        'Tingkat Fasih (HSK 5-6)' => 'Tingkat Fasih atau Bahasa Ahli',
    ];
}

function gig_profile_v2_language_level_display(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    if (in_array($raw, gig_profile_v2_language_levels(), true)) {
        return $raw;
    }
    return gig_profile_v2_language_level_legacy_aliases()[$raw] ?? $raw;
}

function gig_profile_v2_language_level_form_value(string $raw): string
{
    $display = gig_profile_v2_language_level_display($raw);
    return in_array($display, gig_profile_v2_language_levels(), true) ? $display : trim($raw);
}

function gig_profile_v2_language_level_allowed_in_record(string $raw): bool
{
    $raw = trim($raw);
    if ($raw === '') {
        return false;
    }
    if (in_array($raw, gig_profile_v2_language_levels(), true)) {
        return true;
    }
    return array_key_exists($raw, gig_profile_v2_language_level_legacy_aliases());
}

function gig_profile_v2_education_levels(): array
{
    return [
        'Tidak Tamat SD/Tidak Sekolah', 'SD atau Sederajat', 'SMP atau Sederajat', 'SMK',
        'SMA atau Sederajat', 'D1', 'D3', 'D4', 'D2', 'S1', 'Profesi', 'S2', 'S3',
    ];
}

function gig_profile_v2_work_types(): array
{
    return [
        'Magang Sekolah / Internship', 'Magang Kerja', 'Penuh Waktu / Full-time',
        'Paruh Waktu / Part-time', 'Kontrak / Contract', 'Pekerja Lepas / Freelance',
        'Jarak Jauh / Remote',
    ];
}

function gig_profile_v2_kejuruan(): array
{
    return [
        'Teknologi Informasi dan Komunikasi' => [
            'Desain Grafis & Multimedia', 'Pengembangan Web & Aplikasi',
            'Desain Antarmuka (UI/UX)', 'Analisis Data & Database',
        ],
        'Bisnis dan Manajemen' => [
            'Administrasi Perkantoran', 'Pemasaran Digital',
            'Akuntansi & Keuangan', 'Manajemen Sumber Daya Manusia',
        ],
        'Teknik Manufaktur & Otomasi' => ['Operator Mesin CNC', 'Teknik Pengelasan', 'Otomasi Industri'],
        'Pariwisata & Perhotelan' => ['Tata Boga', 'Front Office & Layanan Pelanggan'],
    ];
}

function gig_profile_v2_targets(): array
{
    return [
        'marital_status', 'certification', 'achievement', 'language',
        'education', 'training', 'work_experience', 'skills',
    ];
}

function gig_profile_v2_ready(?PDO $pdo): bool
{
    if ($pdo === null) {
        return false;
    }
    try {
        $stmt = $pdo->query("SHOW TABLES LIKE 'profile_v2_records'");
        return $stmt !== false && $stmt->fetchColumn() !== false;
    } catch (Throwable $e) {
        return false;
    }
}

/**
 * Membuat tabel profile_v2_records bila belum ada (setara migrasi 2026-12-14, tanpa memindahkan data).
 * Aman dipanggil berulang; tidak mengubah baris yang sudah ada.
 */
function gig_profile_v2_ensure_schema(?PDO $pdo = null): void
{
    $pdo = $pdo ?? gig_db();
    if ($pdo === null) {
        return;
    }

    static $ensured = false;
    if ($ensured && gig_profile_v2_ready($pdo)) {
        return;
    }

    if (gig_profile_v2_ready($pdo)) {
        $ensured = true;
        gig_profile_v2_ensure_marital_triggers($pdo);
        return;
    }

    try {
        $pdo->exec("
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
                        OR `document_path` REGEXP '^uploads/profile-v2/[0-9]+/[0-9]+-[a-f0-9]+\\\\.(pdf|jpg|png)$'
                    )
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
        gig_profile_v2_ensure_marital_triggers($pdo);
        if (gig_profile_v2_ready($pdo)) {
            $ensured = true;
        }
    } catch (Throwable $e) {
        // Biarkan gig_profile_v2_ready() false bila skema tidak bisa dibuat (mis. hak DB terbatas).
    }
}

function gig_profile_v2_ensure_marital_triggers(PDO $pdo): void
{
    static $triggersEnsured = false;
    if ($triggersEnsured || !gig_profile_v2_ready($pdo)) {
        return;
    }

    try {
        $pdo->exec('DROP TRIGGER IF EXISTS `bi_profile_v2_one_marital`');
        $pdo->exec("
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
            END
        ");
        $pdo->exec('DROP TRIGGER IF EXISTS `bu_profile_v2_one_marital`');
        $pdo->exec("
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
            END
        ");
        $triggersEnsured = true;
    } catch (Throwable $e) {
        // Trigger opsional untuk konsistensi; penyimpanan tetap berjalan tanpa trigger.
    }
}

function gig_profile_v2_empty(): array
{
    return [
        'ready' => false,
        'marital_status' => '',
        'skills' => [],
        'languages' => [],
        'educations' => [],
        'trainings' => [],
        'certifications' => [],
        'achievements' => [],
        'experiences' => [],
    ];
}

function gig_profile_v2_row_public(array $row): array
{
    $row['id'] = (int)($row['id'] ?? 0);
    $row['target_key'] = (string)($row['target_key'] ?? '');
    $row['is_current'] = (int)($row['is_current'] ?? 0) === 1;
    if ((string)($row['target_key'] ?? '') === 'certification') {
        $row['has_expiry'] = gig_profile_v2_cert_expiry_complete($row);
    } else {
        $row['has_expiry'] = (int)($row['has_expiry'] ?? 0) === 1;
    }
    return $row;
}

function gig_profile_v2_prune_incomplete_certifications(PDO $pdo, int $userId): void
{
    if ($userId <= 0 || !gig_profile_v2_ready($pdo)) {
        return;
    }
    try {
        $stmt = $pdo->prepare("
            SELECT `id`, `document_path`
            FROM `profile_v2_records`
            WHERE `user_id` = :uid
              AND `target_key` = 'certification'
              AND TRIM(COALESCE(`program_name`, '')) <> ''
              AND TRIM(COALESCE(`issuer_name`, '')) = ''
              AND TRIM(COALESCE(`issue_month`, '')) = ''
              AND TRIM(COALESCE(`issue_year`, '')) = ''
        ");
        $stmt->execute([':uid' => $userId]);
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $id = (int)($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }
            $path = isset($row['document_path']) ? (string)$row['document_path'] : '';
            $del = $pdo->prepare('DELETE FROM `profile_v2_records` WHERE `id` = :id AND `user_id` = :uid');
            $del->execute([':id' => $id, ':uid' => $userId]);
            if ($path !== '') {
                gig_profile_v2_unlink($path);
            }
        }
    } catch (Throwable $e) {
        return;
    }
}

function gig_profile_v2_load(?PDO $pdo, int $userId, ?array $legacyUser): array
{
    $empty = gig_profile_v2_empty();
    if ($pdo === null || $userId <= 0) {
        $view = gig_profile_v2_legacy_view($legacyUser);
        $view['ready'] = false;
        return $view;
    }
    if (!gig_profile_v2_ready($pdo)) {
        $view = gig_profile_v2_legacy_view($legacyUser);
        $view['ready'] = false;
        return $view;
    }

    $view = $empty;
    $view['ready'] = true;
    gig_profile_v2_prune_incomplete_certifications($pdo, $userId);
    $stmt = $pdo->prepare('SELECT * FROM `profile_v2_records` WHERE `user_id` = :uid ORDER BY `id` ASC');
    $stmt->execute([':uid' => $userId]);
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $row = gig_profile_v2_row_public($row);
        switch ($row['target_key']) {
            case 'marital_status':
                $view['marital_status'] = (string)($row['marital_value'] ?? '');
                $view['marital_id'] = $row['id'];
                break;
            case 'skills':
                $view['skills'][] = $row;
                break;
            case 'language':
                $view['languages'][] = $row;
                break;
            case 'education':
                $view['educations'][] = $row;
                break;
            case 'training':
                $view['trainings'][] = $row;
                break;
            case 'certification':
                $view['certifications'][] = $row;
                break;
            case 'achievement':
                $view['achievements'][] = $row;
                break;
            case 'work_experience':
                $view['experiences'][] = $row;
                break;
        }
    }
    return gig_profile_v2_merge_legacy($view, $legacyUser);
}

function gig_profile_v2_normalize_text(string $value): string
{
    $value = mb_strtolower(trim($value));
    return (string)preg_replace('/\s+/u', ' ', $value);
}

function gig_profile_v2_history_identity(string $target, array $row): string
{
    $part = static function (string $key) use ($row): string {
        return gig_profile_v2_normalize_text((string)($row[$key] ?? ''));
    };
    $identity = match ($target) {
        'education' => $part('school_name') . '|' . $part('edu_level') . '|' . $part('major_name'),
        'training' => $part('program_name') . '|' . $part('issuer_name'),
        'work_experience' => $part('job_title') . '|' . $part('company_name'),
        'language' => $part('language_name'),
        'certification' => $part('program_name') . '|' . $part('issuer_name'),
        'achievement' => $part('title_name') . '|' . $part('issuer_name'),
        default => '',
    };
    return trim($identity, '|') === '' ? '' : $identity;
}

function gig_profile_v2_merge_legacy(array $view, ?array $user): array
{
    $legacy = gig_profile_v2_legacy_view($user);
    if ($view['marital_status'] === '' && $legacy['marital_status'] !== '') {
        $view['marital_status'] = $legacy['marital_status'];
        if (!empty($legacy['marital_unmapped'])) {
            $view['marital_unmapped'] = true;
        }
    }
    if (empty($view['skills']) && !empty($legacy['skills'])) {
        $view['skills'] = $legacy['skills'];
    }
    $histories = [
        'languages' => 'language',
        'certifications' => 'certification',
        'achievements' => 'achievement',
        'educations' => 'education',
        'trainings' => 'training',
        'experiences' => 'work_experience',
    ];
    foreach ($histories as $key => $target) {
        $current = is_array($view[$key] ?? null) ? $view[$key] : [];
        $known = [];
        foreach ($current as $row) {
            if (!is_array($row)) {
                continue;
            }
            $identity = gig_profile_v2_history_identity($target, $row);
            if ($identity !== '') {
                $known[$identity] = true;
            }
        }
        foreach ($legacy[$key] ?? [] as $row) {
            if (!is_array($row)) {
                continue;
            }
            if ($target === 'certification' && gig_profile_v2_text($row, 'issuer_name') === '') {
                continue;
            }
            $identity = gig_profile_v2_history_identity($target, $row);
            if ($identity !== '' && isset($known[$identity])) {
                continue;
            }
            $current[] = $row;
            if ($identity !== '') {
                $known[$identity] = true;
            }
        }
        $view[$key] = $current;
    }
    return $view;
}

function gig_profile_v2_align_language_level(string $raw): array
{
    $raw = trim($raw);
    if ($raw === '') {
        return ['level' => '', 'adjusted' => false, 'unmapped' => false];
    }
    if (in_array($raw, gig_profile_v2_language_levels(), true)) {
        return ['level' => $raw, 'adjusted' => false, 'unmapped' => false];
    }
    $aliases = gig_profile_v2_language_level_legacy_aliases();
    if (isset($aliases[$raw])) {
        return ['level' => $aliases[$raw], 'adjusted' => true, 'unmapped' => false];
    }
    return ['level' => $raw, 'adjusted' => false, 'unmapped' => true];
}

function gig_profile_v2_align_education_level(string $raw): ?string
{
    $raw = trim($raw);
    if ($raw === '') {
        return null;
    }
    if (in_array($raw, gig_profile_v2_education_levels(), true)) {
        return $raw;
    }
    if ($raw === 'D4 / S1 Terapan') {
        return 'D4';
    }
    foreach (gig_profile_v2_education_levels() as $level) {
        if (strcasecmp($raw, $level) === 0) {
            return $level;
        }
        if (str_starts_with($raw, $level . ' ') || str_starts_with($raw, $level . '-')) {
            return $level;
        }
    }
    return null;
}

function gig_profile_v2_align_month(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '') {
        return '';
    }
    foreach (gig_profile_v2_months() as $month) {
        if (strcasecmp($raw, $month) === 0) {
            return $month;
        }
    }
    $aliases = [
        'jan' => 'Januari', 'january' => 'Januari', '1' => 'Januari', '01' => 'Januari',
        'feb' => 'Februari', 'february' => 'Februari', '2' => 'Februari', '02' => 'Februari',
        'mar' => 'Maret', 'march' => 'Maret', '3' => 'Maret', '03' => 'Maret',
        'apr' => 'April', '4' => 'April', '04' => 'April',
        'mei' => 'Mei', 'may' => 'Mei', '5' => 'Mei', '05' => 'Mei',
        'jun' => 'Juni', 'june' => 'Juni', '6' => 'Juni', '06' => 'Juni',
        'jul' => 'Juli', 'july' => 'Juli', '7' => 'Juli', '07' => 'Juli',
        'agu' => 'Agustus', 'ags' => 'Agustus', 'agt' => 'Agustus', 'august' => 'Agustus', '8' => 'Agustus', '08' => 'Agustus',
        'sep' => 'September', 'sept' => 'September', '9' => 'September', '09' => 'September',
        'okt' => 'Oktober', 'oct' => 'Oktober', 'october' => 'Oktober', '10' => 'Oktober',
        'nov' => 'November', '11' => 'November',
        'des' => 'Desember', 'dec' => 'Desember', 'december' => 'Desember', '12' => 'Desember',
    ];
    return $aliases[mb_strtolower($raw)] ?? $raw;
}

function gig_profile_v2_align_year(string $raw): string
{
    $raw = trim($raw);
    if (preg_match('/^\d{4}$/', $raw)) {
        return $raw;
    }
    $trimmed = trim($raw, " \t.");
    if (preg_match('/^(\d{4})$/', $trimmed, $match)) {
        return $match[1];
    }
    return $raw;
}

function gig_profile_v2_align_work_type(string $raw): string
{
    $raw = trim($raw);
    if ($raw === '' || in_array($raw, gig_profile_v2_work_types(), true)) {
        return $raw;
    }
    $aliases = [
        'penuh waktu' => 'Penuh Waktu / Full-time',
        'penuh waktu / full-time' => 'Penuh Waktu / Full-time',
        'full-time' => 'Penuh Waktu / Full-time',
        'full time' => 'Penuh Waktu / Full-time',
        'fulltime' => 'Penuh Waktu / Full-time',
        'paruh waktu' => 'Paruh Waktu / Part-time',
        'paruh waktu / part-time' => 'Paruh Waktu / Part-time',
        'part-time' => 'Paruh Waktu / Part-time',
        'part time' => 'Paruh Waktu / Part-time',
        'parttime' => 'Paruh Waktu / Part-time',
        'kontrak' => 'Kontrak / Contract',
        'kontrak / contract' => 'Kontrak / Contract',
        'contract' => 'Kontrak / Contract',
        'pekerja lepas' => 'Pekerja Lepas / Freelance',
        'pekerja lepas / freelance' => 'Pekerja Lepas / Freelance',
        'freelance' => 'Pekerja Lepas / Freelance',
        'jarak jauh' => 'Jarak Jauh / Remote',
        'jarak jauh / remote' => 'Jarak Jauh / Remote',
        'remote' => 'Jarak Jauh / Remote',
        'magang sekolah / internship' => 'Magang Sekolah / Internship',
        'magang kerja' => 'Magang Kerja',
    ];
    return $aliases[gig_profile_v2_normalize_text($raw)] ?? $raw;
}

function gig_profile_v2_normalize_mapped_value(string $column, string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if ($column === 'edu_level') {
        return gig_profile_v2_align_education_level($value) ?? $value;
    }
    if (in_array($column, ['start_month', 'end_month', 'issue_month', 'expiry_month'], true)) {
        return gig_profile_v2_align_month($value);
    }
    if (in_array($column, ['start_year', 'end_year', 'issue_year', 'expiry_year'], true)) {
        return gig_profile_v2_align_year($value);
    }
    if ($column === 'work_type') {
        return gig_profile_v2_align_work_type($value);
    }
    return $value;
}

/** Kolom `users` yang menjadi fallback legacy per target V2. @return list<string> */
function gig_profile_v2_legacy_user_columns_for_target(string $target): array
{
    return match ($target) {
        'marital_status' => ['marital_status'],
        'skills' => ['skills_text'],
        'language' => ['english_level', 'mandarin_level'],
        'education' => ['highest_education'],
        'training' => ['training_name'],
        'certification' => ['certification_name'],
        'achievement' => ['achievement_name'],
        'work_experience' => ['work_experience'],
        default => [],
    };
}

function gig_profile_v2_legacy_view(?array $user): array
{
    $view = gig_profile_v2_empty();
    if ($user === null) {
        return $view;
    }
    $marital = trim((string)($user['marital_status'] ?? ''));
    $view['marital_status'] = $marital;
    if ($marital !== '' && !in_array($marital, gig_profile_v2_marital_options(), true)) {
        $view['marital_unmapped'] = true;
    }

    $skills = array_values(array_filter(array_map('trim', explode(',', (string)($user['skills_text'] ?? ''))), static fn($s) => $s !== ''));
    foreach ($skills as $i => $name) {
        $view['skills'][] = ['id' => 0, 'target_key' => 'skills', 'skill_name' => $name, 'legacy_key' => 'skill-' . $i];
    }

    $eng = gig_profile_v2_align_language_level((string)($user['english_level'] ?? ''));
    if ($eng['level'] !== '') {
        $view['languages'][] = [
            'id' => 0,
            'target_key' => 'language',
            'language_name' => 'English (Bahasa Inggris)',
            'language_level' => $eng['level'],
            'level_adjusted' => $eng['adjusted'],
            'level_unmapped' => $eng['unmapped'],
            'legacy_key' => 'en',
        ];
    }
    $man = gig_profile_v2_align_language_level((string)($user['mandarin_level'] ?? ''));
    if ($man['level'] !== '') {
        $view['languages'][] = [
            'id' => 0,
            'target_key' => 'language',
            'language_name' => 'Mandarin (Bahasa Mandarin)',
            'language_level' => $man['level'],
            'level_adjusted' => $man['adjusted'],
            'level_unmapped' => $man['unmapped'],
            'legacy_key' => 'zh',
        ];
    }

    $edu = trim((string)($user['highest_education'] ?? ''));
    if ($edu === 'D4 / S1 Terapan') {
        $view['educations'][] = [
            'id' => 0,
            'target_key' => 'education',
            'edu_level' => 'D4',
            'major_name' => '',
            'school_name' => '',
            'level_adjusted' => true,
            'legacy_key' => 'edu',
        ];
    } elseif ($edu !== '') {
        $parts = array_map('trim', explode('-', $edu));
        $level = gig_profile_v2_align_education_level($parts[0] ?? '');
        if ($level === null) {
            $level = gig_profile_v2_align_education_level($edu);
        }
        $major = '';
        $school = $edu;
        if ($level !== null) {
            $rest = trim((string)preg_replace('/^' . preg_quote($level, '/') . '\s*-\s*/', '', $edu));
            $chunks = array_values(array_filter(array_map('trim', explode('-', $rest)), static fn($part) => $part !== ''));
            if (count($chunks) >= 2) {
                $school = (string)array_pop($chunks);
                $major = implode(' - ', $chunks);
            } elseif (count($chunks) === 1) {
                $school = $chunks[0];
            } else {
                $school = '';
            }
        }
        $view['educations'][] = [
            'id' => 0,
            'target_key' => 'education',
            'edu_level' => $level ?? '',
            'major_name' => $major,
            'school_name' => $school,
            'level_unmapped' => $level === null,
            'legacy_key' => 'edu',
        ];
    }

    $training = trim((string)($user['training_name'] ?? ''));
    if ($training !== '') {
        $parts = array_map('trim', explode('-', $training, 2));
        $view['trainings'][] = [
            'id' => 0,
            'target_key' => 'training',
            'program_name' => $parts[0] ?? $training,
            'issuer_name' => $parts[1] ?? '',
            'legacy_key' => 'trn',
        ];
    }

    $cert = trim((string)($user['certification_name'] ?? ''));
    if ($cert !== '') {
        $parts = array_map('trim', explode('-', $cert, 2));
        $certProgram = $parts[0] ?? $cert;
        $certIssuer = $parts[1] ?? '';
        if ($certProgram !== '' && $certIssuer !== '') {
            $view['certifications'][] = [
                'id' => 0,
                'target_key' => 'certification',
                'program_name' => $certProgram,
                'issuer_name' => $certIssuer,
                'legacy_key' => 'cert',
            ];
        }
    }

    $ach = trim((string)($user['achievement_name'] ?? ''));
    if ($ach !== '') {
        $parts = array_map('trim', explode('-', $ach, 2));
        $view['achievements'][] = [
            'id' => 0,
            'target_key' => 'achievement',
            'title_name' => $parts[0] ?? $ach,
            'issuer_name' => $parts[1] ?? '',
            'legacy_key' => 'ach',
        ];
    }

    $exp = trim((string)($user['work_experience'] ?? ''));
    if ($exp !== '') {
        $parts = array_map('trim', explode('-', $exp, 2));
        $view['experiences'][] = [
            'id' => 0,
            'target_key' => 'work_experience',
            'job_title' => $parts[0] ?? $exp,
            'company_name' => $parts[1] ?? '',
            'legacy_key' => 'exp',
        ];
    }

    return $view;
}

function gig_profile_v2_text(array $input, string $key): string
{
    return trim((string)($input[$key] ?? ''));
}

function gig_profile_v2_cert_expiry_touched(array $input): bool
{
    return gig_profile_v2_text($input, 'expiry_month') !== ''
        || gig_profile_v2_text($input, 'expiry_year') !== '';
}

function gig_profile_v2_cert_expiry_complete(array $input): bool
{
    return gig_profile_v2_text($input, 'expiry_month') !== ''
        && gig_profile_v2_text($input, 'expiry_year') !== '';
}

function gig_profile_v2_validate(string $target, array $input, array $file): ?string
{
    $months = gig_profile_v2_months();
    $monthOk = static function (string $value) use ($months): bool {
        return $value === '' || in_array($value, $months, true);
    };
    $yearOk = static function (string $value, bool $required): bool {
        if ($value === '') {
            return !$required;
        }
        return (bool)preg_match('/^\d{4}$/', $value);
    };

    $tooLong = gig_profile_v2_too_long($input);
    if ($tooLong !== null) {
        return $tooLong;
    }
    $acceptsFile = in_array($target, ['education', 'work_experience', 'training', 'certification', 'achievement'], true);
    if (!$acceptsFile && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        return 'Target ini tidak menerima dokumen.';
    }

    if ($target === 'marital_status') {
        $value = gig_profile_v2_text($input, 'marital_value');
        return in_array($value, gig_profile_v2_marital_options(), true)
            ? null
            : 'Silakan pilih status perkawinan terlebih dahulu.';
    }
    if ($target === 'skills') {
        return gig_profile_v2_text($input, 'skill_name') !== ''
            ? null
            : 'Tambahkan minimal satu keahlian sebelum menyimpan.';
    }
    if ($target === 'language') {
        if (gig_profile_v2_text($input, 'language_name') === '') {
            return 'Silakan pilih bahasa terlebih dahulu.';
        }
        if (!gig_profile_v2_language_level_allowed_in_record(gig_profile_v2_text($input, 'language_level'))) {
            return 'Silakan pilih tingkat kemahiran bahasa.';
        }
        return null;
    }

    if ($target === 'education') {
        gig_profile_v2_education_sanitize_input($input);
    }
    $gpa = gig_profile_v2_text($input, 'gpa');
    if ($target === 'education') {
        $gpaErr = gig_profile_v2_education_validate_gpa($gpa, gig_profile_v2_education_field_rules(gig_profile_v2_text($input, 'edu_level')));
        if ($gpaErr !== null) {
            return $gpaErr;
        }
    }
    $score = gig_profile_v2_text($input, 'score_value');
    if ($target === 'certification' && $score !== '') {
        $normalizedScore = str_replace(',', '.', $score);
        if (!is_numeric($normalizedScore) || (float)$normalizedScore < 0) {
            return 'Nilai sertifikasi harus berupa angka desimal yang valid.';
        }
    }

    if ($target === 'education') {
        $eduLevel = gig_profile_v2_text($input, 'edu_level');
        if (!in_array($eduLevel, gig_profile_v2_education_levels(), true)) {
            return 'Tingkat pendidikan wajib dipilih.';
        }
        $eduRules = gig_profile_v2_education_field_rules($eduLevel);
        if ($eduRules['school_required'] && gig_profile_v2_text($input, 'school_name') === '') {
            return 'Nama sekolah atau universitas wajib diisi.';
        }
        if ($eduRules['show_major'] && $eduRules['major_required'] && gig_profile_v2_text($input, 'major_name') === '') {
            return 'Bidang studi wajib diisi.';
        }
        $start = gig_profile_v2_text($input, 'start_year');
        $end = gig_profile_v2_text($input, 'end_year');
        if (!$yearOk($start, $eduRules['start_year_required'])) {
            return $eduRules['start_year_required']
                ? 'Tahun mulai wajib diisi (4 digit).'
                : 'Tahun mulai harus 4 digit jika diisi.';
        }
        if (!$yearOk($end, $eduRules['end_year_required'])) {
            return $eduRules['end_year_required']
                ? 'Tahun selesai atau perkiraan wajib diisi (4 digit).'
                : 'Tahun selesai harus 4 digit jika diisi.';
        }
        if ($start !== '' && $end !== '' && (int)$end < (int)$start) {
            return 'Tahun selesai tidak boleh lebih kecil dari tahun mulai.';
        }
        $locBits = ['province', 'city', 'district', 'village', 'country', 'foreign_city'];
        $anyLocation = false;
        foreach ($locBits as $bit) {
            if (gig_profile_v2_text($input, $bit) !== '') {
                $anyLocation = true;
                break;
            }
        }
        if ($anyLocation) {
            $err = gig_profile_v2_validate_location($input, true);
            if ($err !== null) {
                return $err;
            }
        }
    }

    if ($target === 'work_experience') {
        if (gig_profile_v2_text($input, 'job_title') === '') {
            return 'Nama pekerjaan/jabatan wajib diisi.';
        }
        if (gig_profile_v2_text($input, 'company_name') === '') {
            return 'Nama perusahaan wajib diisi.';
        }
        if (!in_array(gig_profile_v2_text($input, 'work_type'), gig_profile_v2_work_types(), true)) {
            return 'Tipe pekerjaan wajib dipilih.';
        }
        $err = gig_profile_v2_validate_location($input, true);
        if ($err !== null) {
            return $err;
        }
        if (!in_array(gig_profile_v2_text($input, 'start_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'start_year'), true)) {
            return 'Tanggal mulai (bulan dan tahun) wajib diisi.';
        }
        $current = !empty($input['is_current']);
        if (!$current && (!in_array(gig_profile_v2_text($input, 'end_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'end_year'), true))) {
            return 'Tanggal berakhir wajib diisi kecuali Anda masih bekerja.';
        }
        if (!$current) {
            $order = gig_profile_v2_period_order($input, 'start_month', 'start_year', 'end_month', 'end_year');
            if ($order !== null) {
                return $order;
            }
        }
    }

    if ($target === 'training') {
        if (gig_profile_v2_text($input, 'issuer_name') === '') {
            return 'Lembaga pelatihan wajib diisi.';
        }
        if (gig_profile_v2_text($input, 'program_name') === '') {
            return 'Program pelatihan wajib diisi.';
        }
        $map = gig_profile_v2_kejuruan();
        $kej = gig_profile_v2_text($input, 'kejuruan');
        $sub = gig_profile_v2_text($input, 'sub_kejuruan');
        if (!isset($map[$kej])) {
            return 'Kejuruan wajib dipilih.';
        }
        if (!in_array($sub, $map[$kej], true)) {
            return 'Sub Kejuruan wajib dipilih.';
        }
        $err = gig_profile_v2_validate_location($input, true);
        if ($err !== null) {
            return $err;
        }
        if (!in_array(gig_profile_v2_text($input, 'start_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'start_year'), true)) {
            return 'Tanggal mulai (bulan dan tahun) wajib diisi.';
        }
        if (!in_array(gig_profile_v2_text($input, 'end_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'end_year'), true)) {
            return 'Tanggal berakhir (bulan dan tahun) wajib diisi.';
        }
        $order = gig_profile_v2_period_order($input, 'start_month', 'start_year', 'end_month', 'end_year');
        if ($order !== null) {
            return $order;
        }
    }

    if ($target === 'certification') {
        if (gig_profile_v2_text($input, 'program_name') === '') {
            return 'Program sertifikasi wajib diisi.';
        }
        if (gig_profile_v2_text($input, 'issuer_name') === '') {
            return 'Lembaga sertifikasi wajib diisi.';
        }
        if (!in_array(gig_profile_v2_text($input, 'issue_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'issue_year'), true)) {
            return 'Tanggal dikeluarkan (bulan dan tahun) wajib diisi.';
        }
        if (gig_profile_v2_cert_expiry_touched($input) && !gig_profile_v2_cert_expiry_complete($input)) {
            return 'Jika diisi, tanggal berakhir (bulan dan tahun) harus lengkap.';
        }
        if (gig_profile_v2_cert_expiry_complete($input)) {
            if (!in_array(gig_profile_v2_text($input, 'expiry_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'expiry_year'), true)) {
                return 'Tanggal berakhir (bulan dan tahun) tidak valid.';
            }
            $order = gig_profile_v2_period_order($input, 'issue_month', 'issue_year', 'expiry_month', 'expiry_year');
            if ($order !== null) {
                return 'Tanggal berakhir tidak boleh lebih kecil dari tanggal dikeluarkan.';
            }
        }
    }

    if ($target === 'achievement') {
        if (gig_profile_v2_text($input, 'title_name') === '') {
            return 'Nama pencapaian wajib diisi.';
        }
        if (gig_profile_v2_text($input, 'issuer_name') === '') {
            return 'Penerbit/Penyelenggara wajib diisi.';
        }
        if (!in_array(gig_profile_v2_text($input, 'issue_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'issue_year'), true)) {
            return 'Tanggal pencapaian (bulan dan tahun) wajib diisi.';
        }
    }

    if (!$monthOk(gig_profile_v2_text($input, 'start_month')) || !$monthOk(gig_profile_v2_text($input, 'end_month')) || !$monthOk(gig_profile_v2_text($input, 'issue_month')) || !$monthOk(gig_profile_v2_text($input, 'expiry_month'))) {
        return 'Bulan yang dipilih tidak valid.';
    }

    return gig_profile_v2_validate_file($target, $file);
}

function gig_profile_v2_validate_location(array $input, bool $required): ?string
{
    if (!$required && gig_profile_v2_text($input, 'location_type') === '' && gig_profile_v2_text($input, 'province') === '' && gig_profile_v2_text($input, 'country') === '') {
        return null;
    }
    $type = gig_profile_v2_resolve_location_type($input);
    if ($type === '') {
        $type = gig_profile_v2_text($input, 'location_type') !== ''
            ? gig_profile_v2_text($input, 'location_type')
            : 'Dalam Negeri';
    }
    if ($type === 'Luar Negeri') {
        if (gig_profile_v2_text($input, 'country') === '') {
            return 'Silakan pilih lokasi negara.';
        }
        return null;
    }
    if (gig_profile_v2_text($input, 'province') === '' || gig_profile_v2_text($input, 'city') === '') {
        return 'Silakan lengkapi minimal Provinsi dan Kab/Kota.';
    }
    return null;
}

function gig_profile_v2_too_long(array $input): ?string
{
    $limits = [
        'marital_value' => 40,
        'skill_name' => 120,
        'language_name' => 120,
        'language_level' => 120,
        'title_name' => 255,
        'program_name' => 255,
        'issuer_name' => 255,
        'job_title' => 255,
        'company_name' => 255,
        'work_type' => 80,
        'edu_level' => 120,
        'school_name' => 255,
        'major_name' => 255,
        'gpa' => 10,
        'score_value' => 20,
        'kejuruan' => 150,
        'sub_kejuruan' => 150,
        'province' => 120,
        'city' => 120,
        'district' => 120,
        'village' => 120,
        'country' => 120,
        'foreign_city' => 120,
        'description' => 4000,
        'activities' => 4000,
    ];
    foreach ($limits as $key => $max) {
        if (mb_strlen(gig_profile_v2_text($input, $key)) > $max) {
            return 'Salah satu isian melebihi panjang yang diizinkan.';
        }
    }
    return null;
}

function gig_profile_v2_period_order(array $input, string $startMonth, string $startYear, string $endMonth, string $endYear): ?string
{
    $months = gig_profile_v2_months();
    $startIndex = array_search(gig_profile_v2_text($input, $startMonth), $months, true);
    $endIndex = array_search(gig_profile_v2_text($input, $endMonth), $months, true);
    $start = (int)gig_profile_v2_text($input, $startYear);
    $end = (int)gig_profile_v2_text($input, $endYear);
    if ($startIndex === false || $endIndex === false || $start === 0 || $end === 0) {
        return null;
    }
    if ($end < $start || ($end === $start && $endIndex < $startIndex)) {
        return 'Tanggal berakhir tidak boleh lebih kecil dari tanggal mulai.';
    }
    return null;
}

function gig_profile_v2_validate_file(string $target, array $file): ?string
{
    $acceptsFile = in_array($target, ['education', 'work_experience', 'training', 'certification', 'achievement'], true);
    if (!$acceptsFile && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
        return 'Target ini tidak menerima dokumen.';
    }
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return 'Dokumen gagal diunggah. Coba lagi.';
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 5 * 1024 * 1024) {
        return 'Ukuran dokumen maksimal 5 MB.';
    }
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = (string)finfo_file($finfo, (string)$file['tmp_name']);
            finfo_close($finfo);
        }
    }
    $allowed = $target === 'achievement'
        ? ['application/pdf']
        : ['application/pdf', 'image/jpeg', 'image/png'];
    if (!in_array($mime, $allowed, true)) {
        return $target === 'achievement'
            ? 'Dokumen pencapaian hanya menerima PDF.'
            : 'Dokumen harus berformat JPG, JPEG, PNG, atau PDF.';
    }
    return null;
}

/** Negara tujuan luar negeri — selaras daftar preview SIAPKerja di Progressive Profiling. @return list<string> */
function gig_profile_v2_foreign_countries(): array
{
    return [
        'Singapura',
        'Malaysia',
        'Jepang',
        'Australia',
        'Korea Selatan',
        'China',
        'Thailand',
        'Vietnam',
        'Amerika Serikat',
        'Inggris',
        'Uni Emirat Arab',
        'Hong Kong',
        'Filipina',
        'India',
        'Jerman',
    ];
}

function gig_profile_v2_resolve_location_type(array $row): string
{
    $type = trim((string)($row['location_type'] ?? ''));
    if ($type === 'Luar Negeri' || $type === 'Dalam Negeri') {
        return $type;
    }
    $country = trim((string)($row['country'] ?? ''));
    $province = trim((string)($row['province'] ?? ''));
    $city = trim((string)($row['city'] ?? ''));
    if ($country !== '' && $province === '') {
        return 'Luar Negeri';
    }
    if ($province !== '' || $city !== '') {
        return 'Dalam Negeri';
    }
    return '';
}

/** @param array<string, mixed> $data */
function gig_profile_v2_sanitize_location_fields(array $data): array
{
    $type = trim((string)($data['location_type'] ?? ''));
    if ($type === 'Luar Negeri') {
        $data['province'] = null;
        $data['city'] = null;
        $data['district'] = null;
        $data['village'] = null;
    } elseif ($type === 'Dalam Negeri') {
        $data['country'] = null;
        $data['foreign_city'] = null;
    }
    return $data;
}

function gig_profile_v2_location_display(array $input): string
{
    if (gig_profile_v2_resolve_location_type($input) === 'Luar Negeri') {
        $city = gig_profile_v2_text($input, 'foreign_city');
        $country = gig_profile_v2_text($input, 'country');
        if ($city !== '') {
            return trim($city . ', ' . $country, ', ');
        }
        return $country;
    }
    $parts = array_filter([
        gig_profile_v2_text($input, 'village'),
        gig_profile_v2_text($input, 'district'),
        gig_profile_v2_text($input, 'city'),
        gig_profile_v2_text($input, 'province'),
    ], static fn($part) => $part !== '');
    return implode(', ', $parts);
}

function gig_profile_v2_bind(string $target, array $input, ?array $existingDoc): array
{
    if ($target === 'education') {
        gig_profile_v2_education_sanitize_input($input);
    }
    if (gig_profile_v2_text($input, 'location_type') === '') {
        $resolved = gig_profile_v2_resolve_location_type($input);
        if ($resolved !== '') {
            $input['location_type'] = $resolved;
        }
    }
    $text = static fn(string $key): ?string => (($v = gig_profile_v2_text($input, $key)) === '') ? null : $v;
    $data = [
        'target_key' => $target,
        'marital_value' => $target === 'marital_status' ? $text('marital_value') : null,
        'skill_name' => $target === 'skills' ? $text('skill_name') : null,
        'language_name' => $target === 'language' ? $text('language_name') : null,
        'language_level' => $target === 'language' ? $text('language_level') : null,
        'title_name' => $target === 'achievement' ? $text('title_name') : null,
        'program_name' => in_array($target, ['certification', 'training'], true) ? $text('program_name') : null,
        'issuer_name' => in_array($target, ['certification', 'achievement', 'training'], true) ? $text('issuer_name') : null,
        'job_title' => $target === 'work_experience' ? $text('job_title') : null,
        'company_name' => $target === 'work_experience' ? $text('company_name') : null,
        'work_type' => $target === 'work_experience' ? $text('work_type') : null,
        'edu_level' => $target === 'education' ? $text('edu_level') : null,
        'school_name' => $target === 'education' ? $text('school_name') : null,
        'major_name' => $target === 'education' ? $text('major_name') : null,
        'gpa' => $target === 'education' ? $text('gpa') : null,
        'score_value' => $target === 'certification' ? $text('score_value') : null,
        'kejuruan' => $target === 'training' ? $text('kejuruan') : null,
        'sub_kejuruan' => $target === 'training' ? $text('sub_kejuruan') : null,
        'description' => $text('description'),
        'activities' => $target === 'education' ? $text('activities') : null,
        'location_type' => $text('location_type'),
        'province' => $text('province'),
        'city' => $text('city'),
        'district' => $text('district'),
        'village' => $text('village'),
        'country' => $text('country'),
        'foreign_city' => $text('foreign_city'),
        'location_display' => gig_profile_v2_location_display($input) ?: null,
        'start_month' => $text('start_month'),
        'start_year' => $text('start_year'),
        'end_month' => !empty($input['is_current']) ? null : $text('end_month'),
        'end_year' => !empty($input['is_current']) ? null : $text('end_year'),
        'is_current' => !empty($input['is_current']) ? 1 : 0,
        'has_expiry' => gig_profile_v2_cert_expiry_complete($input) ? 1 : 0,
        'issue_month' => $text('issue_month'),
        'issue_year' => $text('issue_year'),
        'expiry_month' => gig_profile_v2_cert_expiry_complete($input) ? $text('expiry_month') : null,
        'expiry_year' => gig_profile_v2_cert_expiry_complete($input) ? $text('expiry_year') : null,
        'document_name' => $existingDoc['document_name'] ?? null,
        'document_size' => $existingDoc['document_size'] ?? null,
        'document_mime' => $existingDoc['document_mime'] ?? null,
        'document_path' => $existingDoc['document_path'] ?? null,
    ];
    if (!empty($input['remove_document'])) {
        $data['document_name'] = null;
        $data['document_size'] = null;
        $data['document_mime'] = null;
        $data['document_path'] = null;
    }
    return gig_profile_v2_sanitize_location_fields($data);
}

function gig_profile_v2_store_file(int $userId, int $recordId, array $file): ?array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return null;
    }
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo !== false ? (string)finfo_file($finfo, $tmp) : '';
    if ($finfo !== false) {
        finfo_close($finfo);
    }
    $ext = match ($mime) {
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        default => '',
    };
    if ($ext === '') {
        return null;
    }
    $dir = dirname(__DIR__) . '/uploads/profile-v2/' . $userId;
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        return null;
    }
    $safe = $recordId . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $safe;
    if (!move_uploaded_file($tmp, $dest)) {
        return null;
    }
    return [
        'document_name' => mb_substr(trim((string)preg_replace('/[\r\n\t]+/', ' ', basename((string)($file['name'] ?? $safe)))), 0, 255),
        'document_size' => (int)$file['size'],
        'document_mime' => $mime,
        'document_path' => 'uploads/profile-v2/' . $userId . '/' . $safe,
    ];
}

function gig_profile_v2_safe_path(?string $relative): ?string
{
    if ($relative === null || $relative === '' || str_contains($relative, '..') || str_contains($relative, '\\')) {
        return null;
    }
    if (!preg_match('#^uploads/profile-v2/\d+/\d+-[a-f0-9]+\.(pdf|jpg|png)$#', $relative)) {
        return null;
    }
    $root = realpath(dirname(__DIR__) . '/uploads/profile-v2');
    $full = dirname(__DIR__) . '/' . $relative;
    $dir = realpath(dirname($full));
    if ($root === false || $dir === false) {
        return null;
    }
    $rootNorm = strtolower(str_replace('\\', '/', $root));
    $dirNorm = strtolower(str_replace('\\', '/', $dir));
    if (!str_starts_with($dirNorm, $rootNorm)) {
        return null;
    }
    return $dir . DIRECTORY_SEPARATOR . basename($full);
}

function gig_profile_v2_unlink(?string $relative): void
{
    $full = gig_profile_v2_safe_path($relative);
    if ($full !== null && is_file($full)) {
        unlink($full);
    }
}

function gig_profile_v2_history_targets(): array
{
    return ['education', 'training', 'work_experience'];
}

function gig_profile_v2_legacy_key_target(string $legacyKey): ?string
{
    return match ($legacyKey) {
        'edu' => 'education',
        'trn' => 'training',
        'exp' => 'work_experience',
        default => null,
    };
}

function gig_profile_v2_origin_row(array $post): array
{
    $decoded = json_decode((string)($post['legacy_origin'] ?? ''), true);
    if (!is_array($decoded)) {
        return [];
    }
    $row = [];
    foreach (['school_name', 'edu_level', 'major_name', 'program_name', 'issuer_name', 'job_title', 'company_name'] as $key) {
        if (isset($decoded[$key]) && is_scalar($decoded[$key])) {
            $row[$key] = trim((string)$decoded[$key]);
        }
    }
    return $row;
}

function gig_profile_v2_find_same_history(PDO $pdo, int $userId, string $target, array $post): ?array
{
    if (!in_array($target, gig_profile_v2_history_targets(), true)) {
        return null;
    }
    $submitted = gig_profile_v2_history_identity($target, [
        'school_name' => gig_profile_v2_text($post, 'school_name'),
        'edu_level' => gig_profile_v2_text($post, 'edu_level'),
        'major_name' => gig_profile_v2_text($post, 'major_name'),
        'program_name' => gig_profile_v2_text($post, 'program_name'),
        'issuer_name' => gig_profile_v2_text($post, 'issuer_name'),
        'job_title' => gig_profile_v2_text($post, 'job_title'),
        'company_name' => gig_profile_v2_text($post, 'company_name'),
    ]);
    $origin = gig_profile_v2_history_identity($target, gig_profile_v2_origin_row($post));
    if ($submitted === '' && $origin === '') {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = :tk ORDER BY `id` ASC');
    $stmt->execute([':uid' => $userId, ':tk' => $target]);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ([$origin, $submitted] as $wanted) {
        if ($wanted === '') {
            continue;
        }
        foreach ($rows as $row) {
            if (gig_profile_v2_history_identity($target, $row) === $wanted) {
                return $row;
            }
        }
    }
    return null;
}

function gig_profile_v2_link_legacy_history(PDO $pdo, int $userId, string $target, int $recordId): void
{
    if ($recordId <= 0 || !in_array($target, gig_profile_v2_history_targets(), true)) {
        return;
    }
    if (!function_exists('gig_profile_v2_column_meta') || gig_profile_v2_column_meta($pdo, 'user_profiling_entries', 'source_ref') === null) {
        return;
    }
    $ref = $target . ':' . $recordId;
    try {
        $stmt = $pdo->prepare('
            UPDATE `user_profiling_entries`
            SET `source_ref` = :ref
            WHERE `user_id` = :uid AND `target_key` = :tk AND `source_ref` IS NULL AND `entry_json` IS NOT NULL
            ORDER BY `id` ASC
            LIMIT 1
        ');
        $stmt->execute([':ref' => $ref, ':uid' => $userId, ':tk' => $target]);
    } catch (Throwable $e) {
        return;
    }
}

function gig_profile_v2_handle_post(?PDO $pdo, int $userId, array $post, array $files): string
{
    if ($pdo === null || $userId <= 0) {
        return 'Profil pengguna tidak ditemukan.';
    }
    gig_profile_v2_ensure_schema($pdo);
    $action = (string)($post['profile_v2_action'] ?? '');
    $target = (string)($post['target_key'] ?? '');
    $entryId = (int)($post['entry_id'] ?? 0);
    if (!in_array($target, gig_profile_v2_targets(), true)) {
        return 'Target profil tidak dikenal.';
    }
    if (!gig_profile_v2_ready($pdo)) {
        if ($action === 'save') {
            $file = is_array($files['document'] ?? null) ? $files['document'] : ['error' => UPLOAD_ERR_NO_FILE];
            $error = gig_profile_v2_validate($target, $post, $file);
            if ($error !== null) {
                return $error;
            }
        }
        return 'Penyimpanan Profil V2 belum diterapkan. Data belum disimpan.';
    }

    if ($action === 'delete') {
        if ($entryId <= 0) {
            return 'Riwayat yang akan dihapus tidak ditemukan.';
        }
        $stmt = $pdo->prepare('SELECT `document_path` FROM `profile_v2_records` WHERE `id` = :id AND `user_id` = :uid AND `target_key` = :tk LIMIT 1');
        $stmt->execute([':id' => $entryId, ':uid' => $userId, ':tk' => $target]);
        $path = $stmt->fetchColumn();
        if ($path === false) {
            return 'Riwayat tidak ditemukan.';
        }
        $del = $pdo->prepare('DELETE FROM `profile_v2_records` WHERE `id` = :id AND `user_id` = :uid');
        $del->execute([':id' => $entryId, ':uid' => $userId]);
        gig_profile_v2_unlink($path !== null ? (string)$path : null);
        return 'Data profil dihapus.';
    }

    if ($action !== 'save') {
        return 'Aksi tidak dikenal.';
    }

    $file = is_array($files['document'] ?? null) ? $files['document'] : ['error' => UPLOAD_ERR_NO_FILE];
    $error = gig_profile_v2_validate($target, $post, $file);
    if ($error !== null) {
        return $error;
    }

    $existing = null;
    if ($entryId > 0) {
        $stmt = $pdo->prepare('SELECT * FROM `profile_v2_records` WHERE `id` = :id AND `user_id` = :uid AND `target_key` = :tk LIMIT 1');
        $stmt->execute([':id' => $entryId, ':uid' => $userId, ':tk' => $target]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        if ($existing === null) {
            return 'Riwayat yang akan diubah tidak ditemukan.';
        }
    } elseif ($target === 'marital_status') {
        $stmt = $pdo->prepare('SELECT * FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = :tk LIMIT 1');
        $stmt->execute([':uid' => $userId, ':tk' => $target]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        $entryId = (int)($existing['id'] ?? 0);
    } elseif (in_array($target, gig_profile_v2_history_targets(), true)) {
        $existing = gig_profile_v2_find_same_history($pdo, $userId, $target, $post);
        $entryId = (int)($existing['id'] ?? 0);
    }

    if ($target === 'skills') {
        $dup = $pdo->prepare('SELECT `id` FROM `profile_v2_records` WHERE `user_id` = :uid AND `target_key` = \'skills\' AND LOWER(`skill_name`) = LOWER(:name) AND `id` <> :id LIMIT 1');
        $dup->execute([':uid' => $userId, ':name' => gig_profile_v2_text($post, 'skill_name'), ':id' => $entryId]);
        if ($dup->fetchColumn()) {
            return 'Keahlian itu sudah ada pada profil.';
        }
    }

    $data = gig_profile_v2_bind($target, $post, $existing);
    $columns = array_keys($data);
    if ($existing === null) {
        $placeholders = array_map(static fn($col) => ':' . $col, $columns);
        $sql = 'INSERT INTO `profile_v2_records` (`user_id`, `' . implode('`, `', $columns) . '`) VALUES (:user_id, ' . implode(', ', $placeholders) . ')';
        $stmt = $pdo->prepare($sql);
        $params = [':user_id' => $userId];
        foreach ($data as $col => $value) {
            $params[':' . $col] = $value;
        }
        try {
            $stmt->execute($params);
        } catch (Throwable $e) {
            return 'Data profil gagal disimpan.';
        }
        $entryId = (int)$pdo->lastInsertId();
    } else {
        $sets = array_map(static fn($col) => '`' . $col . '` = :' . $col, $columns);
        $sql = 'UPDATE `profile_v2_records` SET ' . implode(', ', $sets) . ' WHERE `id` = :id AND `user_id` = :user_id';
        $stmt = $pdo->prepare($sql);
        $params = [':id' => $entryId, ':user_id' => $userId];
        foreach ($data as $col => $value) {
            $params[':' . $col] = $value;
        }
        try {
            $stmt->execute($params);
        } catch (Throwable $e) {
            return 'Data profil gagal disimpan.';
        }
    }

    $uploaded = ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
    $stored = gig_profile_v2_store_file($userId, $entryId, $file);
    if ($uploaded && $stored === null) {
        if (!empty($post['remove_document']) && !empty($existing['document_path'])) {
            gig_profile_v2_unlink((string)$existing['document_path']);
        }
        return 'Data profil tersimpan, tetapi dokumen gagal disimpan.';
    }
    if ($stored !== null) {
        if (!empty($existing['document_path'])) {
            gig_profile_v2_unlink((string)$existing['document_path']);
        }
        $upd = $pdo->prepare('UPDATE `profile_v2_records` SET `document_name` = :n, `document_size` = :s, `document_mime` = :m, `document_path` = :p WHERE `id` = :id AND `user_id` = :uid');
        $upd->execute([
            ':n' => $stored['document_name'],
            ':s' => $stored['document_size'],
            ':m' => $stored['document_mime'],
            ':p' => $stored['document_path'],
            ':id' => $entryId,
            ':uid' => $userId,
        ]);
    } elseif (!empty($post['remove_document']) && !empty($existing['document_path'])) {
        gig_profile_v2_unlink((string)$existing['document_path']);
    }

    $legacyKey = trim((string)($post['legacy_key'] ?? ''));
    if (gig_profile_v2_legacy_key_target($legacyKey) === $target) {
        gig_profile_v2_link_legacy_history($pdo, $userId, $target, $entryId);
    }

    return 'Data profil berhasil disimpan.';
}
