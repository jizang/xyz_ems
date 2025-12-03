<?php
// db.php
$host = 'localhost';
$db   = 'ems_lite_db';
$user = 'root';
$pass = ''; // [注意] 請輸入你的資料庫密碼，XAMPP 預設通常為空字串
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // 開啟錯誤回報
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,       // 預設回傳關聯陣列
    PDO::ATTR_EMULATE_PREPARES   => false,                  // 關閉模擬預處理 (安全性)
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    die("資料庫連線失敗: " . $e->getMessage());
}

/**
 * 輔助函式：HTML 跳脫 (防止 XSS)
 */
function h($str) {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}
?>