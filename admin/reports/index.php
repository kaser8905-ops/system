<?php
// admin/reports/index.php
// هذه هي لوحة التقارير المركزية للمسؤول، تعرض ملخصات وإحصائيات رئيسية للتقارير.

include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

// --------------------------------------------------------------------------------------
// 1. جلب البيانات والإحصائيات الرئيسية لجميع أقسام التقارير من قاعدة البيانات
// --------------------------------------------------------------------------------------

// تهيئة متغيرات الإحصائيات العامة للتقارير
$total_customers_count = 0;
$active_customers_count = 0;
$pending_customers_count = 0;
$customer_status_dist = ['labels' => [], 'data' => [], 'colors' => []];

$total_accounts_count = 0;
$active_accounts_count = 0;
$account_types_dist = ['labels' => [], 'data' => [], 'colors' => []];

$total_transactions_count = 0;
$total_transactions_volume = 0;
$transaction_types_dist = ['labels' => [], 'data' => [], 'colors' => []];

$total_loans_count = 0;
$pending_loans_count = 0;
$approved_loans_count = 0;
$completed_loans_count = 0;
$loan_status_dist = ['labels' => [], 'data' => [], 'colors' => []];

$total_cards_count = 0;
$active_cards_count = 0;
$card_status_dist = ['labels' => [], 'data' => [], 'colors' => []];

$total_bank_balance = 0;
$total_loans_outstanding = 0; // إجمالي القروض التي لم تسدد بعد
$total_deposits_month = 0;
$total_withdrawals_month = 0;

