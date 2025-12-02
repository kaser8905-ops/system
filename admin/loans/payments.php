<?php
// admin/loans/payments.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$loan_payments = [];
$feedback_message = '';
$feedback_type = '';

if (isset($conn)) {
    $sql = "SELECT lp.*, l.loan_amount, c.first_name, c.last_name, a.account_number 
            FROM loan_payments lp 
            JOIN loans l ON lp.loan_id = l.loan_id 
            JOIN customers c ON l.customer_id = c.customer_id 
            JOIN accounts a ON l.account_id = a.account_id 
            ORDER BY lp.payment_date DESC";
    $result = $conn->query($sql);
    if ($result) {
        $loan_payments = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات دفعات القروض: " . $conn->error;
        $feedback_type = "error";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">سجل دفعات القروض</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">جميع الدفعات</h2>
        <a href="list.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-700 transition duration-300">
            <i class="fas fa-list ml-2"></i> قائمة القروض
        </a>
    </div>
    
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($loan_payments)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">رقم الدفعة</th>
                        <th class="py-3 px-4">رقم القرض</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">الحساب</th>
                        <th class="py-3 px-4">المبلغ المدفوع</th>
                        <th class="py-3 px-4">الأصل المدفوع</th>
                        <th class="py-3 px-4">الفائدة المدفوعة</th>
                        <th class="py-3 px-4">الرصيد المتبقي</th>
                        <th class="py-3 px-4">تاريخ الدفع</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($loan_payments as $payment): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($payment['payment_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($payment['loan_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($payment['first_name'] . ' ' . $payment['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($payment['account_number']) ?></td>
                            <td class="py-4 px-4 font-medium text-green-600"><?= number_format($payment['amount_paid'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-gray-700"><?= number_format($payment['principal_paid'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-gray-700"><?= number_format($payment['interest_paid'], 2) ?> LYD</td>
                            <td class="py-4 px-4 font-medium text-red-600"><?= number_format($payment['remaining_balance'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($payment['payment_date']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد دفعات قروض مسجلة لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>