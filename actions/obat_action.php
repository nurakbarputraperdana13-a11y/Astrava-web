<?php
require_once __DIR__ . '/../includes/auth_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../index.php?page=obat');
    exit;
}

$action = $_POST['action'] ?? '';

if ($action === 'create' || $action === 'update') {
    $name = trim($_POST['name'] ?? '');
    $medTime = trim($_POST['med_time'] ?? '08:00');
    $dosage = trim($_POST['dosage'] ?? '');

    if ($name !== '' && $dosage !== '') {
        if ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            $stmt = mysqli_prepare($conn, 'UPDATE medications SET name = ?, med_time = ?, dosage = ? WHERE id = ? AND user_id = ?');
            mysqli_stmt_bind_param($stmt, 'sssii', $name, $medTime, $dosage, $id, $uid);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Jadwal obat "' . $name . '" diperbarui.');
        } else {
            $stmt = mysqli_prepare($conn, 'INSERT INTO medications (user_id, name, med_time, dosage, taken) VALUES (?, ?, ?, ?, 0)');
            mysqli_stmt_bind_param($stmt, 'isss', $uid, $name, $medTime, $dosage);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
            set_flash('Jadwal obat "' . $name . '" disimpan.');
        }
    }
    header('Location: ../index.php?page=obat');
    exit;
}

if ($action === 'delete') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'DELETE FROM medications WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    set_flash('Jadwal obat dihapus.');
    header('Location: ../index.php?page=obat');
    exit;
}

if ($action === 'mark_taken') {
    $id = (int)($_POST['id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT * FROM medications WHERE id = ? AND user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $id, $uid);
    mysqli_stmt_execute($stmt);
    $med = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($med) {
        $upd = mysqli_prepare($conn, 'UPDATE medications SET taken = 1 WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($upd, 'ii', $id, $uid);
        mysqli_stmt_execute($upd);
        mysqli_stmt_close($upd);

        $ins = mysqli_prepare($conn, 'INSERT INTO medication_history (user_id, medication_id, name, dosage, med_time) VALUES (?, ?, ?, ?, ?)');
        mysqli_stmt_bind_param($ins, 'iisss', $uid, $id, $med['name'], $med['dosage'], $med['med_time']);
        mysqli_stmt_execute($ins);
        mysqli_stmt_close($ins);

        set_flash($med['name'] . ' ditandai sudah diminum & masuk ke riwayat.');
    }
    header('Location: ../index.php?page=obat');
    exit;
}

if ($action === 'restore') {
    $historyId = (int)($_POST['history_id'] ?? 0);
    $stmt = mysqli_prepare($conn, 'SELECT * FROM medication_history WHERE id = ? AND user_id = ? LIMIT 1');
    mysqli_stmt_bind_param($stmt, 'ii', $historyId, $uid);
    mysqli_stmt_execute($stmt);
    $hist = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if ($hist) {
        $medId = (int)($hist['medication_id'] ?? 0);
        if ($medId > 0) {
            $upd = mysqli_prepare($conn, 'UPDATE medications SET taken = 0 WHERE id = ? AND user_id = ?');
            mysqli_stmt_bind_param($upd, 'ii', $medId, $uid);
            mysqli_stmt_execute($upd);
            $affected = mysqli_stmt_affected_rows($upd);
            mysqli_stmt_close($upd);
        } else {
            $affected = 0;
        }

        if ($affected === 0) {
            $ins = mysqli_prepare($conn, 'INSERT INTO medications (user_id, name, med_time, dosage, taken) VALUES (?, ?, ?, ?, 0)');
            mysqli_stmt_bind_param($ins, 'isss', $uid, $hist['name'], $hist['med_time'], $hist['dosage']);
            mysqli_stmt_execute($ins);
            mysqli_stmt_close($ins);
        }

        $del = mysqli_prepare($conn, 'DELETE FROM medication_history WHERE id = ? AND user_id = ?');
        mysqli_stmt_bind_param($del, 'ii', $historyId, $uid);
        mysqli_stmt_execute($del);
        mysqli_stmt_close($del);

        set_flash($hist['name'] . ' dikembalikan ke Jadwal Minum Obat.');
    }
    header('Location: ../index.php?page=obat');
    exit;
}

if ($action === 'delete_history') {
    $historyId = (int)($_POST['history_id'] ?? 0);
    $del = mysqli_prepare($conn, 'DELETE FROM medication_history WHERE id = ? AND user_id = ?');
    mysqli_stmt_bind_param($del, 'ii', $historyId, $uid);
    mysqli_stmt_execute($del);
    mysqli_stmt_close($del);
    set_flash('Catatan riwayat obat dihapus.');
    header('Location: ../index.php?page=obat');
    exit;
}

header('Location: ../index.php?page=obat');
exit;
