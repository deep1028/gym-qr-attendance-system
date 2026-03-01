<?php

$host = 'localhost';
$dbname = "gym_system";
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Database connection failed: ".$e->getMessage());
}

// Ensure a unique constraint exists to prevent multiple check-ins per member per day.
// This attempts to add a generated DATE column `created_date` (from `created_at`) and
// a unique index on (member_id, created_date). It is safe to fail silently
// (e.g., table missing or older MySQL) — the app will continue to work.
try {
    // Check for generated column
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'created_date'");
    $stmt->execute([$dbname]);
    if ($stmt->fetchColumn() == 0) {
        // Add stored generated column from DATE(created_at)
        $pdo->exec("ALTER TABLE attendance ADD COLUMN created_date DATE GENERATED ALWAYS AS (DATE(created_at)) STORED");
    }

    // Check for unique index
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'attendance' AND INDEX_NAME = 'uniq_member_date'");
    $stmt->execute([$dbname]);
    if ($stmt->fetchColumn() == 0) {
        $pdo->exec("ALTER TABLE attendance ADD UNIQUE INDEX uniq_member_date (member_id, created_date)");
    }
} catch (PDOException $e) {
    // Not fatal: migration may fail if table doesn't exist or DB version doesn't support generated columns.
    // Leave a comment in the error log for diagnosis (if error logging is enabled).
    error_log('Attendance unique-index migration skipped: ' . $e->getMessage());
}