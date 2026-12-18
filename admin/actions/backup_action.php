<?php
require_once __DIR__ . '/../../includes/admin_check.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Metode tidak diizinkan.');
}

require_csrf_token();

$redirectToDashboard = static function (string $message, string $type = 'success'): void {
    $_SESSION['admin_flash'] = ['message' => $message, 'type' => $type];
    header('Location: ../index.php?page=dashboard', true, 303);
    exit;
};

$backupDirectory = __DIR__ . '/../../config/backup';
$defaultsFile = null;
$partialBackupPath = null;
$message = '';
$messageType = 'success';

try {
    if (!function_exists('proc_open')) {
        throw new RuntimeException('PHP tidak mengizinkan proses backup dijalankan.');
    }
    if (!is_dir($backupDirectory) || !is_writable($backupDirectory)) {
        throw new RuntimeException('Folder backup tidak tersedia atau tidak dapat ditulis.');
    }

    $dumpExecutable = getenv('MYSQLDUMP_PATH');
    if ($dumpExecutable !== false && $dumpExecutable !== '') {
        if (!is_file($dumpExecutable)) {
            throw new RuntimeException('Lokasi mysqldump pada MYSQLDUMP_PATH tidak ditemukan.');
        }
    } else {
        $dumpExecutable = 'mysqldump';
        $searchDirectory = __DIR__;
        while ($searchDirectory !== dirname($searchDirectory)) {
            $mysqlDirectory = $searchDirectory . DIRECTORY_SEPARATOR . 'bin'
                . DIRECTORY_SEPARATOR . 'mysql';
            $candidates = glob(
                $mysqlDirectory . DIRECTORY_SEPARATOR . '*' . DIRECTORY_SEPARATOR
                . 'bin' . DIRECTORY_SEPARATOR . 'mysqldump.exe'
            );
            if ($candidates !== false && $candidates !== []) {
                sort($candidates, SORT_NATURAL);
                $dumpExecutable = $candidates[count($candidates) - 1];
                break;
            }
            $searchDirectory = dirname($searchDirectory);
        }
    }

    $escapeOptionValue = static function (string $value): string {
        if (preg_match('/[\r\n]/', $value)) {
            throw new RuntimeException('Konfigurasi koneksi database tidak valid untuk backup.');
        }
        return '"' . addcslashes($value, "\\\"") . '"';
    };

    $defaultsFile = tempnam(sys_get_temp_dir(), 'astrava-mysql-');
    if ($defaultsFile === false) {
        throw new RuntimeException('File konfigurasi sementara tidak dapat dibuat.');
    }
    $defaultsContent = "[client]\n"
        . 'host=' . $escapeOptionValue($GLOBALS['DB_HOST']) . "\n"
        . 'user=' . $escapeOptionValue($GLOBALS['DB_USER']) . "\n"
        . 'password=' . $escapeOptionValue($GLOBALS['DB_PASS']) . "\n"
        . "default-character-set=utf8mb4\n";
    if (file_put_contents($defaultsFile, $defaultsContent, LOCK_EX) === false) {
        throw new RuntimeException('Konfigurasi sementara untuk backup tidak dapat ditulis.');
    }
    chmod($defaultsFile, 0600);

    $backupName = 'backup_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.sql';
    $backupPath = $backupDirectory . DIRECTORY_SEPARATOR . $backupName;
    $partialBackupPath = $backupPath . '.tmp';
    $command = [
        $dumpExecutable,
        '--defaults-extra-file=' . $defaultsFile,
        '--single-transaction',
        '--routines',
        '--triggers',
        '--events',
        '--databases',
        $GLOBALS['DB_NAME'],
    ];
    $process = proc_open(
        $command,
        [
            0 => ['pipe', 'r'],
            1 => ['file', $partialBackupPath, 'wb'],
            2 => ['pipe', 'w'],
        ],
        $pipes,
        null,
        null,
        ['bypass_shell' => true]
    );
    if (!is_resource($process)) {
        throw new RuntimeException('Proses mysqldump tidak dapat dijalankan.');
    }

    fclose($pipes[0]);
    $errorOutput = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    $exitCode = proc_close($process);
    $partialBackupSize = is_file($partialBackupPath) ? filesize($partialBackupPath) : false;

    if ($exitCode !== 0 || $partialBackupSize === false || $partialBackupSize === 0) {
        if (is_string($errorOutput) && trim($errorOutput) !== '') {
            error_log('ASTRAVA database backup failed: ' . trim($errorOutput));
        }
        throw new RuntimeException('Backup gagal dijalankan. Periksa konfigurasi database dan mysqldump.');
    }
    if (!rename($partialBackupPath, $backupPath)) {
        throw new RuntimeException('File backup selesai dibuat tetapi tidak dapat disimpan.');
    }

    $partialBackupPath = null;
    $backupSize = filesize($backupPath);
    $message = 'Backup berhasil disimpan: ' . $backupName . ' ('
        . number_format(($backupSize === false ? 0 : $backupSize) / 1048576, 2) . ' MB).';
} catch (RuntimeException $exception) {
    $message = $exception->getMessage();
    $messageType = 'error';
    error_log('ASTRAVA database backup failed: ' . $message);
} finally {
    foreach ([$partialBackupPath, $defaultsFile] as $temporaryPath) {
        if (is_string($temporaryPath) && is_file($temporaryPath) && !unlink($temporaryPath)) {
            error_log('ASTRAVA could not remove temporary backup file: ' . $temporaryPath);
        }
    }
}

$redirectToDashboard($message, $messageType);
