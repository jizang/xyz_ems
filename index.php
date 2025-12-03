<?php
require 'db.php';

// 取得搜尋關鍵字
$search = $_GET['search'] ?? '';

// 準備 SQL
$sql = "SELECT * FROM employees WHERE 
        name LIKE ? OR 
        emp_id LIKE ? OR 
        department LIKE ? 
        ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute(["%$search%", "%$search%", "%$search%"]);
$employees = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>員工列表 - EMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>EMS 員工管理系統</h1>
            <a href="create.php" class="btn btn-primary">＋ 新增員工</a>
        </header>

        <!-- 搜尋列 -->
        <form method="GET" class="search-box">
            <input type="text" name="search" class="form-input" placeholder="輸入姓名、員工編號或部門進行搜尋..." value="<?= h($search) ?>">
            <button type="submit" class="btn btn-primary">搜尋</button>
            <?php if($search): ?>
                <a href="index.php" class="btn btn-outline">清除</a>
            <?php endif; ?>
        </form>

        <!-- 資料列表 -->
        <div class="grid">
            <?php foreach ($employees as $emp): ?>
            <div class="card">
                <div class="card-top">
                    <div class="avatar">
                        <?php 
                            // 1. 檢查資料庫是否有路徑
                            // 2. 檢查伺服器上該路徑的檔案是否真的存在
                            if (!empty($emp['avatar_path']) && file_exists($emp['avatar_path'])): 
                        ?>
                            <img src="<?= h($emp['avatar_path']) ?>" alt="Avatar">
                        <?php else: ?>
                            <!-- 如果沒有圖片，或是圖片找不到，就顯示名字的第一個字 -->
                            <?= mb_substr($emp['name'], 0, 1, 'UTF-8') ?>
                        <?php endif; ?>
                    </div>
                    <div>
                        <div class="emp-name"><?= h($emp['name']) ?></div>
                        <div class="emp-role"><?= h($emp['position']) ?> | <?= h($emp['department']) ?></div>
                    </div>
                </div>

                <div class="emp-details">
                    <p><strong>編號：</strong> <?= h($emp['emp_id']) ?></p>
                    <p><strong>信箱：</strong> <?= h($emp['email']) ?></p>
                    <p><strong>入職：</strong> <?= h($emp['hire_date']) ?></p>
                </div>

                <div class="card-actions">
                    <a href="edit.php?id=<?= $emp['id'] ?>" class="btn btn-outline btn-sm">編輯詳情</a>
                    <a href="delete.php?id=<?= $emp['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('確定要刪除 <?= h($emp['name']) ?> 的資料嗎？此動作無法復原。')">刪除</a>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <?php if(count($employees) === 0): ?>
            <div style="text-align: center; color: #888; margin-top: 50px;">
                <p>查無相關員工資料。</p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>