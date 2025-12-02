<?php
// admin/reports/transaction_reports.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$total_transactions_count = 0;
$total_transaction_volume = 0;
$transactions_by_type = [];
$transactions_by_month = [];
$top_transactions = [];

if (isset($conn)) {
    // إجمالي عدد المعاملات وحجمها
    $sql_total_trans = "SELECT COUNT(*) AS total_count, SUM(amount) AS total_volume FROM transactions";
    $result_total_trans = $conn->query($sql_total_trans);
    if ($result_total_trans) {
        $data = $result_total_trans->fetch_assoc();
        $total_transactions_count = $data['total_count'] ?? 0;
        $total_transaction_volume = $data['total_volume'] ?? 0;
    }

    // المعاملات حسب النوع
    $sql_trans_by_type = "SELECT transaction_type, COUNT(*) AS count, SUM(amount) AS volume FROM transactions GROUP BY transaction_type ORDER BY count DESC";
    $result_trans_by_type = $conn->query($sql_trans_by_type);
    if ($result_trans_by_type) {
        $transactions_by_type = $result_trans_by_type->fetch_all(MYSQLI_ASSOC);
    }

    // المعاملات حسب الشهر (لآخر 12 شهرًا مثلاً)
    $sql_trans_by_month = "SELECT DATE_FORMAT(transaction_date, '%Y-%m') AS month, COUNT(*) AS count, SUM(amount) AS volume 
                           FROM transactions 
                           WHERE transaction_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
                           GROUP BY month ORDER BY month ASC";
    $result_trans_by_month = $conn->query($sql_trans_by_month);
    if ($result_trans_by_month) {
        $transactions_by_month = $result_trans_by_month->fetch_all(MYSQLI_ASSOC);
    }

    // أكبر 5 معاملات
    $sql_top_transactions = "SELECT t.*, c.first_name, c.last_name, a.account_number 
                             FROM transactions t 
                             JOIN accounts a ON t.account_id = a.account_id 
                             JOIN customers c ON a.customer_id = c.customer_id 
                             ORDER BY amount DESC LIMIT 5";
    $result_top_transactions = $conn->query($sql_top_transactions);
    if ($result_top_transactions) {
        $top_transactions = $result_top_transactions->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تقارير المعاملات</h1>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">إجمالي عدد المعاملات</h2>
        <p class="text-3xl font-bold text-purple-600"><?= number_format($total_transactions_count) ?></p>
        <p class="text-sm text-gray-500 mt-2">إجمالي العمليات المنفذة حتى الآن</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">إجمالي حجم المعاملات</h2>
        <p class="text-3xl font-bold text-blue-600"><?= number_format($total_transaction_volume, 2) ?> LYD</p>
        <p class="text-sm text-gray-500 mt-2">القيمة الإجمالية لجميع المعاملات</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">المعاملات حسب النوع</h2>
        <ul class="space-y-2 text-gray-700">
            <?php if (!empty($transactions_by_type)): ?>
                <?php foreach ($transactions_by_type as $type_data): ?>
                    <li><?= get_arabic_transaction_type($type_data['transaction_type']) ?>: <span class="font-bold"><?= number_format($type_data['count']) ?></span> (<span class="font-medium"><?= number_format($type_data['volume'], 2) ?> LYD</span>)</li>
                <?php endforeach; ?>
            <?php else: ?>
                <li>لا توجد بيانات للمعاملات حسب النوع.</li>
            <?php endif; ?>
        </ul>
    </div>
    </div>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">الرسوم البيانية للمعاملات</h2>
    <div class="h-80 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <canvas id="transactionTypeChart"></canvas>
        </div>
        <div>
            <canvas id="transactionVolumeChart"></canvas>
        </div>
    </div>
</div>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">أكبر المعاملات الأخيرة</h2>
    <div class="overflow-x-auto">
        <?php if (!empty($top_transactions)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">التاريخ والوقت</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">النوع</th>
                        <th class="py-3 px-4">المبلغ</th>
                        <th class="py-3 px-4">الوصف</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($top_transactions as $transaction): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($transaction['transaction_date']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['account_number']) ?></td>
                            <td class="py-4 px-4 text-gray-700">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                    <?= get_arabic_transaction_type($transaction['transaction_type']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 font-bold <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'text-green-600' : 'text-red-600' ?>">
                                <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?> LYD
                            </td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['description']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد معاملات كبرى لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Chart for Transaction Types
    const transactionTypeCtx = document.getElementById('transactionTypeChart');
    if (transactionTypeCtx) {
        const types = [<?php echo implode(',', array_map(function($t){ return "'" . get_arabic_transaction_type($t['transaction_type']) . "'"; }, $transactions_by_type)); ?>];
        const counts = [<?php echo implode(',', array_map(function($t){ return $t['count']; }, $transactions_by_type)); ?>];
        
        new Chart(transactionTypeCtx, {
            type: 'doughnut', // Doughnut chart for types
            data: {
                labels: types,
                datasets: [{
                    label: 'عدد المعاملات حسب النوع',
                    data: counts,
                    backgroundColor: [
                        'rgba(57, 209, 57, 0.7)', // deposit/transfer_in
                        'rgba(231, 76, 60, 0.7)', // withdrawal/transfer_out/loan_payment/card_payment
                        'rgba(52, 152, 219, 0.7)', // other types
                        'rgba(155, 89, 182, 0.7)',
                        'rgba(241, 196, 15, 0.7)'
                    ],
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'top',
                    },
                    title: {
                        display: true,
                        text: 'توزيع المعاملات حسب النوع'
                    }
                }
            }
        });
    }

    // Chart for Transaction Volume by Month
    const transactionVolumeCtx = document.getElementById('transactionVolumeChart');
    if (transactionVolumeCtx) {
        const months = [<?php echo implode(',', array_map(function($m){ return "'" . $m['month'] . "'"; }, $transactions_by_month)); ?>];
        const volumes = [<?php echo implode(',', array_map(function($m){ return $m['volume']; }, $transactions_by_month)); ?>];

        new Chart(transactionVolumeCtx, {
            type: 'bar', // Bar chart for monthly volume
            data: {
                labels: months,
                datasets: [{
                    label: 'حجم المعاملات الشهري (LYD)',
                    data: volumes,
                    backgroundColor: 'rgba(46, 204, 113, 0.7)', // Green
                    borderColor: 'rgba(46, 204, 113, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    title: {
                        display: true,
                        text: 'حجم المعاملات حسب الشهر (آخر 12 شهرًا)'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'الحجم (LYD)'
                        }
                    },
                    x: {
                        title: {
                            display: true,
                            text: 'الشهر'
                        }
                    }
                }
            }
        });
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';

// هذه الوظيفة يجب أن تكون موجودة في functions.php
?>