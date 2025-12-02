<?php
// admin/profile.php
// هذه الصفحة تسمح للمسؤول بعرض وتعديل ملفه الشخصي وكلمة المرور.

// **التعديل هنا:** تصحيح المسار لـ header.php
// من داخل مجلد 'admin'، تحتاج إلى الخروج مستوى واحد ('../') ثم الدخول إلى مجلد 'includes'.
include_once __DIR__ . '/../includes/header.php'; 

require_role('admin'); // التأكد من أن المستخدم الحالي هو مسؤول

$user_id = $_SESSION['user_id']; // معرف المستخدم المسؤول الحالي من الجلسة
$user_data = null;
$feedback_message = get_and_clear_feedback_message(); // جلب رسالة التغذية الراجعة

// --------------------------------------------------------------------------------------
// 1. جلب بيانات المستخدم المسؤول من قاعدة البيانات
// --------------------------------------------------------------------------------------
if (isset($conn)) {
    // تم إضافة حقل 'password' هنا ليتم استخدامه للمقارنة النصية
    $stmt = $conn->prepare("SELECT user_id, username, full_name, email, role, is_active, password FROM users WHERE user_id = ?"); 
    if ($stmt === false) {
        error_log("Failed to prepare statement in admin/profile.php: " . $conn->error);
        set_feedback_message('حدث خطأ داخلي في قاعدة البيانات.', 'error'); 
    } else {
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user_data = $result->fetch_assoc();
        $stmt->close();

        if (!$user_data) {
            set_feedback_message('لم يتم العثور على بيانات ملفك الشخصي.', 'error');
            redirect('../public/logout.php');
        }
    }
}

