<?php
// admin/transactions/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$transactions = [];
$customer_id_filter = $_GET['customer_id'] ?? null;
$feedback_message = '';
$feedback_type = '';

$sql = "SELECT t.*, a.account_number, c.first_name, c.last_name, u.full_name AS processed_by_user 
        FROM transactions t 
        JOIN accounts a ON t.account_id = a.account_id 
        JOIN customers c ON a.customer_id = c.customer_id 
        LEFT JOIN users u ON t.processed_by = u.user_id";

$params = [];
$types = "";

if ($customer_id_filter && filter_var($customer_id_filter, FILTER_VALIDATE_INT)) {
    $sql .= " WHERE c.customer_id = ?";
    $params[] = $customer_id_filter;
    $types .= "i";
}

$sql .= " ORDER BY t.transaction_date DESC";

if (isset($conn)) {
    $stmt = $conn->prepare($sql);
    if (!empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result) {
        $transactions = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات المعاملات: " . $conn->error;
        $feedback_type = "error";
    }
    $stmt->close();
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">سجل المعاملات</h1>

<?php if ($feedback_message): ?>
    <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
    </div>
<?php endif; ?>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">جميع المعاملات</h2>
        <div>
            <a href="deposit.php" class="bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300 ml-2">
                <i class="fas fa-plus ml-1"></i> إيداع
            </a>
            <a href="withdrawal.php" class="bg-red-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-red-700 transition duration-300 ml-2">
                <i class="fas fa-minus ml-1"></i> سحب
            </a>
            <a href="transfer.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300">
                <i class="fas fa-exchange-alt ml-1"></i> تحويل
            </a>
        </div>
    </div>
    
    <div class="overflow-x-auto">
        <?php if (!empty($transactions)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">التاريخ والوقت</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">النوع</th>
                        <th class="py-3 px-4">المبلغ</th>
                        <th class="py-3 px-4">الوصف</th>
                        <th class="py-3 px-4">الموظف</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($transactions as $transaction): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($transaction['transaction_date']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['account_number']) ?></td>
                            <td class="py-4 px-4 text-gray-700">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php 
                                        if ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') echo 'bg-green-100 text-green-800';
                                        elseif ($transaction['transaction_type'] == 'withdrawal' || $transaction['transaction_type'] == 'transfer_out' || $transaction['transaction_type'] == 'loan_payment' || $transaction['transaction_type'] == 'card_payment') echo 'bg-red-100 text-red-800';
                                        else echo 'bg-gray-100 text-gray-800';
                                    ?>">
                                    <?= get_arabic_transaction_type($transaction['transaction_type']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 font-bold <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'text-green-600' : 'text-red-600' ?>">
                                <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?> LYD
                            </td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['description']) ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= htmlspecialchars($transaction['processed_by_user'] ?? 'النظام') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد معاملات لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';


?>