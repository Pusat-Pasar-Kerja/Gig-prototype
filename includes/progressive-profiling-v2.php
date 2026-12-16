<?php
/**
 * Katalog dan skema Progressive Profiling V2 (8 target) untuk Admin Console & Pop-up.
 */
declare(strict_types=1);

require_once __DIR__ . '/profile-v2.php';

const GIG_PROFILING_V2_CATALOG_VERSION = '2026-12-16-final';

/** @return list<string> */
function gig_profiling_v2_target_keys(): array
{
    return gig_profile_v2_targets();
}

/** @return array<string, string> target_key => label admin */
function gig_profiling_v2_target_labels(): array
{
    return [
        'marital_status' => 'Biodata: Status Perkawinan',
        'certification' => 'Sertifikasi: Riwayat Sertifikasi',
        'achievement' => 'Pencapaian: Riwayat Pencapaian',
        'language' => 'Bahasa: Bahasa dan Tingkat Kemahiran',
        'education' => 'Pendidikan: Riwayat Pendidikan',
        'training' => 'Pelatihan: Riwayat Pelatihan',
        'work_experience' => 'Pengalaman Kerja: Riwayat Pekerjaan',
        'skills' => 'Keahlian: Daftar Keahlian',
    ];
}

/** @return array<string, string> */
function gig_profiling_v2_target_default_categories(): array
{
    return [
        'marital_status' => 'Biodata',
        'certification' => 'Pendidikan & Pelatihan',
        'achievement' => 'Pendidikan & Pelatihan',
        'language' => 'Bahasa',
        'education' => 'Pendidikan & Pelatihan',
        'training' => 'Pendidikan & Pelatihan',
        'work_experience' => 'Keahlian & Karir',
        'skills' => 'Keahlian & Karir',
    ];
}

/** @return array<string, string> */
function gig_profiling_v2_target_default_input_types(): array
{
    return [
        'marital_status' => 'select',
        'certification' => 'certification_form',
        'achievement' => 'achievement_form',
        'language' => 'language_form',
        'education' => 'education_form',
        'training' => 'training_form',
        'work_experience' => 'work_experience_form',
        'skills' => 'multi_select_creatable',
    ];
}

/** @return array<string, array{category: string, input_type: string, question_new: string, question_verify: string, options_json: ?string}> */
function gig_profiling_v2_default_catalog_definitions(): array
{
  $maritalOpts = json_encode(gig_profile_v2_marital_options(), JSON_UNESCAPED_UNICODE);
    return [
        'marital_status' => [
            'category' => 'Biodata',
            'input_type' => 'select',
            'question_new' => 'Apa status perkawinan Anda saat ini?',
            'question_verify' => 'Apakah status perkawinan Anda masih {value}?',
            'options_json' => $maritalOpts,
        ],
        'certification' => [
            'category' => 'Pendidikan & Pelatihan',
            'input_type' => 'certification_form',
            'question_new' => 'Apakah Anda memiliki sertifikasi kompetensi yang ingin ditambahkan ke profil SIAPKerja?',
            'question_verify' => 'Apakah informasi sertifikasi berikut masih sesuai: {value}?',
            'options_json' => null,
        ],
        'achievement' => [
            'category' => 'Pendidikan & Pelatihan',
            'input_type' => 'achievement_form',
            'question_new' => 'Apakah Anda memiliki pencapaian atau penghargaan yang ingin ditambahkan ke profil SIAPKerja?',
            'question_verify' => 'Apakah informasi pencapaian berikut masih sesuai: {value}?',
            'options_json' => null,
        ],
        'language' => [
            'category' => 'Bahasa',
            'input_type' => 'language_form',
            'question_new' => 'Bahasa apa yang Anda kuasai? Pilih bahasa dan tingkat kemahirannya untuk ditambahkan ke profil SIAPKerja.',
            'question_verify' => 'Apakah tingkat kemahiran Anda dalam Bahasa {language} masih {value}?',
            'options_json' => null,
        ],
        'education' => [
            'category' => 'Pendidikan & Pelatihan',
            'input_type' => 'education_form',
            'question_new' => 'Apa jenjang pendidikan terakhir atau yang sedang Anda tempuh? Lengkapi riwayat pendidikan Anda di profil SIAPKerja.',
            'question_verify' => 'Apakah informasi pendidikan berikut masih sesuai: {value}?',
            'options_json' => null,
        ],
        'training' => [
            'category' => 'Pendidikan & Pelatihan',
            'input_type' => 'training_form',
            'question_new' => 'Apakah Anda pernah mengikuti pelatihan atau kursus untuk meningkatkan keterampilan? Tambahkan riwayatnya ke profil SIAPKerja.',
            'question_verify' => 'Apakah informasi pelatihan berikut masih sesuai: {value}?',
            'options_json' => null,
        ],
        'work_experience' => [
            'category' => 'Keahlian & Karir',
            'input_type' => 'work_experience_form',
            'question_new' => 'Apakah Anda memiliki pengalaman kerja, baik sebelumnya maupun saat ini, yang ingin ditambahkan ke profil SIAPKerja?',
            'question_verify' => 'Apakah informasi pengalaman kerja berikut masih sesuai: {value}?',
            'options_json' => null,
        ],
        'skills' => [
            'category' => 'Keahlian & Karir',
            'input_type' => 'multi_select_creatable',
            'question_new' => 'Keahlian atau keterampilan apa saja yang Anda kuasai? Tambahkan keahlian yang relevan ke profil SIAPKerja.',
            'question_verify' => 'Apakah daftar keahlian Anda masih sesuai: {value}?',
            'options_json' => null,
        ],
    ];
}

