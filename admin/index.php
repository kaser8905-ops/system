<?php
// admin/index.php
include_once __DIR__ . '/../includes/header.php';
require_role('admin'); // التأكد من أن المستخدم مسؤول

// هنا يمكنك تضمين محتوى لوحة تحكم المسؤول الرئيسية
// التي ستعرض الإحصائيات والبيانات الخاصة بالمسؤول
// هذه ستكون مشابهة لـ public/index.php ولكن ببيانات ونطاق أوسع (ليس فقط ما سجله المستخدم الحالي)

// مثال على جلب بيانات للوحة تحكم المسؤول
if (isset($conn)) {
    // إجمالي الرصيد في جميع الحسابات
    $total_bank_balance_query = $conn->query("SELECT SUM(balance) AS total_bank_balance FROM accounts");
    $total_bank_balance = $total_bank_balance_query->fetch_assoc()['total_bank_balance'] ?? 0;

    // إجمالي عدد العملاء
    $total_customers_query = $conn->query("SELECT COUNT(*) AS total_customers FROM customers");
    $total_customers = $total_customers_query->fetch_assoc()['total_customers'] ?? 0;

    // التحويلات اليوم
    $trans_today_query = $conn->query("SELECT COUNT(*) AS trans_count FROM transactions WHERE DATE(transaction_date) = CURDATE()");
    $trans_today = $trans_today_query->fetch_assoc()['trans_count'] ?? 0;

    // طلبات القروض المعلقة
    $pending_loans_query = $conn->query("SELECT COUNT(*) AS pending_loans FROM loans WHERE status = 'pending'");
    $pending_loans = $pending_loans_query->fetch_assoc()['pending_loans'] ?? 0;

    // أحدث التحويلات (يمكن جلب المزيد أو تفاصيل مختلفة عن الموظف)
    $stmt = $conn->prepare("SELECT t.*, a.account_number, c.first_name, c.last_name FROM transactions t JOIN accounts a ON t.account_id = a.account_id JOIN customers c ON a.customer_id = c.customer_id ORDER BY transaction_date DESC LIMIT 4");
    $stmt->execute();
    $admin_recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $total_bank_balance = 'N/A';
    $total_customers = 'N/A';
    $trans_today = 'N/A';
    $pending_loans = 'N/A';
    $admin_recent_transactions = [];
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">لوحة تحكم المسؤول</h1>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">الرصيد الإجمالي للبنك</p>
                <h3 class="text-2xl font-bold text-green-600"><?= number_format($total_bank_balance, 2) ?> <span class="text-sm">LYD</span></h3>
            </div>
            <div class="bg-green-100 p-3 rounded-full">
                <i class="fas fa-money-bill-wave text-green-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-green-600 mt-2"><i class="fas fa-arrow-up"></i> إحصائيات البنك بالكامل</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">إجمالي عدد العملاء</p>
                <h3 class="text-2xl font-bold text-blue-600"><?= number_format($total_customers) ?></h3>
            </div>
            <div class="bg-blue-100 p-3 rounded-full">
                <i class="fas fa-users text-blue-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-blue-600 mt-2"><i class="fas fa-arrow-up"></i> عملاء مسجلون</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">التحويلات اليومية</p>
                <h3 class="text-2xl font-bold text-purple-600"><?= number_format($trans_today) ?> <span class="text-sm">عملية</span></h3>
            </div>
            <div class="bg-purple-100 p-3 rounded-full">
                <i class="fas fa-exchange-alt text-purple-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-purple-600 mt-2"><i class="fas fa-arrow-up"></i> عمليات اليوم</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">طلبات قروض معلقة</p>
                <h3 class="text-2xl font-bold text-orange-600"><?= number_format($pending_loans) ?></h3>
            </div>
            <div class="bg-orange-100 p-3 rounded-full">
                <i class="fas fa-hand-holding-usd text-orange-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-orange-600 mt-2"><i class="fas fa-clock"></i> بانتظار المراجعة</p>
    </div>
</div>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">أحدث التحويلات (على مستوى البنك)</h2>
        <a href="transactions/list.php" class="text-green-600 hover:underline">عرض الكل</a>
    </div>
    
    <div class="space-y-4">
        <?php if (!empty($admin_recent_transactions)): ?>
            <?php foreach ($admin_recent_transactions as $transaction): ?>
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
            <p class="text-center text-gray-500">لا توجد تحويلات حديثة لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>