if (isset($conn)) {
    // --- إحصائيات العملاء ---
    $sql_customers_stats = "SELECT status, COUNT(*) AS count FROM customers GROUP BY status";
    $result_customers_stats = $conn->query($sql_customers_stats);
    if ($result_customers_stats) {
        $colors_map = [
            'active' => '#28a745', // أخضر
            'pending' => '#ffc107', // أصفر
            'inactive' => '#6c757d', // رمادي
            'blocked' => '#dc3545' // أحمر
        ];
        while ($row = $result_customers_stats->fetch_assoc()) {
            $total_customers_count += $row['count'];
            if ($row['status'] == 'active') $active_customers_count = $row['count'];
            if ($row['status'] == 'pending') $pending_customers_count = $row['count'];
            $customer_status_dist['labels'][] = get_customer_status_arabic($row['status']);
            $customer_status_dist['data'][] = $row['count'];
            $customer_status_dist['colors'][] = $colors_map[$row['status']] ?? '#cccccc';
        }
    }

    // --- إحصائيات الحسابات ---
    $sql_accounts_stats = "SELECT at.type_name, COUNT(a.account_id) AS count, SUM(CASE WHEN a.status = 'active' THEN 1 ELSE 0 END) AS active_count
                           FROM account_types at LEFT JOIN accounts a ON at.type_id = a.account_type_id GROUP BY at.type_name";
    $result_accounts_stats = $conn->query($sql_accounts_stats);
    if ($result_accounts_stats) {
        $colors_map = ['حساب جاري' => '#3498db', 'حساب توفير' => '#27ae60'];
        while ($row = $result_accounts_stats->fetch_assoc()) {
            $total_accounts_count += $row['count'];
            $active_accounts_count += $row['active_count'];
            $account_types_dist['labels'][] = $row['type_name'];
            $account_types_dist['data'][] = $row['count'];
            $account_types_dist['colors'][] = $colors_map[$row['type_name']] ?? '#9b59b6';
        }
    }
    $sql_total_bank_balance = "SELECT SUM(balance) AS total_balance FROM accounts WHERE status = 'active'";
    $result_total_bank_balance = $conn->query($sql_total_bank_balance);
    $total_bank_balance = $result_total_bank_balance->fetch_assoc()['total_balance'] ?? 0;


    // --- إحصائيات المعاملات ---
    $sql_transactions_stats = "SELECT transaction_type, COUNT(*) AS count, SUM(amount) AS volume FROM transactions GROUP BY transaction_type";
    $result_transactions_stats = $conn->query($sql_transactions_stats);
    if ($result_transactions_stats) {
        $colors_map = [
            'deposit' => '#2ecc71', 'withdrawal' => '#e74c3c', 'transfer_in' => '#3498db', 'transfer_out' => '#f39c12',
            'loan_payment' => '#9b59b6', 'card_payment' => '#1abc9c', 'fee' => '#bdc3c7', 'interest_credit' => '#27ae60', 'interest_debit' => '#c0392b'
        ];
        while ($row = $result_transactions_stats->fetch_assoc()) {
            $total_transactions_count += $row['count'];
            $total_transactions_volume += $row['volume'];
            $transaction_types_dist['labels'][] = get_arabic_transaction_type($row['transaction_type']);
            $transaction_types_dist['data'][] = $row['count'];
            $transaction_types_dist['colors'][] = $colors_map[$row['transaction_type']] ?? '#7f8c8d';
        }
    }
    // إجمالي الإيداعات والسحوبات للشهر الحالي
    $first_day_of_month = date('Y-m-01 00:00:00');
    $last_day_of_month = date('Y-m-t 23:59:59');
    $sql_monthly_flow = $conn->prepare("SELECT 
                                            SUM(CASE WHEN transaction_type IN ('deposit', 'transfer_in', 'interest_credit') THEN amount ELSE 0 END) AS deposits_sum,
                                            SUM(CASE WHEN transaction_type IN ('withdrawal', 'transfer_out', 'loan_payment', 'card_payment', 'fee', 'interest_debit') THEN amount ELSE 0 END) AS withdrawals_sum
                                        FROM transactions
                                        WHERE transaction_date BETWEEN ? AND ?");
    $sql_monthly_flow->bind_param("ss", $first_day_of_month, $last_day_of_month);
    $sql_monthly_flow->execute();
    $monthly_flow_data = $sql_monthly_flow->get_result()->fetch_assoc();
    $sql_monthly_flow->close();
    $total_deposits_month = $monthly_flow_data['deposits_sum'] ?? 0;
    $total_withdrawals_month = $monthly_flow_data['withdrawals_sum'] ?? 0;


    // --- إحصائيات القروض ---
    $sql_loans_stats = "SELECT status, COUNT(*) AS count, SUM(loan_amount) AS volume FROM loans GROUP BY status";
    $result_loans_stats = $conn->query($sql_loans_stats);
    if ($result_loans_stats) {
        $colors_map = [
            'pending' => '#ffc107', 'approved' => '#28a745', 'completed' => '#17a2b8', 'rejected' => '#dc3545', 'defaulted' => '#6c757d'
        ];
        while ($row = $result_loans_stats->fetch_assoc()) {
            $total_loans_count += $row['count'];
            if ($row['status'] == 'pending') $pending_loans_count = $row['count'];
            if ($row['status'] == 'approved') $approved_loans_count = $row['count'];
            if ($row['status'] == 'completed') $completed_loans_count = $row['count'];
            $loan_status_dist['labels'][] = get_arabic_loan_status($row['status']);
            $loan_status_dist['data'][] = $row['count'];
            $loan_status_dist['colors'][] = $colors_map[$row['status']] ?? '#cccccc';
        }
    }
    // حساب إجمالي القروض المستحقة (التي لم تكتمل بعد)
    $sql_loans_outstanding = "SELECT SUM(l.loan_amount - COALESCE(lp.total_paid, 0)) AS outstanding_loans
                              FROM loans l
                              LEFT JOIN (SELECT loan_id, SUM(amount_paid) AS total_paid FROM loan_payments GROUP BY loan_id) lp ON l.loan_id = lp.loan_id
                              WHERE l.status IN ('approved', 'defaulted')"; // القروض التي لم تسدد بالكامل
    $result_loans_outstanding = $conn->query($sql_loans_outstanding);
    $total_loans_outstanding = $result_loans_outstanding->fetch_assoc()['outstanding_loans'] ?? 0;


    // --- إحصائيات البطاقات ---
    $sql_cards_stats = "SELECT status, COUNT(*) AS count FROM cards GROUP BY status";
    $result_cards_stats = $conn->query($sql_cards_stats);
    if ($result_cards_stats) {
        $colors_map = [
            'active' => '#28a745', 'pending_issue' => '#007bff', 'inactive' => '#6c757d', 'blocked' => '#dc3545', 'lost' => '#f39c12', 'stolen' => '#6610f2', 'rejected' => '#7f8c8d'
        ];
        while ($row = $result_cards_stats->fetch_assoc()) {
            $total_cards_count += $row['count'];
            if ($row['status'] == 'active') $active_cards_count = $row['count'];
            $card_status_dist['labels'][] = get_arabic_card_status($row['status']);
            $card_status_dist['data'][] = $row['count'];
            $card_status_dist['colors'][] = $colors_map[$row['status']] ?? '#cccccc';
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">لوحة التقارير المصرفية</h1>

<?= get_and_clear_feedback_message() ?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 mb-6">

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">تقرير العملاء</h2>
            <a href="customer_reports.php" class="text-green-600 hover:underline text-sm flex items-center">
                عرض التفاصيل <i class="fas fa-arrow-left mr-1 text-xs"></i>
            </a>
        </div>
        <div class="flex items-center space-x-4 space-x-reverse mb-3">
            <div class="bg-blue-100 p-3 rounded-full">
                <i class="fas fa-users text-blue-600 text-xl"></i>
            </div>
            <div>
                <p class="text-gray-500">إجمالي العملاء</p>
                <h3 class="text-2xl font-bold text-blue-600"><?= number_format($total_customers_count) ?></h3>
            </div>
        </div>
        <p class="text-sm text-gray-600">منهم <span class="font-bold text-green-600"><?= number_format($active_customers_count) ?></span> عميل نشط، و <span class="font-bold text-orange-600"><?= number_format($pending_customers_count) ?></span> قيد المراجعة.</p>
        <div class="h-24 mt-4">
            <canvas id="customerStatusChartMini"></canvas>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">تقرير الحسابات</h2>
            <a href="../accounts/list.php" class="text-green-600 hover:underline text-sm flex items-center">
                عرض التفاصيل <i class="fas fa-arrow-left mr-1 text-xs"></i>
            </a>
        </div>
        <div class="flex items-center space-x-4 space-x-reverse mb-3">
            <div class="bg-purple-100 p-3 rounded-full">
                <i class="fas fa-wallet text-purple-600 text-xl"></i>
            </div>
            <div>
                <p class="text-gray-500">إجمالي الحسابات النشطة</p>
                <h3 class="text-2xl font-bold text-purple-600"><?= number_format($active_accounts_count) ?></h3>
            </div>
        </div>
        <p class="text-sm text-gray-600">بإجمالي رصيد <span class="font-bold text-green-600"><?= format_currency($total_bank_balance, 'LYD') ?></span>.</p>
        <div class="h-24 mt-4">
            <canvas id="accountTypesChartMini"></canvas>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">تقرير المعاملات</h2>
            <a href="transaction_reports.php" class="text-green-600 hover:underline text-sm flex items-center">
                عرض التفاصيل <i class="fas fa-arrow-left mr-1 text-xs"></i>
            </a>
        </div>
        <div class="flex items-center space-x-4 space-x-reverse mb-3">
            <div class="bg-yellow-100 p-3 rounded-full">
                <i class="fas fa-exchange-alt text-yellow-600 text-xl"></i>
            </div>
            <div>
                <p class="text-gray-500">إجمالي المعاملات</p>
                <h3 class="text-2xl font-bold text-yellow-600"><?= number_format($total_transactions_count) ?></h3>
            </div>
        </div>
        <p class="text-sm text-gray-600">بحجم إجمالي <span class="font-bold text-green-600"><?= format_currency($total_transactions_volume, 'LYD') ?></span>.</p>
        <div class="h-24 mt-4">
            <canvas id="transactionTypesChartMini"></canvas>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">تقرير القروض</h2>
            <a href="../loans/list.php" class="text-green-600 hover:underline text-sm flex items-center">
                عرض التفاصيل <i class="fas fa-arrow-left mr-1 text-xs"></i>
            </a>
        </div>
        <div class="flex items-center space-x-4 space-x-reverse mb-3">
            <div class="bg-red-100 p-3 rounded-full">
                <i class="fas fa-hand-holding-usd text-red-600 text-xl"></i>
            </div>
            <div>
                <p class="text-gray-500">إجمالي القروض</p>
                <h3 class="text-2xl font-bold text-red-600"><?= number_format($total_loans_count) ?></h3>
            </div>
        </div>
        <p class="text-sm text-gray-600">منها <span class="font-bold text-orange-600"><?= number_format($pending_loans_count) ?></span> معلقة، ومبلغ <span class="font-bold text-purple-600"><?= format_currency($total_loans_outstanding, 'LYD') ?></span> مستحق.</p>
        <div class="h-24 mt-4">
            <canvas id="loanStatusChartMini"></canvas>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">تقرير البطاقات</h2>
            <a href="../cards/list.php" class="text-green-600 hover:underline text-sm flex items-center">
                عرض التفاصيل <i class="fas fa-arrow-left mr-1 text-xs"></i>
            </a>
        </div>
        <div class="flex items-center space-x-4 space-x-reverse mb-3">
            <div class="bg-teal-100 p-3 rounded-full">
                <i class="fas fa-credit-card text-teal-600 text-xl"></i>
            </div>
            <div>
                <p class="text-gray-500">إجمالي البطاقات</p>
                <h3 class="text-2xl font-bold text-teal-600"><?= number_format($total_cards_count) ?></h3>
            </div>
        </div>
        <p class="text-sm text-gray-600">منها <span class="font-bold text-green-600"><?= number_format($active_cards_count) ?></span> بطاقة نشطة.</p>
        <div class="h-24 mt-4">
            <canvas id="cardStatusChartMini"></canvas>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex justify-between items-center mb-4">
            <h2 class="text-xl font-bold text-gray-800">تقارير مخصصة</h2>
            <a href="custom_reports.php" class="text-green-600 hover:underline text-sm flex items-center">
                إنشاء تقرير <i class="fas fa-arrow-left mr-1 text-xs"></i>
            </a>
        </div>
        <div class="flex items-center space-x-4 space-x-reverse mb-3">
            <div class="bg-gray-100 p-3 rounded-full">
                <i class="fas fa-cogs text-gray-600 text-xl"></i>
            </div>
            <div>
                <p class="text-gray-500">مرونة الفلترة</p>
                <h3 class="text-xl font-bold text-gray-700">تقارير مخصصة</h3>
            </div>
        </div>
        <p class="text-sm text-gray-600">قم بإنشاء تقارير مفصلة بمعايير فلترة خاصة بك.</p>
        <div class="h-24 mt-4 flex items-center justify-center text-gray-400">
            <i class="fas fa-filter text-5xl"></i>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // وظيفة عامة لإنشاء رسم بياني دائري/دونات صغير
    function createMiniDoughnutChart(canvasId, labels, data, colors) {
        const ctx = document.getElementById(canvasId);
        if (ctx) {
            new Chart(ctx, {
                type: 'doughnut',
                data: {
                    labels: labels,
                    datasets: [{
                        data: data,
                        backgroundColor: colors,
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%', // لجعلها دائرية
                    plugins: {
                        legend: { display: false }, // لا تظهر المفتاح
                        tooltip: { enabled: true } // تفعيل التلميحات
                    },
                    elements: { arc: { borderWidth: 0 } }
                }
            });
        }
    }

    // 1. رسم بياني لحالة العملاء
    const customerStatusLabels = <?= json_encode($customer_status_dist['labels']) ?>;
    const customerStatusCounts = <?= json_encode($customer_status_dist['data']) ?>;
    const customerStatusColors = <?= json_encode($customer_status_dist['colors']) ?>;
    createMiniDoughnutChart('customerStatusChartMini', customerStatusLabels, customerStatusCounts, customerStatusColors);

    // 2. رسم بياني لأنواع الحسابات
    const accountTypesLabels = <?= json_encode($account_types_dist['labels']) ?>;
    const accountTypesCounts = <?= json_encode($account_types_dist['data']) ?>;
    const accountTypesColors = <?= json_encode($account_types_dist['colors']) ?>;
    createMiniDoughnutChart('accountTypesChartMini', accountTypesLabels, accountTypesCounts, accountTypesColors);
    
    // 3. رسم بياني لأنواع المعاملات
    const transactionTypesLabels = <?= json_encode($transaction_types_dist['labels']) ?>;
    const transactionTypesCounts = <?= json_encode($transaction_types_dist['data']) ?>;
    const transactionTypesColors = <?= json_encode($transaction_types_dist['colors']) ?>;
    createMiniDoughnutChart('transactionTypesChartMini', transactionTypesLabels, transactionTypesCounts, transactionTypesColors);

    // 4. رسم بياني لحالة القروض
    const loanStatusLabels = <?= json_encode($loan_status_dist['labels']) ?>;
    const loanStatusCounts = <?= json_encode($loan_status_dist['data']) ?>;
    const loanStatusColors = <?= json_encode($loan_status_dist['colors']) ?>;
    createMiniDoughnutChart('loanStatusChartMini', loanStatusLabels, loanStatusCounts, loanStatusColors);

    // 5. رسم بياني لحالة البطاقات
    const cardStatusLabels = <?= json_encode($card_status_dist['labels']) ?>;
    const cardStatusCounts = <?= json_encode($card_status_dist['data']) ?>;
    const cardStatusColors = <?= json_encode($card_status_dist['colors']) ?>;
    createMiniDoughnutChart('cardStatusChartMini', cardStatusLabels, cardStatusCounts, cardStatusColors);
});
</script>


<?php
include_once __DIR__ . '/../../includes/footer.php';
?>