<?php
require 'db.php';

$id = $_GET['id'] ?? null;        // 附件 ID
$emp_id = $_GET['emp_id'] ?? null; // 員工 ID (用於導回)

if ($id) {
    // 1. 查出檔案路徑
    $stmt = $pdo->prepare("SELECT file_path FROM employee_attachments WHERE id = ?");
    $stmt->execute([$id]);
    $file = $stmt->fetch();

    // 2. 刪除實體檔案與 DB
    if ($file) {
        if (file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
        $pdo->prepare("DELETE FROM employee_attachments WHERE id = ?")->execute([$id]);
    }
}

if ($emp_id) {
    header("Location: edit.php?id=" . $emp_id);
} else {
    header("Location: index.php");
}