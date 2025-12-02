<?php
// admin/users/edit.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$user_id = $_GET['id'] ?? null;
$user_data = null;
$feedback_message = '';
$feedback_type = '';

if (!$user_id || !filter_var($user_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف المستخدم غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب بيانات المستخدم لعرضها في النموذج
    // لا نحتاج لجلب كلمة المرور المخزنة هنا، لأننا لن نتحقق منها قبل التحديث
    $stmt = $conn->prepare("SELECT user_id, username, full_name, email, role, is_active FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();

    if (!$user_data) {
        $feedback_message = 'المستخدم غير موجود.';
        $feedback_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $user_data) {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;
    $password = $_POST['password'] ?? ''; // كلمة المرور الجديدة (نص عادي)

    // CSRF Token Check - يجب إضافته هنا لأي نموذج POST
    if (!is_post_request_and_csrf_valid('csrf_token')) {
        // رسالة الخطأ تم تعيينها بواسطة الدالة
        // قد ترغب في إعادة تحميل الصفحة أو إنهاء السكريبت هنا
        // مثلاً: redirect("edit.php?id=" . $user_id);
        // للحفاظ على البساطة، سيتم عرض الرسالة بواسطة get_and_clear_feedback_message()
    } else {
        if (empty($username) || empty($email) || empty($full_name) || empty($role)) {
            $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة.';
            $feedback_type = 'error';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $feedback_message = 'صيغة البريد الإلكتروني غير صحيحة.';
            $feedback_type = 'error';
        } else {
            // التحقق من تكرار اسم المستخدم أو البريد الإلكتروني (باستثناء المستخدم الحالي)
            $stmt_check = $conn->prepare("SELECT COUNT(*) FROM users WHERE (username = ? OR email = ?) AND user_id != ?");
            $stmt_check->bind_param("ssi", $username, $email, $user_id);
            $stmt_check->execute();
            $stmt_check->bind_result($count);
            $stmt_check->fetch();
            $stmt_check->close();

            if ($count > 0) {
                $feedback_message = 'اسم المستخدم أو البريد الإلكتروني موجود بالفعل لمستخدم آخر.';
                $feedback_type = 'error';
            } else {
                $sql = "UPDATE users SET username = ?, email = ?, full_name = ?, role = ?, is_active = ? ";
                $params = [&$username, &$email, &$full_name, &$role, &$is_active];
                $types = "ssssi";

                if (!empty($password)) {
                    // *** التغيير هنا: تخزين كلمة المرور كنص عادي ***
                    // *** هذا يقلل من أمان النظام بشكل كبير جداً ***
                    $sql .= ", password = ? ";
                    $params[] = &$password; // ربط كلمة المرور كنص عادي
                    $types .= "s";
                }

                $sql .= "WHERE user_id = ?";
                $params[] = &$user_id;
                $types .= "i";

                $stmt = $conn->prepare($sql);
                // bind_param تتطلب مراجع، لذا نستخدم & مع المتغيرات في مصفوفة params
                call_user_func_array([$stmt, 'bind_param'], array_merge([$types], $params));


                if ($stmt->execute()) {
                    set_feedback_message('تم تحديث بيانات المستخدم بنجاح!', 'success');
                    // تحديث بيانات المستخدم المعروضة بعد الحفظ
                    $user_data['username'] = $username;
                    $user_data['email'] = $email;
                    $user_data['full_name'] = $full_name;
                    $user_data['role'] = $role;
                    $user_data['is_active'] = $is_active;

                    // تسجيل الإجراء في سجل التدقيق
                    log_audit_action($conn, "تحديث بيانات المستخدم", "Users", $user_id, $_SESSION['user_id']);

                    // إعادة التوجيه لتحديث الصفحة وعرض رسالة التغذية الراجعة
                    redirect("edit.php?id=" . $user_id);
                } else {
                    $feedback_message = 'حدث خطأ أثناء تحديث المستخدم: ' . $stmt->error;
                    $feedback_type = 'error';
                }
                $stmt->close();
            }
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تعديل المستخدم: <?= htmlspecialchars($user_data['full_name'] ?? 'N/A') ?></h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($user_data): ?>
        <form action="edit.php?id=<?= $user_data['user_id'] ?>" method="POST" class="space-y-4">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <div>
                <label for="full_name" class="block text-gray-700 text-sm font-bold mb-2">الاسم الكامل:</label>
                <input type="text" id="full_name" name="full_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($user_data['full_name']) ?>" required>
            </div>
            <div>
                <label for="username" class="block text-gray-700 text-sm font-bold mb-2">اسم المستخدم:</label>
                <input type="text" id="username" name="username" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($user_data['username']) ?>" required>
            </div>
            <div>
                <label for="email" class="block text-gray-700 text-sm font-bold mb-2">البريد الإلكتروني:</label>
                <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($user_data['email']) ?>" required>
            </div>
            <div>
                <label for="password" class="block text-gray-700 text-sm font-bold mb-2">كلمة المرور (اتركها فارغة لعدم التغيير):</label>
                <input type="password" id="password" name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500">
            </div>
            <div>
                <label for="role" class="block text-gray-700 text-sm font-bold mb-2">الدور:</label>
                <select id="role" name="role" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    <option value="admin" <?= ($user_data['role'] === 'admin') ? 'selected' : '' ?>>مسؤول</option>
                    <option value="staff" <?= ($user_data['role'] === 'staff') ? 'selected' : '' ?>>موظف</option>
                </select>
            </div>
            <div class="flex items-center">
                <input type="checkbox" id="is_active" name="is_active" class="form-checkbox h-5 w-5 text-green-600" <?= $user_data['is_active'] ? 'checked' : '' ?>>
                <label for="is_active" class="ml-2 block text-gray-700 text-sm">نشط</label>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                    تحديث المستخدم
                </button>
                <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                    إلغاء
                </a>
            </div>
        </form>
    <?php elseif (!$feedback_message): ?>
        <p class="text-center text-gray-500">جاري تحميل بيانات المستخدم...</p>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>