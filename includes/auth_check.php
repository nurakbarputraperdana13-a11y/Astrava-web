<?php
require_once __DIR__ . '/../config/koneksi.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: auth/login.php');
    exit;
}

$uid = (int)$_SESSION['user_id'];
$stmt = mysqli_prepare($conn, 'SELECT * FROM users WHERE id = ? LIMIT 1');
mysqli_stmt_bind_param($stmt, 'i', $uid);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
$currentUser = mysqli_fetch_assoc($res);
mysqli_stmt_close($stmt);

if (!$currentUser) {
    session_unset();
    session_destroy();
    header('Location: auth/login.php');
    exit;
}

function get_user_metrics(mysqli $conn, array $user): array {
    $uid = (int)$user['id'];
    $activityMins = 0;
    $activityCount = 0;
    $sleepHours = 0.0;
    $calories = 0;

    $res = mysqli_query($conn, "SELECT category, value_num FROM habits WHERE user_id = {$uid} AND log_date = CURDATE()");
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

    $medRes = mysqli_query($conn, "SELECT COUNT(*) AS total, COALESCE(SUM(taken), 0) AS taken_cnt FROM medications WHERE user_id = {$uid}");
    $medRow = mysqli_fetch_assoc($medRes);
    $totalMeds = (int)$medRow['total'];
    $takenMeds = (int)$medRow['taken_cnt'];
    $medPct = $totalMeds > 0 ? (int)round(($takenMeds / $totalMeds) * 100) : 100;

    $actScore = min(1.0, $activityMins / 45.0);
    $sleepScore = min(1.0, $sleepHours / 8.0);
    $waterScore = min(1.0, ((int)$user['water_glasses']) / 8.0);
    $medScore = $totalMeds > 0 ? ($takenMeds / $totalMeds) : 1.0;
    $wellnessPct = (int)round((($actScore + $sleepScore + $waterScore + $medScore) / 4.0) * 100);

    return [
        'activityMins' => $activityMins,
        'activityCount' => $activityCount,
        'sleepHours' => $sleepHours,
        'calories' => $calories,
        'totalMeds' => $totalMeds,
        'takenMeds' => $takenMeds,
        'medPct' => $medPct,
        'wellnessPct' => $wellnessPct,
    ];
}

function render_pagination(int $total, int $currentPage, int $perPage, string $pageUrl, string $paramName, string $unitLabel): string {
    if ($total <= $perPage) return '';
    $totalPages = (int)ceil($total / $perPage);
    $currentPage = max(1, min($currentPage, $totalPages));
    $start = ($currentPage - 1) * $perPage + 1;
    $end = min($currentPage * $perPage, $total);

    $html = '<div class="pagination-bar">';
    $html .= '<span class="pagination-info">Menampilkan ' . $start . '–' . $end . ' dari ' . $total . ' ' . e($unitLabel) . '</span>';
    $html .= '<div class="pagination-controls">';

    $prevDisabled = $currentPage <= 1 ? 'disabled' : '';
    $prevHref = $currentPage > 1 ? $pageUrl . '&' . $paramName . '=' . ($currentPage - 1) : '#';
    $html .= '<a class="page-btn ' . $prevDisabled . '" href="' . e($prevHref) . '">&lsaquo;</a>';

    for ($p = 1; $p <= $totalPages; $p++) {
        $active = $p === $currentPage ? 'active' : '';
        $html .= '<a class="page-btn ' . $active . '" href="' . e($pageUrl . '&' . $paramName . '=' . $p) . '">' . $p . '</a>';
    }

    $nextDisabled = $currentPage >= $totalPages ? 'disabled' : '';
    $nextHref = $currentPage < $totalPages ? $pageUrl . '&' . $paramName . '=' . ($currentPage + 1) : '#';
    $html .= '<a class="page-btn ' . $nextDisabled . '" href="' . e($nextHref) . '">&rsaquo;</a>';
    $html .= '</div></div>';
    return $html;
}
