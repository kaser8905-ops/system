<?php
// admin/accounts/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$accounts = [];
if (isset($conn)) {
    $sql = "SELECT a.*, c.first_name, c.last_name, at.type_name 
            FROM accounts a 
            JOIN customers c ON a.customer_id = c.customer_id 
            JOIN account_types at ON a.account_type_id = at.type_id
            ORDER BY a.open_date DESC";
    $result = $conn->query($sql);
    if ($result) {
        $accounts = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>خطأ في جلب بيانات الحسابات: " . $conn->error . "</div>";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة الحسابات المصرفية</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">قائمة الحسابات</h2>
        <a href="add.php" class="bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
            <i class="fas fa-plus ml-2"></i> فتح حساب جديد
        </a>
    </div>
    
    <div class="overflow-x-auto">
        <?php if (!empty($accounts)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">نوع الحساب</th>
                        <th class="py-3 px-4">الرصيد</th>
                        <th class="py-3 px-4">العملة</th>
                        <th class="py-3 px-4">تاريخ الفتح</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($accounts as $account): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($account['account_number']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($account['type_name']) ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($account['balance'], 2) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($account['currency']) ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($account['open_date']) ?></td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php 
                                        if ($account['status'] === 'active') echo 'bg-green-100 text-green-800';
                                        elseif ($account['status'] === 'closed') echo 'bg-red-100 text-red-800';
                                        else echo 'bg-yellow-100 text-yellow-800'; // frozen
                                    ?>">
                                    <?= get_arabic_account_status($account['status']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="edit.php?id=<?= $account['account_id'] ?>" class="text-blue-600 hover:text-blue-800" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="statements.php?account_id=<?= $account['account_id'] ?>" class="text-purple-600 hover:text-purple-800" title="كشف حساب">
                                    <i class="fas fa-file-alt"></i>
                                </a>
                                <a href="close.php?id=<?= $account['account_id'] ?>" class="text-red-600 hover:text-red-800" title="إغلاق" onclick="return confirm('هل أنت متأكد من إغلاق هذا الحساب؟');">
                                    <i class="fas fa-ban"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد حسابات مصرفية لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>