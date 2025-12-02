<?php
// admin/loans/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$loans = [];
$feedback_message = '';
$feedback_type = '';

if (isset($conn)) {
    $sql = "SELECT l.*, c.first_name, c.last_name, a.account_number 
            FROM loans l 
            JOIN customers c ON l.customer_id = c.customer_id 
            JOIN accounts a ON l.account_id = a.account_id 
            ORDER BY l.start_date DESC";
    $result = $conn->query($sql);
    if ($result) {
        $loans = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات القروض: " . $conn->error;
        $feedback_type = "error";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة القروض المصرفية</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">قائمة جميع القروض</h2>
        <div>
            <a href="applications.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300 ml-2">
                <i class="fas fa-file-alt ml-2"></i> طلبات القروض المعلقة
            </a>
            <a href="calculator.php" class="bg-purple-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-purple-700 transition duration-300">
                <i class="fas fa-calculator ml-2"></i> حاسبة القروض
            </a>
        </div>
    </div>
    
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($loans)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">رقم القرض</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">المبلغ</th>
                        <th class="py-3 px-4">الفائدة</th>
                        <th class="py-3 px-4">المدة (شهر)</th>
                        <th class="py-3 px-4">القسط الشهري</th>
                        <th class="py-3 px-4">تاريخ البدء</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($loans as $loan): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['loan_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['account_number']) ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($loan['loan_amount'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['interest_rate']) ?>%</td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['term_months']) ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($loan['monthly_payment'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($loan['start_date']) ?></td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php 
                                        if ($loan['status'] === 'approved') echo 'bg-green-100 text-green-800';
                                        elseif ($loan['status'] === 'pending') echo 'bg-yellow-100 text-yellow-800';
                                        elseif ($loan['status'] === 'rejected') echo 'bg-red-100 text-red-800';
                                        else echo 'bg-gray-100 text-gray-800'; // completed
                                    ?>">
                                    <?= get_arabic_loan_status($loan['status']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="payments.php?loan_id=<?= $loan['loan_id'] ?>" class="text-blue-600 hover:text-blue-800" title="تسجيل دفعة">
                                    <i class="fas fa-money-bill-wave"></i>
                                </a>
                                <a href="edit.php?id=<?= $loan['loan_id'] ?>" class="text-purple-600 hover:text-purple-800" title="تعديل القرض">
                                    <i class="fas fa-edit"></i>
                                </a>
                                </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد قروض مصرفية لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';

// هذه الوظائف يمكن تضمينها في functions.php لتجنب التكرار

?>