/** @return array<string, string> */
function gig_profiling_v2_input_type_labels(): array
{
    return [
        'text' => 'Text Input',
        'textarea' => 'Textarea',
        'number_decimal' => 'Angka Desimal',
        'year_input' => 'Input Tahun',
        'select' => 'Dropdown Pilihan (Select)',
        'searchable_select' => 'Dropdown Pencarian',
        'creatable_select' => 'Dropdown + Buat Baru',
        'radio' => 'Pilihan Radio',
        'checkbox' => 'Checkbox',
        'location_hierarchy' => 'Wilayah Hierarkis',
        'month_select' => 'Pilih Bulan',
        'year_select' => 'Pilih Tahun',
        'file_upload' => 'Unggah Berkas',
        'multi_select_creatable' => 'Multi Select + Buat Baru',
        'work_experience_form' => 'Formulir Pengalaman Kerja',
        'training_form' => 'Formulir Pelatihan',
        'education_form' => 'Formulir Pendidikan',
        'certification_form' => 'Formulir Sertifikasi',
        'achievement_form' => 'Formulir Pencapaian',
        'language_form' => 'Formulir Bahasa',
    ];
}

/** @return list<string> */
function gig_profiling_v2_input_types_for_target(string $target): array
{
    $map = [
        'marital_status' => ['select'],
        'certification' => ['certification_form'],
        'achievement' => ['achievement_form'],
        'language' => ['language_form'],
        'education' => ['education_form'],
        'training' => ['training_form'],
        'work_experience' => ['work_experience_form'],
        'skills' => ['multi_select_creatable'],
    ];
    return $map[$target] ?? array_keys(gig_profiling_v2_input_type_labels());
}

function gig_profiling_v2_is_valid_input_for_target(string $target, string $inputType): bool
{
    return in_array($inputType, gig_profiling_v2_input_types_for_target($target), true);
}

function gig_profiling_v2_category_id_by_name(PDO $pdo, string $name): ?int
{
    $stmt = $pdo->prepare('SELECT `id` FROM `profiling_categories` WHERE `name` = :name LIMIT 1');
    $stmt->execute([':name' => $name]);
    $id = $stmt->fetchColumn();
    return $id ? (int)$id : null;
}

