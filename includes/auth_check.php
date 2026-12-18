<?php
require_once __DIR__ . '/../config/koneksi.php';

// Pastikan sesi mengarah ke akun aktif sebelum menampilkan halaman yang memerlukan login.
if (!isset($_SESSION['user_id'])) {
    header('Location: ' . app_base_path() . '/auth/login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$stmt = mysqli_prepare(
    $conn,
    'SELECT u.id, u.email, u.password_hash, u.role, u.account_status, u.deleted_at,
            u.last_login_at, u.last_activity_at, u.created_at,
            p.full_name, p.age,
            h.blood_type, h.blood_pressure, h.allergy, h.height_cm, h.weight_kg, h.waist_cm
     FROM users u
     INNER JOIN user_profiles p ON p.user_id = u.id
     INNER JOIN health_profiles h ON h.user_id = u.id
     WHERE u.id = ?
     LIMIT 1'
);
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$currentUser = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$currentUser) {
    session_unset();
    session_destroy();
    header('Location: ' . app_base_path() . '/auth/login.php');
    exit;
}

// Nama pendek dibuat dari nama lengkap, bukan disimpan sebagai kolom akun terpisah.
$nameParts = preg_split('/\s+/', trim($currentUser['full_name']));
$currentUser['name'] = $nameParts[0] ?? '';

if ($currentUser['account_status'] !== 'active') {
    session_unset();
    session_destroy();
    header('Location: ' . app_base_path() . '/auth/login.php?account=inactive');
    exit;
}

// Batasi pembaruan waktu aktivitas agar navigasi biasa tidak menulis ke database setiap permintaan.
$activityStmt = mysqli_prepare(
    $conn,
    'UPDATE users
     SET last_activity_at = NOW()
     WHERE id = ?
       AND (last_activity_at IS NULL OR last_activity_at < DATE_SUB(NOW(), INTERVAL 5 MINUTE))'
);
mysqli_stmt_bind_param($activityStmt, 'i', $uid);
mysqli_stmt_execute($activityStmt);
mysqli_stmt_close($activityStmt);

