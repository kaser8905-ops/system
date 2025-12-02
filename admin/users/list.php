<?php
// admin/users/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$users = [];
if (isset($conn)) {
    $sql = "SELECT user_id, username, full_name, email, role, is_active, last_login, created_at FROM users ORDER BY created_at DESC";
    $result = $conn->query($sql);
    if ($result) {
        $users = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>خطأ في جلب بيانات المستخدمين: " . $conn->error . "</div>";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة المستخدمين</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">قائمة المستخدمين</h2>
        <a href="add.php" class="bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
            <i class="fas fa-plus ml-2"></i> إضافة مستخدم جديد
        </a>
    </div>
    
    <div class="overflow-x-auto">
        <?php if (!empty($users)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">اسم المستخدم</th>
                        <th class="py-3 px-4">الاسم الكامل</th>
                        <th class="py-3 px-4">البريد الإلكتروني</th>
                        <th class="py-3 px-4">الدور</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">آخر تسجيل دخول</th>
                        <th class="py-3 px-4">تاريخ الإنشاء</th>
                        <th class="py-3 px-4">إجراءات</th>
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
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($user['last_login']) ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($user['created_at']) ?></td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="edit.php?id=<?= $user['user_id'] ?>" class="text-blue-600 hover:text-blue-800" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="delete.php?id=<?= $user['user_id'] ?>" class="text-red-600 hover:text-red-800" title="حذف" onclick="return confirm('هل أنت متأكد من حذف هذا المستخدم؟');">
                                    <i class="fas fa-trash"></i>
                                </a>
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