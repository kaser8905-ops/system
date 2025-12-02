<?php
// admin/cards/reports.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$card_id = $_GET['card_id'] ?? null;
$card_details = null;
$card_transactions = [];
$feedback_message = '';
$feedback_type = '';

if (!$card_id || !filter_var($card_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف البطاقة غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب معلومات البطاقة والعميل والحساب المرتبط
    $stmt = $conn->prepare("SELECT ca.*, c.first_name, c.last_name, a.account_number 
                            FROM cards ca 
                            JOIN customers c ON ca.customer_id = c.customer_id 
                            JOIN accounts a ON ca.account_id = a.account_id 
                            WHERE ca.card_id = ?");
    $stmt->bind_param("i", $card_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $card_details = $result->fetch_assoc();
    $stmt->close();

    if (!$card_details) {
        $feedback_message = 'البطاقة غير موجودة.';
        $feedback_type = 'error';
    } else {
        // جلب معاملات البطاقة
        $stmt = $conn->prepare("SELECT * FROM card_transactions WHERE card_id = ? ORDER BY transaction_date DESC");
        $stmt->bind_param("i", $card_id);
        $stmt->execute();
        $card_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تقارير البطاقة: **** **** **** <?= substr(htmlspecialchars($card_details['card_number'] ?? 'N/A'), -4) ?></h1>

<?php if ($feedback_message): ?>
    <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
    </div>
<?php endif; ?>

<?php if ($card_details): ?>
    <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">تفاصيل البطاقة</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-gray-700">
            <div><strong>العميل:</strong> <?= htmlspecialchars($card_details['first_name'] . ' ' . $card_details['last_name']) ?></div>
            <div><strong>رقم الحساب المرتبط:</strong> <?= htmlspecialchars($card_details['account_number']) ?></div>
            <div><strong>نوع البطاقة:</strong> <?= get_arabic_card_type($card_details['card_type']) ?></div>
            <div><strong>تاريخ الانتهاء:</strong> <?= format_date($card_details['expiry_date']) ?></div>
            <div><strong>تاريخ الإصدار:</strong> <?= format_date($card_details['issue_date']) ?></div>
            <div><strong>الحالة:</strong> <span class="px-2 py-1 text-xs rounded-full 
                <?php 
                    if ($card_details['status'] === 'active') echo 'bg-green-100 text-green-800';
                    elseif ($card_details['status'] === 'blocked' || $card_details['status'] === 'lost' || $card_details['status'] === 'stolen') echo 'bg-red-100 text-red-800';
                    else echo 'bg-yellow-100 text-yellow-800';
                ?>">
                <?= get_arabic_card_status($card_details['status']) ?>
            </span></div>
        </div>
        <div class="mt-6 flex justify-end">
            <a href="../reports/excel.php?report_type=card_transactions&card_id=<?= $card_details['card_id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300">
                <i class="fas fa-file-excel ml-2"></i> تصدير معاملات البطاقة إلى Excel
            </a>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">سجل معاملات البطاقة</h2>
        <div class="overflow-x-auto">
            <?php if (!empty($card_transactions)): ?>
                <table class="w-full table-auto text-right">
                    <thead>
                        <tr class="text-gray-600 border-b">
                            <th class="py-3 px-4">التاريخ والوقت</th>
                            <th class="py-3 px-4">النوع</th>
                            <th class="py-3 px-4">المبلغ</th>
                            <th class="py-3 px-4">اسم التاجر/الموقع</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($card_transactions as $transaction): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($transaction['transaction_date']) ?></td>
                                <td class="py-4 px-4 text-gray-700">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?= ($transaction['transaction_type'] == 'purchase' || $transaction['transaction_type'] == 'online_purchase') ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800' ?>">
                                        <?= get_arabic_card_transaction_type($transaction['transaction_type']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 font-bold text-red-600">-<?= number_format($transaction['amount'], 2) ?> LYD</td>
                                <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['merchant_name'] ?? $transaction['location']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-gray-500">لا توجد معاملات لهذه البطاقة.</p>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
        <span class="block sm:inline">البطاقة المطلوبة غير موجودة أو حدث خطأ.</span>
    </div>
<?php endif; ?>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>