<?php
// admin/accounts/statements.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$account_id = $_GET['account_id'] ?? null;
$account_info = null;
$transactions = [];
$feedback_message = '';
$feedback_type = '';

if (!$account_id || !filter_var($account_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف الحساب غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب معلومات الحساب والعميل المرتبط به
    $stmt = $conn->prepare("SELECT a.*, c.first_name, c.last_name, at.type_name 
                            FROM accounts a 
                            JOIN customers c ON a.customer_id = c.customer_id 
                            JOIN account_types at ON a.account_type_id = at.type_id 
                            WHERE a.account_id = ?");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $account_info = $result->fetch_assoc();
    $stmt->close();

    if (!$account_info) {
        $feedback_message = 'الحساب غير موجود.';
        $feedback_type = 'error';
    } else {
        // جلب جميع المعاملات لهذا الحساب
        $stmt = $conn->prepare("SELECT * FROM transactions WHERE account_id = ? ORDER BY transaction_date DESC");
        $stmt->bind_param("i", $account_id);
        $stmt->execute();
        $transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">كشف حساب</h1>

<?php if ($feedback_message): ?>
    <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
    </div>
<?php endif; ?>

<?php if ($account_info): ?>
    <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">تفاصيل الحساب</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-gray-700">
            <div><strong>العميل:</strong> <?= htmlspecialchars($account_info['first_name'] . ' ' . $account_info['last_name']) ?></div>
            <div><strong>رقم الحساب:</strong> <?= htmlspecialchars($account_info['account_number']) ?></div>
            <div><strong>نوع الحساب:</strong> <?= htmlspecialchars($account_info['type_name']) ?></div>
            <div><strong>الرصيد الحالي:</strong> <span class="font-bold text-green-600"><?= number_format($account_info['balance'], 2) ?> <?= htmlspecialchars($account_info['currency']) ?></span></div>
            <div><strong>تاريخ الفتح:</strong> <?= format_date($account_info['open_date']) ?></div>
            <div><strong>الحالة:</strong> <span class="px-2 py-1 text-xs rounded-full <?= $account_info['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>"><?= get_arabic_account_status($account_info['status']) ?></span></div>
        </div>
        <div class="mt-6 flex justify-end">
            <a href="../reports/excel.php?report_type=transactions&account_id=<?= $account_info['account_id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300">
                <i class="fas fa-file-excel ml-2"></i> تصدير كشف الحساب إلى Excel
            </a>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">سجل المعاملات</h2>
        <div class="overflow-x-auto">
            <?php if (!empty($transactions)): ?>
                <table class="w-full table-auto text-right">
                    <thead>
                        <tr class="text-gray-600 border-b">
                            <th class="py-3 px-4">التاريخ والوقت</th>
                            <th class="py-3 px-4">النوع</th>
                            <th class="py-3 px-4">الوصف</th>
                            <th class="py-3 px-4">المبلغ</th>
                            <th class="py-3 px-4">الرصيد بعد المعاملة</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php 
                        $current_balance = $account_info['balance']; // ابدأ بالرصيد الحالي
                        $reversed_transactions = array_reverse($transactions); // عكس الترتيب لحساب الرصيد بشكل صحيح

                        foreach ($transactions as $transaction): 
                            // لتحديد الرصيد بعد المعاملة، نحتاج إلى معرفة الترتيب الزمني الفعلي للمعاملات
                            // هذا يبسط الأمر لعرض قائمة المعاملات، لكن حساب الرصيد المتراكم يفضل أن يتم في SQL أو بطريقة أكثر تعقيدًا
                            // هنا سنعرض فقط المبلغ
                        ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($transaction['transaction_date']) ?></td>
                                <td class="py-4 px-4 text-gray-700">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= get_arabic_transaction_type($transaction['transaction_type']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['description']) ?></td>
                                <td class="py-4 px-4 font-bold <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?>
                                </td>
                                <td class="py-4 px-4 font-medium text-gray-800">
                                    غير متوفر في هذا العرض
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-gray-500">لا توجد معاملات لهذا الحساب.</p>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
        <span class="block sm:inline">الحساب المطلوب غير موجود أو حدث خطأ.</span>
    </div>
<?php endif; ?>

<?php
include_once __DIR__ . '/../../includes/footer.php';


?>