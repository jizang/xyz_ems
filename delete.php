<?php
require 'db.php';

$id = $_GET['id'] ?? null;
if ($id) {
    // 1. 刪除大頭貼檔案
    $stmt = $pdo->prepare("SELECT avatar_path FROM employees WHERE id = ?");
    $stmt->execute([$id]);
    $emp = $stmt->fetch();
    if ($emp && $emp['avatar_path'] && file_exists($emp['avatar_path'])) {
        unlink($emp['avatar_path']);
    }

    // 2. 刪除所有相關附件檔案
    $stmt_files = $pdo->prepare("SELECT file_path FROM employee_attachments WHERE employee_id = ?");
    $stmt_files->execute([$id]);
    while ($file = $stmt_files->fetch()) {
        if (file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }
    }

    // 3. 刪除資料庫紀錄 (因外鍵約束設為 CASCADE，附件表紀錄會自動刪除)
    $stmt_del = $pdo->prepare("DELETE FROM employees WHERE id = ?");
    $stmt_del->execute([$id]);
}

header("Location: index.php");
exit;