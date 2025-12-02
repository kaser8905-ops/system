<?php
// config/database.php

define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // غير هذا إلى اسم المستخدم الخاص بك
define('DB_PASSWORD', '');     // غير هذا إلى كلمة المرور الخاصة بك
define('DB_NAME', 'wahda_bank'); // غير هذا إلى اسم قاعدة البيانات الخاصة بك

// إنشاء اتصال
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// التحقق من الاتصال
if ($conn->connect_error) {
    die("فشل الاتصال بقاعدة البيانات: " . $conn->connect_error);
}

// تعيين ترميز الأحرف إلى UTF-8
$conn->set_charset("utf8mb4");
?>