function get_user_metrics(mysqli $conn, array $user, ?string $date = null): array {
    $uid = (int)$user['id'];
    if ($date === null) {
        $todayResult = mysqli_query($conn, 'SELECT CURDATE() AS today');
        $date = mysqli_fetch_assoc($todayResult)['today'];
    }

    $activityMins = 0;
    $activityCount = 0;
    $sleepHours = 0.0;
    $calories = 0;

    $habitStmt = mysqli_prepare($conn, 'SELECT category, value_num FROM habits WHERE user_id = ? AND log_date = ?');
    mysqli_stmt_bind_param($habitStmt, 'is', $uid, $date);
    mysqli_stmt_execute($habitStmt);
    $res = mysqli_stmt_get_result($habitStmt);
    while ($row = mysqli_fetch_assoc($res)) {
        if ($row['category'] === 'Aktivitas Fisik') {
            $activityMins += (float)$row['value_num'];
            $activityCount++;
        } elseif ($row['category'] === 'Tidur') {
            $sleepHours += (float)$row['value_num'];
        } elseif ($row['category'] === 'Nutrisi') {
            $calories += (float)$row['value_num'];
        }
    }
    mysqli_stmt_close($habitStmt);

    $medStmt = mysqli_prepare(
        $conn,
        'SELECT COUNT(*) AS total,
                COALESCE(SUM(CASE WHEN EXISTS (
                    SELECT 1 FROM medication_logs ml
                    WHERE ml.medication_id = m.id
                      AND ml.user_id = m.user_id
                      AND ml.dose_date = ?
                      AND ml.taken = 1
                ) THEN 1 ELSE 0 END), 0) AS taken_cnt
         FROM medications m
         WHERE m.user_id = ?'
    );
    mysqli_stmt_bind_param($medStmt, 'si', $date, $uid);
    mysqli_stmt_execute($medStmt);
    $medRes = mysqli_stmt_get_result($medStmt);
    $medRow = mysqli_fetch_assoc($medRes);
    mysqli_stmt_close($medStmt);
    $totalMeds = (int)$medRow['total'];
    $takenMeds = (int)$medRow['taken_cnt'];
    $medPct = $totalMeds > 0 ? (int)round(($takenMeds / $totalMeds) * 100) : 100;

    $waterStmt = mysqli_prepare($conn, 'SELECT glasses FROM water_logs WHERE user_id = ? AND log_date = ? LIMIT 1');
    mysqli_stmt_bind_param($waterStmt, 'is', $uid, $date);
    mysqli_stmt_execute($waterStmt);
    $waterRow = mysqli_fetch_assoc(mysqli_stmt_get_result($waterStmt));
    mysqli_stmt_close($waterStmt);
    $waterGlasses = $waterRow ? (int)$waterRow['glasses'] : 0;

    // Bandingkan data dengan target harian untuk mendapat skor 0-1: aktivitas 45 menit,
    // tidur 8 jam, air 8 gelas, serta obat sesuai jumlah jadwal yang diminum.
    // Skor tiap komponen maksimal 1 (100%); hasil yang melebihi target tetap bernilai 1.
    // Jika tidak ada jadwal obat, skor obat dianggap 1 agar tidak mengurangi nilai.
    // Nilai wellnessPct adalah rata-rata empat skor dalam persen, dibulatkan ke bilangan bulat.
    $actScore = min(1.0, $activityMins / 45.0);
    $sleepScore = min(1.0, $sleepHours / 8.0);
    $waterScore = min(1.0, $waterGlasses / 8.0);
    $medScore = $totalMeds > 0 ? ($takenMeds / $totalMeds) : 1.0;
    $wellnessPct = (int)round((($actScore + $sleepScore + $waterScore + $medScore) / 4.0) * 100);

    return [
        'activityMins' => $activityMins,
        'activityCount' => $activityCount,
        'sleepHours' => $sleepHours,
        'calories' => $calories,
        'waterGlasses' => $waterGlasses,
        'totalMeds' => $totalMeds,
        'takenMeds' => $takenMeds,
        'medPct' => $medPct,
        'wellnessPct' => $wellnessPct,
    ];
}

function render_pagination(int $total, int $currentPage, int $perPage, string $pageUrl, string $paramName, string $unitLabel): string {
    if ($total <= $perPage) return '';
    // Batasi nomor halaman agar tautan tetap berada dalam rentang halaman yang tersedia.
    $totalPages = (int)ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $start = ($currentPage - 1) * $perPage + 1;
    $end = min($currentPage * $perPage, $total);

    $html = '<div class="pagination-bar">';
    $html .= '<span class="pagination-info">Menampilkan ' . $start . '–' . $end . ' dari ' . $total . ' ' . e($unitLabel) . '</span>';
    $html .= '<div class="pagination-controls">';

    $prevDisabled = $currentPage <= 1 ? 'disabled' : '';
    $previousPage = $currentPage - 1;
    $prevHref = $currentPage > 1 ? $pageUrl . '&' . $paramName . '=' . $previousPage : '#';
    $html .= '<a class="page-btn ' . $prevDisabled . '" href="' . e($prevHref) . '">&lsaquo;</a>';

    for ($p = 1; $p <= $totalPages; $p++) {
        $active = $p === $currentPage ? 'active' : '';
        $html .= '<a class="page-btn ' . $active . '" href="' . e($pageUrl . '&' . $paramName . '=' . $p) . '">' . $p . '</a>';
    }

    $nextDisabled = $currentPage >= $totalPages ? 'disabled' : '';
    $nextPage = $currentPage + 1;
    $nextHref = $currentPage < $totalPages ? $pageUrl . '&' . $paramName . '=' . $nextPage : '#';
    $html .= '<a class="page-btn ' . $nextDisabled . '" href="' . e($nextHref) . '">&rsaquo;</a>';
    $html .= '</div></div>';
    return $html;
}
