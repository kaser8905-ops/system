<?php
// admin/settings/permissions.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // Only admins can access this page

$users = [];
$feedback_message = '';
$feedback_type = '';

// Fetch all users to display and allow role changes
if (isset($conn)) {
    $sql = "SELECT user_id, username, full_name, email, role, is_active FROM users ORDER BY full_name ASC";
    $result = $conn->query($sql);
    if ($result) {
        $users = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات المستخدمين: " . $conn->error;
        $feedback_type = "error";
    }
}

// Handle role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_role') {
    $user_id_to_update = trim($_POST['user_id'] ?? '');
    $new_role = trim($_POST['new_role'] ?? '');

    if (!filter_var($user_id_to_update, FILTER_VALIDATE_INT) || !in_array($new_role, ['admin', 'staff'])) {
        $feedback_message = 'بيانات غير صالحة لتحديث الدور.';
        $feedback_type = 'error';
    } else {
        // Prevent admin from changing their own role (or demoting themselves easily)
        if ($user_id_to_update == $_SESSION['user_id'] && $new_role !== 'admin') {
            $feedback_message = 'لا يمكنك تغيير دورك الخاص من مسؤول إلى موظف بهذه الطريقة.';
            $feedback_type = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->bind_param("si", $new_role, $user_id_to_update);
            if ($stmt->execute()) {
                $_SESSION['feedback_message'] = 'تم تحديث دور المستخدم بنجاح!';
                $_SESSION['feedback_type'] = 'success';
                redirect('permissions.php'); // Redirect to refresh the list
            } else {
                $feedback_message = 'خطأ في تحديث الدور: ' . $stmt->error;
                $feedback_type = 'error';
            }
            $stmt->close();
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة الصلاحيات</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">تعيين أدوار المستخدمين</h2>
    
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($users)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">اسم المستخدم</th>
                        <th class="py-3 px-4">الاسم الكامل</th>
                        <th class="py-3 px-4">البريد الإلكتروني</th>
                        <th class="py-3 px-4">الدور الحالي</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">تغيير الدور</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($users as $user): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($user['username']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($user['full_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($user['email']) ?></td>
                            <td class="py-4 px-4 text-gray-700">
                                <span class="px-2 py-1 text-xs rounded-full <?= $user['role'] === 'admin' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800' ?>">
                                    <?= $user['role'] === 'admin' ? 'مسؤول' : 'موظف' ?>
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full <?= $user['is_active'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= $user['is_active'] ? 'نشط' : 'غير نشط' ?>
                                </span>
                            </td>
                            <td class="py-4 px-4">
                                <form action="permissions.php" method="POST" class="inline-flex items-center space-x-2 space-x-reverse">
                                    <input type="hidden" name="action" value="update_role">
                                    <input type="hidden" name="user_id" value="<?= $user['user_id'] ?>">
                                    <select name="new_role" class="shadow border rounded py-1 px-2 text-gray-700 text-sm focus:outline-none focus:ring-1 focus:ring-green-500">
                                        <option value="admin" <?= ($user['role'] === 'admin') ? 'selected' : '' ?>>مسؤول</option>
                                        <option value="staff" <?= ($user['role'] === 'staff') ? 'selected' : '' ?>>موظف</option>
                                    </select>
                                    <button type="submit" class="bg-blue-500 text-white text-xs px-3 py-1 rounded-lg hover:bg-blue-600 transition duration-300" title="تحديث الدور">
                                        تحديث
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد بيانات مستخدمين لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>