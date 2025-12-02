<?php
// public/login.php
// هذا الملف يدير عملية تسجيل دخول المستخدمين إلى النظام.

$is_login_page = true;

// الترتيب الصحيح للتضمين
require_once __DIR__ . '/../config/database.php';            // 1. الاتصال بقاعدة البيانات
require_once __DIR__ . '/../config/functions.php';            // 2. الوظائف المساعدة العامة
require_once __DIR__ . '/../includes/session_management.php'; // 3. إدارة الجلسة
require_once __DIR__ . '/../config/auth.php';                // 4. المصادقة

// جلب رسالة التغذية الراجعة وعرضها إذا كانت موجودة
$page_feedback_message = get_and_clear_feedback_message();

// معالجة طلب تسجيل الدخول عند إرسال النموذج (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // *** تم إلغاء التحقق من CSRF هنا بناءً على طلبك ***
    // 1. تنظيف المدخلات من المستخدم
    $username = sanitize_input($_POST['username'] ?? '');
    // كلمة المرور يتم استخدامها كنص عادي مباشرة
    $password = $_POST['password'] ?? ''; 

    // 2. التحقق من أن الحقول ليست فارغة
    if (empty($username) || empty($password)) {
        set_feedback_message('الرجاء إدخال اسم المستخدم وكلمة المرور.', 'error');
    } else {
        // 3. جلب بيانات المستخدم من قاعدة البيانات
        $stmt = $conn->prepare("SELECT user_id, password, role, full_name, is_active FROM users WHERE username = ?");
        if ($stmt === false) {
            error_log("Failed to prepare statement in login.php: " . $conn->error);
            set_feedback_message('حدث خطأ داخلي. الرجاء المحاولة لاحقاً.', 'error');
        } else {
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $result = $stmt->get_result();
            $user = $result->fetch_assoc();
            $stmt->close();

            // 4. التحقق من كلمة المرور وحالة المستخدم
            // مقارنة كلمة المرور كنص عادي مباشرة
            if ($user && $password === $user['password']) {
                // كلمة المرور صحيحة
                if ($user['is_active']) {
                    // المستخدم نشط، تسجيل الدخول بنجاح
                    $_SESSION['user_id'] = $user['user_id'];
                    $_SESSION['role'] = $user['role'];
                    $_SESSION['full_name'] = $user['full_name'];

                    // 5. تحديث آخر وقت لتسجيل الدخول في قاعدة البيانات
                    $stmt_update_login = $conn->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
                    if ($stmt_update_login === false) {
                        error_log("Failed to prepare last_login update: " . $conn->error);
                    } else {
                        $stmt_update_login->bind_param("i", $user['user_id']);
                        $stmt_update_login->execute();
                        $stmt_update_login->close();
                    }

                    // 6. تسجيل إجراء تسجيل الدخول في سجل التدقيق
                    log_audit_action($conn, "تسجيل دخول ناجح", "Authentication", $user['user_id'], $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? 'N/A');

                    // 7. إعادة التوجيه بناءً على دور المستخدم
                 if ($user['role'] === 'admin') {
    header('Location: /bank-system/admin/index.php');
    exit;
} else { // staff
    header('Location: /bank-system/staff/index.php');
    exit;
}

                } else {
                    // المستخدم غير نشط
                    set_feedback_message('حسابك غير نشط. يرجى التواصل مع المسؤول.', 'error');
                    log_audit_action($conn, "محاولة تسجيل دخول لحساب غير نشط", "Authentication", $user['user_id'], $user['user_id'], $_SERVER['REMOTE_ADDR'] ?? 'N/A');
                }
            } else {
                // اسم المستخدم أو كلمة المرور غير صحيحة
                set_feedback_message('اسم المستخدم أو كلمة المرور غير صحيحة.', 'error');
                log_audit_action($conn, "محاولة تسجيل دخول فاشلة", "Authentication", null, null, $_SERVER['REMOTE_ADDR'] ?? 'N/A');
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - نظام الوحدة المصرفي</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap');
        body { font-family: 'Tajawal', sans-serif; }
        .login-bg {
            background: linear-gradient(to right, #39d139, #49d449);
        }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen login-bg">
    <div class="bg-white p-8 rounded-lg shadow-xl w-full max-w-md">
        <div class="flex justify-center mb-6">
            <img src="https://wahda.ly/img/brand-logo.672f5ad3.png" alt="Wahda Bank Logo" class="h-16">
        </div>
        <h2 class="text-2xl font-bold text-center text-gray-800 mb-6">تسجيل الدخول</h2>
        
        <?= $page_feedback_message ?>

        <form action="login.php" method="POST">
            <div class="mb-4">
                <label for="username" class="block text-gray-700 text-sm font-bold mb-2">اسم المستخدم:</label>
                <input type="text" id="username" name="username" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline focus:ring-2 focus:ring-green-500" placeholder="ادخل اسم المستخدم" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
            </div>
            <div class="mb-6">
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">كلمة المرور:</label>
                <input type="password" id="password" name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 mb-3 leading-tight focus:outline-none focus:shadow-outline focus:ring-2 focus:ring-green-500" placeholder="ادخل كلمة المرور" required>
                <a href="#" class="inline-block align-baseline font-bold text-sm text-green-600 hover:text-green-800">
                    هل نسيت كلمة المرور؟
                </a>
            </div>
            <div class="flex items-center justify-between">
                <button type="submit" class="bg-green-600 hover:bg-green-700 text-white font-bold py-2 px-4 rounded focus:outline-none focus:shadow-outline w-full transition duration-300">
                    تسجيل الدخول
                </button>
            </div>
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
        </form>
    </div>
</body>
</html>