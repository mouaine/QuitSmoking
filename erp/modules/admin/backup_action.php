<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/functions.php';
requireRole(['ADMIN']);
verifyCsrf();

$pdo  = getDB();
$user = currentUser();
$type = $_POST['type'] ?? 'manual';

// Générer un script SQL de dump simple (sans exec)
$filename = 'backup_erp_' . date('Ymd_His') . '.sql';
$dir = __DIR__ . '/../../backups/';
if (!is_dir($dir)) mkdir($dir, 0755, true);
$filepath = $dir . $filename;

try {
    $tables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
    $sql = "-- ERP DR SUD Backup\n-- Date: " . date('Y-m-d H:i:s') . "\n-- Tables: " . count($tables) . "\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

    foreach ($tables as $table) {
        // Structure
        $create = $pdo->query("SHOW CREATE TABLE `$table`")->fetch();
        $sql .= "\n-- Table `$table`\nDROP TABLE IF EXISTS `$table`;\n" . $create['Create Table'] . ";\n\n";

        // Données
        $rows = $pdo->query("SELECT * FROM `$table`")->fetchAll();
        if (!empty($rows)) {
            $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
            $sql .= "INSERT INTO `$table` ($cols) VALUES\n";
            $vals = [];
            foreach ($rows as $r) {
                $escaped = array_map(fn($v) => $v === null ? 'NULL' : $pdo->quote($v), $r);
                $vals[] = '(' . implode(', ', $escaped) . ')';
            }
            $sql .= implode(",\n", $vals) . ";\n\n";
        }
    }
    $sql .= "\nSET FOREIGN_KEY_CHECKS=1;\n";

    file_put_contents($filepath, $sql);
    $size = filesize($filepath);

    $pdo->prepare("INSERT INTO backup_log (filename, size_bytes, type, created_by) VALUES (?,?,?,?)")
        ->execute([$filename, $size, strtoupper($type), $user['id']]);

    auditLog($user['id'], $user['username'], 'BACKUP', null, null, 'filename', '', $filename);

    // Téléchargement
    header('Content-Type: application/octet-stream');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . $size);
    readfile($filepath);
    exit;

} catch (Exception $e) {
    header('Location: index.php?tab=backup&error=' . urlencode($e->getMessage()));
    exit;
}