// --------------------------------------------------------------------------------------
// 2. معالجة طلب تحديث الملف الشخصي (POST request)
// --------------------------------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_data) {
    // التحقق من CSRF Token لضمان أمان الطلب
    if (!is_post_request_and_csrf_valid('csrf_token')) {
        redirect("profile.php"); 
    } else {
        $full_name = sanitize_input($_POST['full_name'] ?? '');
        $email = sanitize_input($_POST['email'] ?? '');
        $current_password = $_POST['current_password'] ?? ''; 
        $new_password = $_POST['new_password'] ?? '';       
        $confirm_new_password = $_POST['confirm_new_password'] ?? '';

        $has_error = false; 

        if (empty($full_name) || empty($email)) {
            set_feedback_message('الرجاء ملء جميع الحقول المطلوبة (الاسم الكامل والبريد الإلكتروني).', 'error');
            $has_error = true;
        } elseif (!is_valid_email($email)) {
            set_feedback_message('صيغة البريد الإلكتروني غير صحيحة.', 'error');
            $has_error = true;
        } else {
            $stmt_check_email = $conn->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND user_id != ?");
            $stmt_check_email->bind_param("si", $email, $user_id);
            $stmt_check_email->execute();
            $result_check_email = $stmt_check_email->get_result();
            $email_count_row = $result_check_email->fetch_row();
            $email_count = $email_count_row[0] ?? 0;
            $stmt_check_email->close();

            if ($email_count > 0) {
                set_feedback_message('البريد الإلكتروني موجود بالفعل لمستخدم آخر.', 'error');
                $has_error = true;
            } else {
                $sql_update = "UPDATE users SET full_name = ?, email = ?, updated_at = NOW() ";
                $params = [&$full_name, &$email];
                $types = "ss";

                if (!empty($new_password)) {
                    if (empty($current_password)) {
                        set_feedback_message('الرجاء إدخال كلمة المرور الحالية لتغيير كلمة المرور.', 'error');
                        $has_error = true;
                    } elseif ($new_password !== $confirm_new_password) {
                        set_feedback_message('كلمة المرور الجديدة وتأكيدها غير متطابقين.', 'error');
                        $has_error = true;
                    } else {
                        // **تحذير أمني هام جداً:** هذا الجزء يخزن كلمة المرور كنص عادي.
                        if ($current_password === $user_data['password']) { 
                            $sql_update .= ", password = ? ";
                            $params[] = &$new_password; 
                            $types .= "s";
                        } else {
                            set_feedback_message('كلمة المرور الحالية غير صحيحة.', 'error');
                            $has_error = true;
                        }
                    }
                }
                
                if (!$has_error) { 
                    $sql_update .= "WHERE user_id = ?";
                    $params[] = &$user_id;
                    $types .= "i";

                    $stmt_update = $conn->prepare($sql_update);
                    if ($stmt_update === false) {
                        error_log("Failed to prepare profile update statement: " . $conn->error);
                        set_feedback_message('حدث خطأ في قاعدة البيانات أثناء التحضير.', 'error');
                    } else {
                        call_user_func_array([$stmt_update, 'bind_param'], array_merge([$types], $params));

                        if ($stmt_update->execute()) {
                            set_feedback_message('تم تحديث ملفك الشخصي بنجاح!', 'success');
                            $_SESSION['full_name'] = $full_name;
                            if (!empty($new_password) && $current_password === $user_data['password']) {
                                $user_data['password'] = $new_password; 
                            }
                            log_audit_action($conn, "تحديث ملف شخصي للمسؤول", "Users", $user_id, $user_id);
                            redirect("profile.php");
                        } else {
                            set_feedback_message('حدث خطأ أثناء تحديث الملف الشخصي: ' . $stmt_update->error, 'error');
                        }
                        $stmt_update->close();
                    }
                }
            }
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">ملفي الشخصي (المسؤول)</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?= $feedback_message ?>

    <?php if ($user_data): ?>
        <form action="profile.php" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <div class="flex items-center space-x-4 space-x-reverse mb-6">
                <img src="<?= $user_image ?? 'https://randomuser.me/api/portraits/men/32.jpg' ?>" alt="صورة المستخدم" class="w-24 h-24 rounded-full border-4 border-green-500">
                <div>
                    <h3 class="font-bold text-xl text-gray-800"><?= htmlspecialchars($user_data['full_name']) ?></h3>
                    <p class="text-sm text-gray-600">الدور: <?= ($user_data['role'] === 'admin') ? 'مسؤول' : 'موظف' ?></p>
                    <p class="text-sm text-gray-600">الحالة: <span class="<?= $user_data['is_active'] ? 'text-green-600' : 'text-red-600' ?>"><?= $user_data['is_active'] ? 'نشط' : 'غير نشط' ?></span></p>
                </div>
            </div>

            <div>
                <label for="username" class="block text-gray-700 text-sm font-bold mb-2">اسم المستخدم:</label>
                <input type="text" id="username" name="username" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100 cursor-not-allowed" value="<?= htmlspecialchars($user_data['username']) ?>" readonly disabled>
            </div>
            <div>
                <label for="full_name" class="block text-gray-700 text-sm font-bold mb-2">الاسم الكامل:</label>
                <input type="text" id="full_name" name="full_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($user_data['full_name']) ?>" required>
            </div>
            <div>
                <label for="email" class="block text-gray-700 text-sm font-bold mb-2">البريد الإلكتروني:</label>
                <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($user_data['email']) ?>" required>
            </div>

            <div class="pt-4 border-t border-gray-200 mt-4">
                <h2 class="text-xl font-bold text-gray-800 mb-4">تغيير كلمة المرور</h2>
                <div>
                    <label for="current_password" class="block text-gray-700 text-sm font-bold mb-2">كلمة المرور الحالية:</label>
                    <input type="password" id="current_password" name="current_password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" autocomplete="new-password">
                </div>
                <div>
                    <label for="new_password" class="block text-gray-700 text-sm font-bold mb-2">كلمة المرور الجديدة:</label>
                    <input type="password" id="new_password" name="new_password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" autocomplete="new-password">
                </div>
                <div>
                    <label for="confirm_new_password" class="block text-gray-700 text-sm font-bold mb-2">تأكيد كلمة المرور الجديدة:</label>
                    <input type="password" id="confirm_new_password" name="confirm_new_password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" autocomplete="new-password">
                </div>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
         
            </div>
        </form>
    <?php else: ?>
        <p class="text-center text-gray-500">جاري تحميل بيانات ملفك الشخصي...</p>
    <?php endif; ?>
</div>

<?php
?>