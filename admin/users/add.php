<?php
// admin/users/add.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$feedback_message = '';
$feedback_type = ''; // 'success' or 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $full_name = trim($_POST['full_name'] ?? '');
    $role = $_POST['role'] ?? '';
    $is_active = isset($_POST['is_active']) ? 1 : 0;

    if (empty($username) || empty($password) || empty($email) || empty($full_name) || empty($role)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة.';
        $feedback_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $feedback_message = 'صيغة البريد الإلكتروني غير صحيحة.';
        $feedback_type = 'error';
    } else {
        // تشفير كلمة المرور
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // التحقق مما إذا كان اسم المستخدم أو البريد الإلكتروني موجودًا بالفعل
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM users WHERE username = ? OR email = ?");
        $stmt_check->bind_param("ss", $username, $email);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $feedback_message = 'اسم المستخدم أو البريد الإلكتروني موجود بالفعل.';
            $feedback_type = 'error';
        } else {
            $stmt = $conn->prepare("INSERT INTO users (username, password, email, full_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssi", $username, $hashed_password, $email, $full_name, $role, $is_active);

            if ($stmt->execute()) {
                $feedback_message = 'تمت إضافة المستخدم بنجاح!';
                $feedback_type = 'success';
                // يمكنك إعادة تعيين الحقول هنا إذا أردت
                $_POST = []; // Clear form fields
            } else {
                $feedback_message = 'حدث خطأ أثناء إضافة المستخدم: ' . $stmt->error;
                $feedback_type = 'error';
            }
            $stmt->close();
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إضافة مستخدم جديد</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="add.php" method="POST" class="space-y-4">
        <div>
            <label for="full_name" class="block text-gray-700 text-sm font-bold mb-2">الاسم الكامل:</label>
            <input type="text" id="full_name" name="full_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
        </div>
        <div>
            <label for="username" class="block text-gray-700 text-sm font-bold mb-2">اسم المستخدم:</label>
            <input type="text" id="username" name="username" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
        </div>
        <div>
            <label for="email" class="block text-gray-700 text-sm font-bold mb-2">البريد الإلكتروني:</label>
            <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div>
            <label for="password" class="block text-gray-700 text-sm font-bold mb-2">كلمة المرور:</label>
            <input type="password" id="password" name="password" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
        </div>
        <div>
            <label for="role" class="block text-gray-700 text-sm font-bold mb-2">الدور:</label>
            <select id="role" name="role" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">اختر الدور</option>
                <option value="admin" <?= (($_POST['role'] ?? '') === 'admin') ? 'selected' : '' ?>>مسؤول</option>
                <option value="staff" <?= (($_POST['role'] ?? '') === 'staff') ? 'selected' : '' ?>>موظف</option>
            </select>
        </div>
        <div class="flex items-center">
            <input type="checkbox" id="is_active" name="is_active" class="form-checkbox h-5 w-5 text-green-600" <?= (isset($_POST['is_active']) && $_POST['is_active'] === 'on') || !isset($_POST['is_active']) ? 'checked' : '' ?>>
            <label for="is_active" class="ml-2 block text-gray-700 text-sm">نشط</label>
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                إضافة مستخدم
            </button>
            <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                إلغاء
            </a>
        </div>
    </form>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>