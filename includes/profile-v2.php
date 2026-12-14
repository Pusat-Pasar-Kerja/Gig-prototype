<?php
/**
 * Sumber data Profil untuk delapan target Progressive Profiling V2.
 * Membaca dan menulis tabel profile_v2_records bila migrasi manual sudah diterapkan.
 * Tidak membuat tabel dan tidak menyalin data pengguna lama.
 */
declare(strict_types=1);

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
        'Tingkat Pemula',
        'Tingkat Menengah',
        'Tingkat Menengah - Mahir (Professional Working Proficiency)',
        'Tingkat Fasih atau Bahasa Ahli',
    ];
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
    $row['has_expiry'] = (int)($row['has_expiry'] ?? 0) === 1;
    return $row;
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

function gig_profile_v2_merge_legacy(array $view, ?array $user): array
{
    $legacy = gig_profile_v2_legacy_view($user);
    if ($view['marital_status'] === '' && $legacy['marital_status'] !== '') {
        $view['marital_status'] = $legacy['marital_status'];
        if (!empty($legacy['marital_unmapped'])) {
            $view['marital_unmapped'] = true;
        }
    }
    foreach (['skills', 'languages', 'educations', 'trainings', 'certifications', 'achievements', 'experiences'] as $key) {
        if (empty($view[$key]) && !empty($legacy[$key])) {
            $view[$key] = $legacy[$key];
        }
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
    $knownChoices = [
        'Tingkat Pemula (HSK 1-2)' => 'Tingkat Pemula',
        'Tingkat Menengah (HSK 3-4)' => 'Tingkat Menengah',
        'Tingkat Fasih (HSK 5-6)' => 'Tingkat Fasih atau Bahasa Ahli',
    ];
    if (isset($knownChoices[$raw])) {
        return ['level' => $knownChoices[$raw], 'adjusted' => true, 'unmapped' => false];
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
        if (str_starts_with($raw, $level . ' ') || str_starts_with($raw, $level . '-')) {
            return $level;
        }
    }
    return null;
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
        $view['certifications'][] = [
            'id' => 0,
            'target_key' => 'certification',
            'program_name' => $parts[0] ?? $cert,
            'issuer_name' => $parts[1] ?? '',
            'legacy_key' => 'cert',
        ];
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
        if (!in_array(gig_profile_v2_text($input, 'language_level'), gig_profile_v2_language_levels(), true)) {
            return 'Silakan pilih tingkat kemahiran bahasa.';
        }
        return null;
    }

    $gpa = gig_profile_v2_text($input, 'gpa');
    if ($target === 'education' && $gpa !== '') {
        $normalizedRaw = str_replace(',', '.', $gpa);
        if (!is_numeric($normalizedRaw)) {
            return 'IPK harus berupa angka desimal antara 0.00 sampai 4.00.';
        }
        $normalized = (float)$normalizedRaw;
        if ($normalized < 0 || $normalized > 4) {
            return 'IPK harus berupa angka desimal antara 0.00 sampai 4.00.';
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
        if (!in_array(gig_profile_v2_text($input, 'edu_level'), gig_profile_v2_education_levels(), true)) {
            return 'Tingkat pendidikan wajib dipilih.';
        }
        if (gig_profile_v2_text($input, 'school_name') === '') {
            return 'Nama sekolah atau universitas wajib diisi.';
        }
        $start = gig_profile_v2_text($input, 'start_year');
        $end = gig_profile_v2_text($input, 'end_year');
        if (!$yearOk($start, true)) {
            return 'Tahun mulai wajib diisi (4 digit).';
        }
        if (!$yearOk($end, true)) {
            return 'Tahun selesai atau perkiraan wajib diisi (4 digit).';
        }
        if ((int)$end < (int)$start) {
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
        if (!empty($input['has_expiry']) && (!in_array(gig_profile_v2_text($input, 'expiry_month'), $months, true) || !$yearOk(gig_profile_v2_text($input, 'expiry_year'), true))) {
            return 'Lengkapi tanggal berakhir karena masa berlaku dicentang.';
        }
        if (!empty($input['has_expiry'])) {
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
    $type = gig_profile_v2_text($input, 'location_type');
    if ($type === '') {
        $type = 'Dalam Negeri';
    }
    if ($type === 'Luar Negeri') {
        if (gig_profile_v2_text($input, 'country') === '' || gig_profile_v2_text($input, 'foreign_city') === '') {
            return 'Silakan lengkapi lokasi luar negeri.';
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

function gig_profile_v2_location_display(array $input): string
{
    if (gig_profile_v2_text($input, 'location_type') === 'Luar Negeri') {
        return trim(gig_profile_v2_text($input, 'foreign_city') . ', ' . gig_profile_v2_text($input, 'country'), ', ');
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
        'has_expiry' => !empty($input['has_expiry']) ? 1 : 0,
        'issue_month' => $text('issue_month'),
        'issue_year' => $text('issue_year'),
        'expiry_month' => !empty($input['has_expiry']) ? $text('expiry_month') : null,
        'expiry_year' => !empty($input['has_expiry']) ? $text('expiry_year') : null,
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
    return $data;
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

function gig_profile_v2_handle_post(?PDO $pdo, int $userId, array $post, array $files): string
{
    if ($pdo === null || $userId <= 0) {
        return 'Profil pengguna tidak ditemukan.';
    }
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

    return 'Data profil berhasil disimpan.';
}
