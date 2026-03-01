<?php
session_start();
require "includes/db.php";

if (!isset($_SESSION["admin_id"])) {
    header("Location: admin_login.php");
    exit;
}

$range = isset($_GET['range']) ? $_GET['range'] : 'today';

if ($range === 'week') {
    $where = "a.created_at >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
    $filename_suffix = 'last7days';
} elseif ($range === 'month') {
    $where = "a.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)";
    $filename_suffix = 'last30days';
} else {
    $where = "DATE(a.created_at) = CURDATE()";
    $filename_suffix = 'today';
}

$stmt = $pdo->prepare("
    SELECT m.name, m.phone, a.created_at
    FROM attendance a
    JOIN members m ON a.member_id = m.id
    WHERE $where
    ORDER BY a.created_at DESC
");
$stmt->execute();
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

ob_clean();
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="attendance_' . $filename_suffix . '_' . date('Y-m-d_His') . '.csv"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');

fputcsv($output, ['Name', 'Phone', 'Date', 'Time']);

if (!empty($rows)) {
    foreach ($rows as $row) {
        fputcsv($output, [
            $row['name'],
            $row['phone'],
            date('Y-m-d', strtotime($row['created_at'])),
            date('h:i A', strtotime($row['created_at']))
        ]);
    }
}

fclose($output);
exit;
?>