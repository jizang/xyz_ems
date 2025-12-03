<?php
require 'db.php';

$id = $_GET['id'] ?? null;
if (!$id) die("無效的 ID");

// 1. 讀取員工現有資料
$stmt = $pdo->prepare("SELECT * FROM employees WHERE id = ?");
$stmt->execute([$id]);
$emp = $stmt->fetch();
if (!$emp) die("找不到員工資料");

// 2. 讀取現有附件
$stmt_files = $pdo->prepare("SELECT * FROM employee_attachments WHERE employee_id = ?");
$stmt_files->execute([$id]);
$files = $stmt_files->fetchAll();

// 3. 處理表單提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 更新基本資料
    $sql = "UPDATE employees SET name=?, gender=?, department=?, position=?, phone=?, email=?, hire_date=? WHERE id=?";
    $stmt_update = $pdo->prepare($sql);
    $stmt_update->execute([
        $_POST['name'], $_POST['gender'], $_POST['department'], $_POST['position'], 
        $_POST['phone'], $_POST['email'], $_POST['hire_date'], $id
    ]);

    // 更新大頭貼 (如果有上傳)
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $new_name = 'avatar_' . time() . '.' . $ext;
        $target = 'uploads/avatars/' . $new_name;
        
        if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
            // 刪除舊圖
            if ($emp['avatar_path'] && file_exists($emp['avatar_path'])) {
                unlink($emp['avatar_path']);
            }
            // 更新 DB
            $pdo->prepare("UPDATE employees SET avatar_path = ? WHERE id = ?")->execute([$target, $id]);
        }
    }

    // 新增附件 (如果有上傳)
    if (!empty($_FILES['files']['name'][0])) {
        if (!is_dir('uploads/files')) mkdir('uploads/files', 0777, true);
        $count = count($_FILES['files']['name']);
        $sql_file = "INSERT INTO employee_attachments (employee_id, file_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)";
        $stmt_file = $pdo->prepare($sql_file);

        for ($i = 0; $i < $count; $i++) {
            if ($_FILES['files']['error'][$i] === 0) {
                $fileName = $_FILES['files']['name'][$i];
                $targetPath = 'uploads/files/' . time() . '_' . $fileName;
                if (move_uploaded_file($_FILES['files']['tmp_name'][$i], $targetPath)) {
                    $stmt_file->execute([$id, $fileName, $targetPath, $_FILES['files']['type'][$i], $_FILES['files']['size'][$i]]);
                }
            }
        }
    }

    header("Location: edit.php?id=" . $id);
    exit;
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>編輯員工 - EMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>編輯：<?= h($emp['name']) ?></h1>
            <a href="index.php" class="btn btn-outline">← 返回列表</a>
        </header>

        <form method="POST" enctype="multipart/form-data" class="form-container">
            <!-- 唯讀欄位 -->
            <div class="form-group" style="background: #eee; padding: 10px; border-radius: 4px; margin-bottom: 20px;">
                <label class="form-label">系統 ID</label>
                <span><?= h($emp['id']) ?></span>
                <span style="margin: 0 10px;">|</span>
                <label class="form-label" style="display:inline;">員工編號</label>
                <span><?= h($emp['emp_id']) ?></span>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">姓名</label>
                    <input type="text" name="name" class="form-input" value="<?= h($emp['name']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">性別</label>
                    <select name="gender" class="form-input">
                        <option value="Male" <?= $emp['gender'] == 'Male' ? 'selected' : '' ?>>男</option>
                        <option value="Female" <?= $emp['gender'] == 'Female' ? 'selected' : '' ?>>女</option>
                        <option value="Other" <?= $emp['gender'] == 'Other' ? 'selected' : '' ?>>其他</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">部門</label>
                    <input type="text" name="department" class="form-input" value="<?= h($emp['department']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">職稱</label>
                    <input type="text" name="position" class="form-input" value="<?= h($emp['position']) ?>" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-input" value="<?= h($emp['email']) ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">電話</label>
                    <input type="text" name="phone" class="form-input" value="<?= h($emp['phone']) ?>">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">入職日期</label>
                <input type="date" name="hire_date" class="form-input" value="<?= h($emp['hire_date']) ?>" required>
            </div>

            <div class="form-group">
                <label class="form-label">更新大頭貼</label>
                <?php if ($emp['avatar_path']): ?>
                    <img src="<?= h($emp['avatar_path']) ?>" style="width: 50px; height: 50px; border-radius: 50%; vertical-align: middle; margin-right: 10px;">
                <?php endif; ?>
                <input type="file" name="avatar" class="form-input" style="width: auto; display: inline-block;">
            </div>

            <!-- 附件管理區 -->
            <div class="form-group">
                <label class="form-label">現有附件列表</label>
                <ul class="file-list">
                    <?php if (count($files) > 0): ?>
                        <?php foreach ($files as $f): ?>
                            <li>
                                <span>
                                    <a href="<?= h($f['file_path']) ?>" target="_blank" class="file-link">
                                        📄 <?= h($f['file_name']) ?>
                                    </a> 
                                    <span style="color: #999; font-size: 12px;">(<?= round($f['file_size']/1024, 1) ?> KB)</span>
                                </span>
                                <a href="delete_file.php?id=<?= $f['id'] ?>&emp_id=<?= $id ?>" class="file-del" onclick="return confirm('確定移除此附件？')">✕ 移除</a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li style="color: #999;">無附件</li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="form-group">
                <label class="form-label">上傳新附件 (可多選)</label>
                <input type="file" name="files[]" multiple class="form-input">
            </div>

            <div style="text-align: right; margin-top: 20px;">
                <button type="submit" class="btn btn-primary">更新資料</button>
            </div>
        </form>
    </div>
</body>
</html>