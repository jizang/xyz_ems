<?php
require 'db.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // 1. 接收表單資料
    $emp_id = $_POST['emp_id'] ?? '';
    $name = $_POST['name'] ?? '';
    $gender = $_POST['gender'] ?? 'Other';
    $department = $_POST['department'] ?? '';
    $position = $_POST['position'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $email = $_POST['email'] ?? '';
    $hire_date = $_POST['hire_date'] ?? date('Y-m-d');

    // 2. 處理大頭貼上傳 (單檔)
    $avatar_path = null;
    if (!empty($_FILES['avatar']['name'])) {
        $ext = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        if (in_array($ext, $allowed)) {
            // 確保資料夾存在
            if (!is_dir('uploads/avatars')) mkdir('uploads/avatars', 0777, true);
            
            $new_name = 'avatar_' . time() . '_' . rand(100,999) . '.' . $ext;
            $target = 'uploads/avatars/' . $new_name;
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $target)) {
                $avatar_path = $target;
            }
        }
    }

    // 3. 寫入員工資料庫
    try {
        $sql = "INSERT INTO employees (emp_id, name, gender, department, position, phone, email, hire_date, avatar_path) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$emp_id, $name, $gender, $department, $position, $phone, $email, $hire_date, $avatar_path]);
        
        $employee_id = $pdo->lastInsertId(); // 取得剛新增的 ID

        // 4. 處理附件檔案上傳 (多檔)
        if (!empty($_FILES['files']['name'][0])) {
            if (!is_dir('uploads/files')) mkdir('uploads/files', 0777, true);
            
            $count = count($_FILES['files']['name']);
            $sql_file = "INSERT INTO employee_attachments (employee_id, file_name, file_path, file_type, file_size) VALUES (?, ?, ?, ?, ?)";
            $stmt_file = $pdo->prepare($sql_file);

            for ($i = 0; $i < $count; $i++) {
                if ($_FILES['files']['error'][$i] === 0) {
                    $fileName = $_FILES['files']['name'][$i];
                    $fileTmp = $_FILES['files']['tmp_name'][$i];
                    $fileType = $_FILES['files']['type'][$i];
                    $fileSize = $_FILES['files']['size'][$i];
                    
                    // 重新命名：時間戳_原始檔名
                    $newFileName = time() . '_' . $fileName;
                    $targetPath = 'uploads/files/' . $newFileName;

                    if (move_uploaded_file($fileTmp, $targetPath)) {
                        $stmt_file->execute([$employee_id, $fileName, $targetPath, $fileType, $fileSize]);
                    }
                }
            }
        }

        // 成功後導回首頁
        header("Location: index.php");
        exit;

    } catch (PDOException $e) {
        $error = "新增失敗 (可能是員工編號重複): " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>新增員工 - EMS</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <div class="container">
        <header>
            <h1>新增員工資料</h1>
            <a href="index.php" class="btn btn-outline">← 返回列表</a>
        </header>

        <?php if($error): ?>
            <div style="color: var(--jp-accent); background: #fee; padding: 10px; margin-bottom: 20px; border-radius: 4px;">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="form-container">
            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">員工編號 <span style="color:red">*</span></label>
                    <input type="text" name="emp_id" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">姓名 <span style="color:red">*</span></label>
                    <input type="text" name="name" class="form-input" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">部門 <span style="color:red">*</span></label>
                    <input type="text" name="department" class="form-input" placeholder="例如：開發部" required>
                </div>
                <div class="form-group">
                    <label class="form-label">職稱 <span style="color:red">*</span></label>
                    <input type="text" name="position" class="form-input" placeholder="例如：工程師" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">性別</label>
                    <select name="gender" class="form-input">
                        <option value="Male">男</option>
                        <option value="Female">女</option>
                        <option value="Other" selected>其他</option>
                    </select>
                </div>
                <div class="form-group">
                    <label class="form-label">入職日期 <span style="color:red">*</span></label>
                    <input type="date" name="hire_date" class="form-input" required>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label class="form-label">電子信箱 <span style="color:red">*</span></label>
                    <input type="email" name="email" class="form-input" required>
                </div>
                <div class="form-group">
                    <label class="form-label">聯絡電話</label>
                    <input type="text" name="phone" class="form-input">
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">大頭貼 (JPG, PNG)</label>
                <input type="file" name="avatar" class="form-input" accept="image/*">
            </div>

            <div class="form-group">
                <label class="form-label">相關附件 (履歷、證照等，可多選)</label>
                <div class="file-drop-area" onclick="document.getElementById('fileInput').click()">
                    <span style="font-size: 24px;">📎</span><br>
                    點擊此處選擇檔案 (PDF, DOCX, JPG, PNG)
                </div>
                <input type="file" id="fileInput" name="files[]" multiple style="display:none" onchange="alert('已選取 ' + this.files.length + ' 個檔案')">
            </div>

            <div style="text-align: right; margin-top: 30px;">
                <button type="submit" class="btn btn-primary" style="padding: 12px 40px;">儲存資料</button>
            </div>
        </form>
    </div>
</body>
</html>