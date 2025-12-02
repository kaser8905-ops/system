<?php
// staff/index.php
include_once __DIR__ . '/../includes/header.php';
require_role('staff'); // هذه الصفحة للموظفين والمسؤولين

// جلب معلومات الموظف الحالي من الجلسة (تم جلبها في header.php)
$current_staff_id = $current_user['user_id'];

// مثال: جلب الرصيد الإجمالي للحسابات التي يديرها هذا الموظف (أو التي قام بتسجيل عملائها)
if (isset($conn)) {
    $stmt = $conn->prepare("SELECT SUM(a.balance) AS total_managed_balance FROM accounts a JOIN customers c ON a.customer_id = c.customer_id WHERE c.registered_by = ?");
    $stmt->bind_param("i", $current_staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $staff_dashboard_data['total_managed_balance'] = $result->fetch_assoc()['total_managed_balance'] ?? 0;
    $stmt->close();

    // جلب عدد العملاء المسجلين بواسطة هذا الموظف
    $stmt = $conn->prepare("SELECT COUNT(*) AS managed_customers FROM customers WHERE registered_by = ?");
    $stmt->bind_param("i", $current_staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $staff_dashboard_data['managed_customers'] = $result->fetch_assoc()['managed_customers'] ?? 0;
    $stmt->close();

    // جلب عدد التحويلات التي تمت معالجتها بواسطة هذا الموظف اليوم
    $stmt = $conn->prepare("SELECT COUNT(*) AS processed_transactions_today FROM transactions WHERE processed_by = ? AND DATE(transaction_date) = CURDATE()");
    $stmt->bind_param("i", $current_staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $staff_dashboard_data['processed_transactions_today'] = $result->fetch_assoc()['processed_transactions_today'] ?? 0;
    $stmt->close();

    // جلب طلبات القروض المعلقة التي قد يحتاج الموظف لمراجعتها
    $stmt = $conn->prepare("SELECT COUNT(*) AS pending_loan_apps FROM loans WHERE status = 'pending'"); // يمكن تعديلها لتكون خاصة بالفرع مثلاً
    $stmt->execute();
    $result = $stmt->get_result();
    $staff_dashboard_data['pending_loan_apps'] = $result->fetch_assoc()['pending_loan_apps'] ?? 0;
    $stmt->close();

    // أحدث المعاملات التي قام بها هذا الموظف
    $stmt = $conn->prepare("SELECT t.*, a.account_number, c.first_name, c.last_name FROM transactions t JOIN accounts a ON t.account_id = a.account_id JOIN customers c ON a.customer_id = c.customer_id WHERE t.processed_by = ? ORDER BY transaction_date DESC LIMIT 4");
    $stmt->bind_param("i", $current_staff_id);
    $stmt->execute();
    $staff_recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} else {
    $staff_dashboard_data = [
        'total_managed_balance' => 'N/A',
        'managed_customers' => 'N/A',
        'processed_transactions_today' => 'N/A',
        'pending_loan_apps' => 'N/A'
    ];
    $staff_recent_transactions = [];
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">لوحة تحكم الموظف</h1>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">الرصيد الإجمالي للعملاء المسجلين</p>
                <h3 class="text-2xl font-bold text-green-600"><?= number_format($staff_dashboard_data['total_managed_balance'], 2) ?> <span class="text-sm">LYD</span></h3>
            </div>
            <div class="bg-green-100 p-3 rounded-full">
                <i class="fas fa-wallet text-green-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-green-600 mt-2"><i class="fas fa-info-circle"></i> رصيد العملاء الذين سجلتهم</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">عدد العملاء المسجلين بواسطتي</p>
                <h3 class="text-2xl font-bold text-blue-600"><?= number_format($staff_dashboard_data['managed_customers']) ?></h3>
            </div>
            <div class="bg-blue-100 p-3 rounded-full">
                <i class="fas fa-users text-blue-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-blue-600 mt-2"><i class="fas fa-user-plus"></i> عملاء جدد هذا الشهر</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">التحويلات التي تمت معالجتها اليوم</p>
                <h3 class="text-2xl font-bold text-purple-600"><?= number_format($staff_dashboard_data['processed_transactions_today']) ?> <span class="text-sm">عملية</span></h3>
            </div>
            <div class="bg-purple-100 p-3 rounded-full">
                <i class="fas fa-exchange-alt text-purple-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-purple-600 mt-2"><i class="fas fa-check-circle"></i> عمليات تم إنجازها اليوم</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">طلبات القروض المعلقة</p>
                <h3 class="text-2xl font-bold text-orange-600"><?= number_format($staff_dashboard_data['pending_loan_apps']) ?></h3>
            </div>
            <div class="bg-orange-100 p-3 rounded-full">
                <i class="fas fa-hand-holding-usd text-orange-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-orange-600 mt-2"><i class="fas fa-clock"></i> بانتظار مراجعتي</p>
    </div>
</div>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">أحدث المعاملات التي قمت بمعالجتها</h2>
        <a href="transactions/list.php" class="text-green-600 hover:underline">عرض الكل</a>
    </div>
    
    <div class="space-y-4">
        <?php if (!empty($staff_recent_transactions)): ?>
            <?php foreach ($staff_recent_transactions as $transaction): ?>
                <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition duration-200">
                    <div class="flex items-center space-x-3 space-x-reverse">
                        <div class="bg-purple-100 p-2 rounded-full">
                            <i class="fas fa-exchange-alt text-purple-600"></i>
                        </div>
                        <div>
                            <h4 class="font-medium">
                                <?php 
                                    if ($transaction['transaction_type'] == 'transfer_out') {
                                        echo 'تحويل من ' . htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']);
                                    } elseif ($transaction['transaction_type'] == 'deposit') {
                                        echo 'إيداع نقدي لـ ' . htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']);
                                    } elseif ($transaction['transaction_type'] == 'withdrawal') {
                                        echo 'سحب نقدي من ' . htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']);
                                    } else {
                                        echo 'معاملة أخرى';
                                    }
                                ?>
                            </h4>
                            <p class="text-xs text-gray-500">حساب: <?= $transaction['account_number'] ?> - <?= format_date_time($transaction['transaction_date']) ?></p>
                        </div>
                    </div>
                    <div class="text-right">
                        <p class="font-bold <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'text-green-500' : 'text-red-500' ?>">
                            <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? '+' : '-' ?> <?= number_format($transaction['amount'], 2) ?> LYD
                        </p>
                        <p class="text-xs text-gray-500"><?= ucfirst($transaction['transaction_type']) ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد تحويلات حديثة قمت بمعالجتها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>