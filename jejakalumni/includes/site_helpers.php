<?php
if (!function_exists('ja_table_exists')) {
    function ja_table_exists(mysqli $conn, string $table): bool
    {
        $safe = mysqli_real_escape_string($conn, $table);
        $res = mysqli_query($conn, "SHOW TABLES LIKE '{$safe}'");
        return $res instanceof mysqli_result && mysqli_num_rows($res) > 0;
    }
}

if (!function_exists('ja_column_exists')) {
    function ja_column_exists(mysqli $conn, string $table, string $column): bool
    {
        $safeTable = mysqli_real_escape_string($conn, $table);
        $safeColumn = mysqli_real_escape_string($conn, $column);
        $res = mysqli_query($conn, "SHOW COLUMNS FROM `{$safeTable}` LIKE '{$safeColumn}'");
        return $res instanceof mysqli_result && mysqli_num_rows($res) > 0;
    }
}

if (!function_exists('ja_fetch_tracer_answers')) {
    function ja_fetch_tracer_answers(mysqli $conn, int $alumniId): array
    {
        $data = ['p1' => '', 'p2' => ''];
        if (!ja_table_exists($conn, 'jawaban_alumni')) {
            return $data;
        }

        $stmt = mysqli_prepare($conn, "SELECT p1, p2 FROM jawaban_alumni WHERE alumni_id = ? LIMIT 1");
        if (!$stmt) {
            return $data;
        }

        mysqli_stmt_bind_param($stmt, 'i', $alumniId);
        mysqli_stmt_execute($stmt);
        $row = mysqli_stmt_get_result($stmt)->fetch_assoc();
        if ($row) {
            $data['p1'] = (string) ($row['p1'] ?? '');
            $data['p2'] = (string) ($row['p2'] ?? '');
        }
        mysqli_stmt_close($stmt);
        return $data;
    }
}

if (!function_exists('ja_save_tracer_answers')) {
    function ja_save_tracer_answers(mysqli $conn, int $alumniId, string $p1, string $p2): bool
    {
        if (!ja_table_exists($conn, 'jawaban_alumni')) {
            return false;
        }

        $check = mysqli_prepare($conn, "SELECT id FROM jawaban_alumni WHERE alumni_id = ? LIMIT 1");
        if (!$check) {
            return false;
        }
        mysqli_stmt_bind_param($check, 'i', $alumniId);
        mysqli_stmt_execute($check);
        $exists = mysqli_stmt_get_result($check)->fetch_assoc();
        mysqli_stmt_close($check);

        if ($exists) {
            $stmt = mysqli_prepare($conn, "UPDATE jawaban_alumni SET p1 = ?, p2 = ?, updated_at = CURRENT_TIMESTAMP WHERE alumni_id = ?");
            if (!$stmt) {
                return false;
            }
            mysqli_stmt_bind_param($stmt, 'ssi', $p1, $p2, $alumniId);
        } else {
            $stmt = mysqli_prepare($conn, "INSERT INTO jawaban_alumni (alumni_id, p1, p2) VALUES (?, ?, ?)");
            if (!$stmt) {
                return false;
            }
            mysqli_stmt_bind_param($stmt, 'iss', $alumniId, $p1, $p2);
        }

        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }
}

if (!function_exists('ja_public_visibility_sql')) {
    function ja_public_visibility_sql(mysqli $conn, string $alias = 'dp'): string
    {
        if (ja_column_exists($conn, 'data_pribadi', 'visibility_public')) {
            return " AND {$alias}.visibility_public = 1 ";
        }
        return '';
    }
}

if (!function_exists('ja_tracer_question_templates')) {
    function ja_tracer_question_templates(): array
    {
        return [
            'general' => [
                'sesuai_jurusan' => 'Apakah kegiatan Anda saat ini sesuai dengan jurusan saat di SMK?',
                'kegiatan_lain' => 'Apa kegiatan lain yang sedang Anda jalani saat ini?',
            ],
            'bekerja' => [
                'lokasi_kerja' => 'Di mana lokasi kerja Anda saat ini?',
                'sistem_kerja' => 'Sistem kerja Anda seperti apa? (WFO / WFH / Hybrid / Shift)',
                'perkembangan_karier' => 'Bagaimana perkembangan kerja Anda sejauh ini?',
                'tantangan_kerja' => 'Apa tantangan terbesar yang Anda hadapi di pekerjaan?',
                'skill_utama' => 'Skill apa yang paling sering Anda pakai atau kembangkan?',
            ],
            'wirausaha' => [
                'target_pasar' => 'Siapa target pasar utama usaha Anda?',
                'media_promosi' => 'Promosi atau penjualan paling sering lewat apa?',
                'perkembangan_usaha' => 'Bagaimana perkembangan usaha Anda saat ini?',
                'tantangan_usaha' => 'Apa tantangan terbesar dalam menjalankan usaha?',
                'tim_usaha' => 'Usaha ini dijalankan sendiri atau bersama tim?',
            ],
            'kuliah' => [
                'jenis_kampus' => 'Kampus Anda termasuk PTN, PTS, politeknik, atau lainnya?',
                'jalur_masuk' => 'Anda masuk lewat jalur apa?',
                'kota_kampus' => 'Kampus Anda berada di kota mana?',
                'fokus_belajar' => 'Hal apa yang sedang paling Anda fokuskan di perkuliahan?',
                'organisasi' => 'Apakah Anda ikut organisasi, magang, atau kegiatan kampus lainnya?',
            ],
            'selesai_kuliah' => [
                'jenis_kampus' => 'Kampus Anda termasuk PTN, PTS, politeknik, atau lainnya?',
                'fokus_studi' => 'Bidang atau topik apa yang paling Anda tekuni saat kuliah?',
                'kota_kampus' => 'Kampus Anda berada di kota mana?',
                'aktivitas_setelah_lulus' => 'Setelah lulus, aktivitas utama Anda sekarang apa?',
                'rencana_depan' => 'Apa rencana atau target Anda setelah lulus?',
            ],
        ];
    }
}