function gig_profiling_v2_ensure_question_columns(PDO $pdo): void
{
    try {
        $pdo->exec('ALTER TABLE `profiling_questions` MODIFY COLUMN `input_type` VARCHAR(64) NOT NULL DEFAULT \'text\'');
    } catch (Throwable $e) {
    }
    foreach ([
        'is_v2' => 'TINYINT(1) NOT NULL DEFAULT 1',
        'is_catalog_default' => 'TINYINT(1) NOT NULL DEFAULT 0',
        'is_archived' => 'TINYINT(1) NOT NULL DEFAULT 0',
    ] as $col => $def) {
        try {
            $pdo->exec("ALTER TABLE `profiling_questions` ADD COLUMN `{$col}` {$def}");
        } catch (Throwable $e) {
        }
    }
    try {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `profiling_meta` (
                `meta_key` VARCHAR(64) NOT NULL PRIMARY KEY,
                `meta_value` VARCHAR(255) NOT NULL,
                `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $e) {
    }
}

function gig_profiling_admin_csrf_token(): string
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    if (empty($_SESSION['pp_admin_csrf']) || !is_string($_SESSION['pp_admin_csrf'])) {
        $_SESSION['pp_admin_csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['pp_admin_csrf'];
}

function gig_profiling_admin_verify_csrf(?string $token): bool
{
    if (!is_string($token) || $token === '') {
        return false;
    }

    return hash_equals(gig_profiling_admin_csrf_token(), $token);
}

function gig_profiling_v2_catalog_seed_skip_meta_key(string $target): string
{
    return 'v2_catalog_seed_skip_' . $target;
}

function gig_profiling_v2_is_catalog_seed_skipped(PDO $pdo, string $target): bool
{
    try {
        $stmt = $pdo->prepare('SELECT `meta_value` FROM `profiling_meta` WHERE `meta_key` = :k LIMIT 1');
        $stmt->execute([':k' => gig_profiling_v2_catalog_seed_skip_meta_key($target)]);
        return (string)$stmt->fetchColumn() === '1';
    } catch (Throwable $e) {
        return false;
    }
}

function gig_profiling_v2_set_catalog_seed_skipped(PDO $pdo, string $target, bool $skipped): void
{
    $stmt = $pdo->prepare('
        INSERT INTO `profiling_meta` (`meta_key`, `meta_value`) VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`), `updated_at` = NOW()
    ');
    $stmt->execute([
        ':k' => gig_profiling_v2_catalog_seed_skip_meta_key($target),
        ':v' => $skipped ? '1' : '0',
    ]);
}

/** @return list<string> */
function gig_profiling_v2_obsolete_question_new_texts(): array
{
    return [
        'Apakah Anda pernah bekerja dan memiliki pengalaman kerja yang dapat ditambahkan ke profil SIAPKerja?',
        'Apakah Anda pernah mengikuti pelatihan?',
        'Apakah Anda memiliki sertifikasi?',
        'Keahlian apa saja yang Anda kuasai? Tambahkan keahlian yang relevan ke profil Anda.',
        'Apa jenjang pendidikan terakhir atau yang sedang Anda tempuh? Lengkapi satu riwayat pendidikan Anda.',
        'Bahasa apa yang Anda kuasai? Pilih bahasa dan tingkat kemahirannya untuk ditambahkan ke profil.',
        'Apakah Anda memiliki pencapaian atau penghargaan yang ingin dicatat pada profil SIAPKerja?',
    ];
}

function gig_profiling_v2_prune_retired_list_rows(PDO $pdo): void
{
    gig_profiling_v2_ensure_question_columns($pdo);
    try {
        $pdo->exec('
            UPDATE `profiling_questions`
            SET `is_archived` = 1, `is_active` = 0, `is_v2` = 0
            WHERE `is_v2` = 1
              AND `is_catalog_default` = 0
              AND `is_active` = 0
              AND COALESCE(`is_archived`, 0) = 0
        ');
        foreach (gig_profiling_v2_obsolete_question_new_texts() as $obsoleteText) {
            $stmt = $pdo->prepare('
                UPDATE `profiling_questions`
                SET `is_archived` = 1, `is_active` = 0, `is_v2` = 0
                WHERE `is_v2` = 1
                  AND `is_catalog_default` = 0
                  AND `question_new` = :qn
                  AND COALESCE(`is_archived`, 0) = 0
            ');
            $stmt->execute([':qn' => $obsoleteText]);
        }
        foreach (gig_profiling_v2_default_catalog_definitions() as $target => $def) {
            $stmtDup = $pdo->prepare('
                UPDATE `profiling_questions` q_extra
                INNER JOIN `profiling_questions` q_cat
                    ON q_cat.`target_column` = q_extra.`target_column`
                   AND q_cat.`is_catalog_default` = 1
                   AND COALESCE(q_cat.`is_archived`, 0) = 0
                SET q_extra.`is_archived` = 1, q_extra.`is_active` = 0, q_extra.`is_v2` = 0
                WHERE q_extra.`is_v2` = 1
                  AND q_extra.`is_catalog_default` = 0
                  AND COALESCE(q_extra.`is_archived`, 0) = 0
                  AND q_extra.`question_new` = :qn
                  AND q_extra.`question_verify` = :qv
            ');
            $stmtDup->execute([
                ':qn' => $def['question_new'],
                ':qv' => $def['question_verify'],
            ]);
        }
    } catch (Throwable $e) {
    }
}

function gig_profiling_v2_archive_question(PDO $pdo, int $questionId): bool
{
    if ($questionId <= 0) {
        return false;
    }
    gig_profiling_v2_ensure_question_columns($pdo);
    $stmt = $pdo->prepare('
        SELECT `id`, `target_column`, `is_catalog_default`
        FROM `profiling_questions`
        WHERE `id` = :id AND COALESCE(`is_archived`, 0) = 0
        LIMIT 1
    ');
    $stmt->execute([':id' => $questionId]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!is_array($row)) {
        return false;
    }
    $upd = $pdo->prepare('
        UPDATE `profiling_questions`
        SET `is_active` = 0, `is_archived` = 1, `is_v2` = 0
        WHERE `id` = :id
    ');
    $upd->execute([':id' => $questionId]);
    if ((int)($row['is_catalog_default'] ?? 0) === 1) {
        gig_profiling_v2_set_catalog_seed_skipped($pdo, (string)$row['target_column'], true);
    }

    return true;
}

function gig_profiling_v2_toggle_question_active(PDO $pdo, int $questionId): bool
{
    if ($questionId <= 0) {
        return false;
    }
    $stmt = $pdo->prepare('
        UPDATE `profiling_questions`
        SET `is_active` = IF(`is_active` = 1, 0, 1)
        WHERE `id` = :id AND `is_v2` = 1 AND COALESCE(`is_archived`, 0) = 0
    ');
    $stmt->execute([':id' => $questionId]);

    return $stmt->rowCount() > 0;
}

function gig_profiling_v2_archive_legacy_questions(PDO $pdo): void
{
    $keys = gig_profiling_v2_target_keys();
    $placeholders = implode(',', array_fill(0, count($keys), '?'));
    $stmt = $pdo->prepare("
        UPDATE `profiling_questions`
        SET `is_active` = 0, `is_v2` = 0
        WHERE `target_column` NOT IN ({$placeholders})
    ");
    $stmt->execute($keys);
}

function gig_profiling_v2_sync_default_catalog(PDO $pdo): void
{
    gig_profiling_v2_ensure_question_columns($pdo);
    gig_profiling_v2_archive_legacy_questions($pdo);

    foreach (gig_profiling_v2_default_catalog_definitions() as $target => $def) {
        $categoryId = gig_profiling_v2_category_id_by_name($pdo, $def['category']);
        if ($categoryId === null) {
            $ins = $pdo->prepare('INSERT INTO `profiling_categories` (`name`, `description`) VALUES (:name, :desc)');
            $ins->execute([':name' => $def['category'], ':desc' => 'Kategori Progressive Profiling V2']);
            $categoryId = (int)$pdo->lastInsertId();
        }

        if (gig_profiling_v2_is_catalog_seed_skipped($pdo, $target)) {
            continue;
        }

        $find = $pdo->prepare('
            SELECT `id` FROM `profiling_questions`
            WHERE `target_column` = :tk AND `is_catalog_default` = 1
              AND COALESCE(`is_archived`, 0) = 0
            LIMIT 1
        ');
        $find->execute([':tk' => $target]);
        $existingId = $find->fetchColumn();

        if ($existingId) {
            $upd = $pdo->prepare('
                UPDATE `profiling_questions`
                SET `category_id` = :cid,
                    `question_new` = :qn,
                    `question_verify` = :qv,
                    `input_type` = :it,
                    `options_json` = :opt,
                    `is_v2` = 1,
                    `is_catalog_default` = 1
                WHERE `id` = :id
            ');
            $upd->execute([
                ':cid' => $categoryId,
                ':qn' => $def['question_new'],
                ':qv' => $def['question_verify'],
                ':it' => $def['input_type'],
                ':opt' => $def['options_json'],
                ':id' => (int)$existingId,
            ]);
        } else {
            $insQ = $pdo->prepare('
                INSERT INTO `profiling_questions`
                    (`category_id`, `target_column`, `question_new`, `question_verify`, `input_type`, `options_json`, `is_active`, `is_v2`, `is_catalog_default`)
                VALUES
                    (:cid, :tk, :qn, :qv, :it, :opt, 1, 1, 1)
            ');
            $insQ->execute([
                ':cid' => $categoryId,
                ':tk' => $target,
                ':qn' => $def['question_new'],
                ':qv' => $def['question_verify'],
                ':it' => $def['input_type'],
                ':opt' => $def['options_json'],
            ]);
        }
    }

    try {
        $pdo->exec('
            UPDATE `profiling_questions` q_old
            INNER JOIN `profiling_questions` q_cat
                ON q_cat.`target_column` = q_old.`target_column`
               AND q_cat.`is_catalog_default` = 1
            SET q_old.`is_active` = 0
            WHERE q_old.`is_v2` = 1
              AND q_old.`is_catalog_default` = 0
              AND q_old.`id` < q_cat.`id`
        ');
    } catch (Throwable $e) {
    }

    $meta = $pdo->prepare('
        INSERT INTO `profiling_meta` (`meta_key`, `meta_value`) VALUES (:k, :v)
        ON DUPLICATE KEY UPDATE `meta_value` = VALUES(`meta_value`), `updated_at` = NOW()
    ');
    $meta->execute([':k' => 'v2_catalog_version', ':v' => GIG_PROFILING_V2_CATALOG_VERSION]);
}

function gig_profiling_v2_maybe_sync_catalog(PDO $pdo): void
{
    static $ran = false;
    if ($ran) {
        return;
    }
    $ran = true;
    try {
        gig_profiling_v2_ensure_question_columns($pdo);
        $current = $pdo->query("SELECT `meta_value` FROM `profiling_meta` WHERE `meta_key` = 'v2_catalog_version' LIMIT 1")->fetchColumn();
        if ((string)$current === GIG_PROFILING_V2_CATALOG_VERSION) {
            return;
        }
        gig_profiling_v2_sync_default_catalog($pdo);
    } catch (Throwable $e) {
        gig_profiling_v2_sync_default_catalog($pdo);
    }
}

/** @return array<string, list<array<string, mixed>>> */
function gig_profiling_v2_active_questions_grouped(PDO $pdo): array
{
    $stmt = $pdo->query("
        SELECT q.*, c.`name` AS `category_name`
        FROM `profiling_questions` q
        INNER JOIN `profiling_categories` c ON c.`id` = q.`category_id`
        WHERE q.`is_active` = 1 AND q.`is_v2` = 1
          AND COALESCE(q.`is_archived`, 0) = 0
          AND q.`target_column` IN ('" . implode("','", array_map(static fn($k) => str_replace("'", "''", $k), gig_profiling_v2_target_keys())) . "')
        ORDER BY q.`is_catalog_default` DESC, q.`id` ASC
    ");
    $grouped = [];
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $tk = (string)($row['target_column'] ?? '');
        if ($tk === '') {
            continue;
        }
        $grouped[$tk][] = $row;
    }
    return $grouped;
}

/** @return list<string> */
function gig_profiling_v2_active_target_keys(PDO $pdo): array
{
    return array_keys(gig_profiling_v2_active_questions_grouped($pdo));
}

function gig_profiling_v2_pick_question_row(PDO $pdo, string $target, int $excludeQuestionId = 0): ?array
{
    $grouped = gig_profiling_v2_active_questions_grouped($pdo);
    $rows = $grouped[$target] ?? [];
    if ($rows === []) {
        return null;
    }
    if ($excludeQuestionId > 0 && count($rows) > 1) {
        $filtered = array_values(array_filter($rows, static fn(array $r): bool => (int)($r['id'] ?? 0) !== $excludeQuestionId));
        if ($filtered !== []) {
            $rows = $filtered;
        }
    }
    return $rows[0];
}

/** @return array<string, array{new: string, verify: string}> */
function gig_profiling_v2_question_text_map(PDO $pdo): array
{
    $map = [];
    foreach (gig_profiling_v2_default_catalog_definitions() as $target => $def) {
        $map[$target] = ['new' => $def['question_new'], 'verify' => $def['question_verify']];
    }
    foreach (gig_profiling_v2_active_questions_grouped($pdo) as $target => $rows) {
        $row = $rows[0] ?? null;
        if (!is_array($row)) {
            continue;
        }
        $map[$target] = [
            'new' => (string)($row['question_new'] ?? $map[$target]['new'] ?? ''),
            'verify' => (string)($row['question_verify'] ?? $map[$target]['verify'] ?? ''),
        ];
    }
    return $map;
}

function gig_profiling_v2_input_type_for_target(string $target): string
{
    $map = gig_profiling_v2_target_default_input_types();

    return $map[$target] ?? 'text';
}

function gig_profiling_v2_options_json_for_target(string $target): ?string
{
    if ($target === 'marital_status') {
        return json_encode(gig_profile_v2_marital_options(), JSON_UNESCAPED_UNICODE);
    }

    return null;
}

function gig_profiling_v2_validate_question_input(string $target, string $questionNew, string $questionVerify, ?string $inputTypeFromRequest = null): ?string
{
    if (!array_key_exists($target, gig_profiling_v2_target_labels())) {
        return 'Target data profil tidak valid.';
    }
    if ($questionNew === '' || $questionVerify === '') {
        return 'Teks Pertanyaan Baru dan Verifikasi wajib diisi.';
    }
    $inputType = gig_profiling_v2_input_type_for_target($target);
    if ($inputTypeFromRequest !== null && $inputTypeFromRequest !== '' && $inputTypeFromRequest !== $inputType) {
        return 'Tipe formulir pop-up ditetapkan otomatis oleh target data profil V2.';
    }
    if (!gig_profiling_v2_is_valid_input_for_target($target, $inputType)) {
        return 'Tipe input tidak kompatibel dengan target yang dipilih.';
    }
    if (!str_contains($questionVerify, '{value}')) {
        return 'Pertanyaan verifikasi wajib memuat placeholder {value}.';
    }
    if ($target === 'language' && !str_contains($questionVerify, '{language}')) {
        return 'Pertanyaan verifikasi bahasa wajib memuat placeholder {language} dan {value}.';
    }
    return null;
}

/** Urutan 8 target pada halaman detail Admin. @return list<array{key: string, label: string}> */
function gig_profiling_v2_detail_target_order(): array
{
    return [
        ['key' => 'marital_status', 'label' => 'Status Perkawinan'],
        ['key' => 'language', 'label' => 'Bahasa'],
        ['key' => 'education', 'label' => 'Pendidikan'],
        ['key' => 'training', 'label' => 'Pelatihan'],
        ['key' => 'certification', 'label' => 'Sertifikasi'],
        ['key' => 'achievement', 'label' => 'Pencapaian'],
        ['key' => 'work_experience', 'label' => 'Pengalaman Kerja'],
        ['key' => 'skills', 'label' => 'Keahlian'],
    ];
}

function gig_profile_v2_admin_user_metrics(?PDO $pdo, int $userId, array $userRow, array $settings): array
{
    $filled = 0;
    $total = 8;
    $percent = 0;
    if ($pdo !== null && $userId > 0 && gig_profile_v2_ready($pdo)) {
        require_once __DIR__ . '/profile-v2-nudge.php';
        $state = gig_profile_v2_state($pdo, $userId);
        $completion = $state['completion'] ?? [];
        $filled = (int)($completion['filled'] ?? 0);
        $total = (int)($completion['total'] ?? 8);
        $percent = (int)($completion['percent'] ?? 0);
    }
    $schedule = gig_profiling_evaluate_schedule($userRow, $settings);
    $answeredToday = (int)($schedule['answered_today'] ?? 0);
    $isAnsweredToday = $answeredToday > 0 || (!empty($schedule['quota_reached']) && (int)($settings['is_enabled'] ?? 1) === 1);

    return [
        'filled' => $filled,
        'total' => $total,
        'percent' => $percent,
        'schedule' => $schedule,
        'is_answered_today' => $isAnsweredToday,
    ];
}

function gig_profile_v2_admin_target_snapshot(?PDO $pdo, int $userId, array $userRow): array
{
    $rows = [];
    if ($pdo === null || $userId <= 0 || !gig_profile_v2_ready($pdo)) {
        foreach (gig_profiling_v2_detail_target_order() as $item) {
            $rows[] = [
                'key' => $item['key'],
                'label' => $item['label'],
                'value' => '—',
                'mode' => 'NEW',
                'note' => 'Data Profil V2 belum tersedia di database.',
            ];
        }
        return $rows;
    }
    require_once __DIR__ . '/profile-v2-nudge.php';
    $state = gig_profile_v2_state($pdo, $userId);
    $valid = $state['valid'] ?? [];
    foreach (gig_profiling_v2_detail_target_order() as $item) {
        $key = $item['key'];
        $hasValid = !empty($valid[$key]);
        $value = '—';
        if ($key === 'marital_status') {
            $value = trim((string)($state['profile']['marital_status'] ?? '')) ?: '—';
        } elseif ($key === 'skills') {
            $skills = $state['profile']['skills'] ?? [];
            $names = [];
            foreach ($skills as $skillRow) {
                $n = trim((string)($skillRow['skill_name'] ?? $skillRow ?? ''));
                if ($n !== '') {
                    $names[] = $n;
                }
            }
            $value = $names !== [] ? implode(', ', $names) : '—';
        } else {
            $list = $state['profile'][$key] ?? [];
            if (is_array($list) && $list !== []) {
                $summaries = [];
                foreach ($list as $row) {
                    if (!is_array($row)) {
                        continue;
                    }
                    $s = gig_profile_v2_summary($key, $row);
                    if ($s !== '') {
                        $summaries[] = $s;
                    }
                }
                $value = $summaries !== [] ? implode(' · ', array_slice($summaries, 0, 3)) : '—';
            }
        }
        $rows[] = [
            'key' => $key,
            'label' => $item['label'],
            'value' => $value,
            'mode' => $hasValid ? 'VERIFY' : 'NEW',
            'note' => $hasValid ? 'Target memiliki minimal satu data valid.' : 'Belum ada data valid pada target ini.',
        ];
    }
    return $rows;
}

function gig_profiling_is_test_user_row(array $userRow): bool
{
    $email = strtolower(trim((string)($userRow['email'] ?? '')));
    $id = (int)($userRow['id'] ?? 0);
    return $id === 1 || $email === 'theressaz@pasker.id' || $email === 'admin@kemnaker.go.id';
}