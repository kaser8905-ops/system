<?php
// staff/accounts/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff');

$accounts = [];
$current_staff_id = $_SESSION['user_id'];
$feedback_message = '';
$feedback_type = '';

if (isset($conn)) {
    // يمكن للموظف عرض جميع الحسابات النشطة، أو فقط تلك المرتبطة بالعملاء الذين قام بتسجيلهم.
    // للمحافظة على المرونة، سنعرض هنا جميع الحسابات النشطة.
    // إذا أردت تقييدها للعملاء المسجلين بواسطة الموظف الحالي، يمكنك تعديل الاستعلام كالتالي:
    // $sql = "SELECT a.*, c.first_name, c.last_name, at.type_name
    //         FROM accounts a
    //         JOIN customers c ON a.customer_id = c.customer_id
    //         JOIN account_types at ON a.account_type_id = at.type_id
    //         WHERE a.status = 'active' AND c.registered_by = ? ORDER BY a.open_date DESC";
    // $stmt = $conn->prepare($sql);
    // $stmt->bind_param("i", $current_staff_id);
    // $stmt->execute();
    // $result = $stmt->get_result();

    $sql = "SELECT a.*, c.first_name, c.last_name, at.type_name
            FROM accounts a
            JOIN customers c ON a.customer_id = c.customer_id
            JOIN account_types at ON a.account_type_id = at.type_id
            WHERE a.status = 'active' ORDER BY a.open_date DESC";
    $result = $conn->query($sql);

    if ($result) {
        $accounts = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات الحسابات: " . $conn->error;
        $feedback_type = "error";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">قائمة الحسابات المصرفية</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">الحسابات النشطة</h2>
        <a href="../customers/add.php" class="bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
            <i class="fas fa-user-plus ml-2"></i> إضافة عميل جديد (لفتح حساب لاحقًا)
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
                                <a href="statements.php?account_id=<?= $account['account_id'] ?>" class="text-purple-600 hover:text-purple-800" title="كشف حساب">
                                    <i class="fas fa-file-alt"></i>
                                </a>
                                </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد حسابات مصرفية نشطة لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';

// هذه الوظيفة يمكن أن تكون موجودة بالفعل في functions.ph
?>