if (!function_exists('ja_tracer_empty_payload')) {
    function ja_tracer_empty_payload(): array
    {
        $templates = ja_tracer_question_templates();
        $payload = [
            'format' => 'ja_tracer_v2',
            'general' => [
                'sesuai_jurusan' => '',
                'kegiatan_lain' => '',
            ],
            'detail' => [],
        ];

        foreach (['bekerja', 'wirausaha', 'kuliah', 'selesai_kuliah'] as $jenis) {
            $payload['detail'][$jenis] = [];
            foreach ($templates[$jenis] as $key => $label) {
                $payload['detail'][$jenis][$key] = '';
            }
        }

        return $payload;
    }
}

if (!function_exists('ja_decode_tracer_payload')) {
    function ja_decode_tracer_payload(array $jawaban): array
    {
        $payload = ja_tracer_empty_payload();
        $raw = trim((string) ($jawaban['p1'] ?? ''));

        if ($raw !== '' && str_starts_with($raw, '{')) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded) && ($decoded['format'] ?? '') === 'ja_tracer_v2') {
                if (isset($decoded['general']) && is_array($decoded['general'])) {
                    foreach ($payload['general'] as $key => $default) {
                        $payload['general'][$key] = trim((string) ($decoded['general'][$key] ?? ''));
                    }
                }
                if (isset($decoded['detail']) && is_array($decoded['detail'])) {
                    foreach ($payload['detail'] as $jenis => $rows) {
                        if (!isset($decoded['detail'][$jenis]) || !is_array($decoded['detail'][$jenis])) {
                            continue;
                        }
                        foreach ($rows as $key => $default) {
                            $payload['detail'][$jenis][$key] = trim((string) ($decoded['detail'][$jenis][$key] ?? ''));
                        }
                    }
                }
                return $payload;
            }
        }

        $payload['general']['sesuai_jurusan'] = trim((string) ($jawaban['p1'] ?? ''));
        $payload['general']['kegiatan_lain'] = trim((string) ($jawaban['p2'] ?? ''));
        return $payload;
    }
}

if (!function_exists('ja_save_tracer_payload')) {
    function ja_save_tracer_payload(mysqli $conn, int $alumniId, array $payload): bool
    {
        $payload['format'] = 'ja_tracer_v2';
        $json = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return ja_save_tracer_answers($conn, $alumniId, $json ?: '', '');
    }
}

if (!function_exists('ja_merge_tracer_payload_from_post')) {
    function ja_merge_tracer_payload_from_post(array $payload, string $jenis, array $post): array
    {
        $templates = ja_tracer_question_templates();
        $payload['general']['sesuai_jurusan'] = trim((string) ($post['general_sesuai_jurusan'] ?? ''));
        $payload['general']['kegiatan_lain'] = trim((string) ($post['general_kegiatan_lain'] ?? ''));

        if (isset($templates[$jenis])) {
            foreach ($templates[$jenis] as $key => $label) {
                $field = 'detail_' . $jenis . '_' . $key;
                $payload['detail'][$jenis][$key] = trim((string) ($post[$field] ?? ''));
            }
        }

        return $payload;
    }
}

if (!function_exists('ja_tracer_detail_items')) {
    function ja_tracer_detail_items(array $payload, string $jenis): array
    {
        $templates = ja_tracer_question_templates();
        $items = [];
        if (!isset($templates[$jenis])) {
            return $items;
        }

        foreach ($templates[$jenis] as $key => $label) {
            $value = trim((string) ($payload['detail'][$jenis][$key] ?? ''));
            if ($value !== '') {
                $items[] = ['label' => $label, 'value' => $value];
            }
        }

        return $items;
    }
}

if (!function_exists('ja_status_label')) {
    function ja_status_label(string $jenis): string
    {
        $map = [
            'bekerja' => 'Bekerja',
            'wirausaha' => 'Wirausaha',
            'kuliah' => 'Kuliah',
            'selesai_kuliah' => 'Selesai Kuliah',
        ];
        return $map[$jenis] ?? ucwords(str_replace('_', ' ', $jenis));
    }
}
