<?php
// admin/reports/financial.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$total_bank_balance = 0;
$total_loans_amount = 0;
$total_completed_loans = 0;
$total_pending_loans = 0;
$total_deposits_today = 0;
$total_withdrawals_today = 0;

if (isset($conn)) {
    // جلب إجمالي الرصيد في جميع الحسابات النشطة
    $sql_total_balance = "SELECT SUM(balance) AS total_balance FROM accounts WHERE status = 'active'";
    $result_total_balance = $conn->query($sql_total_balance);
    if ($result_total_balance) {
        $total_bank_balance = $result_total_balance->fetch_assoc()['total_balance'] ?? 0;
    }

    // جلب إجمالي مبلغ القروض المصروفة (الموافق عليها)
    $sql_total_loans = "SELECT SUM(loan_amount) AS total_loans FROM loans WHERE status = 'approved' OR status = 'completed'";
    $result_total_loans = $conn->query($sql_total_loans);
    if ($result_total_loans) {
        $total_loans_amount = $result_total_loans->fetch_assoc()['total_loans'] ?? 0;
    }

    // جلب عدد القروض المكتملة والمعلقة
    $sql_completed_loans = "SELECT COUNT(*) AS count FROM loans WHERE status = 'completed'";
    $result_completed_loans = $conn->query($sql_completed_loans);
    if ($result_completed_loans) {
        $total_completed_loans = $result_completed_loans->fetch_assoc()['count'] ?? 0;
    }

    $sql_pending_loans = "SELECT COUNT(*) AS count FROM loans WHERE status = 'pending'";
    $result_pending_loans = $conn->query($sql_pending_loans);
    if ($result_pending_loans) {
        $total_pending_loans = $result_pending_loans->fetch_assoc()['count'] ?? 0;
    }

    // جلب إجمالي الإيداعات والسحوبات لليوم
    $sql_today_transactions = "SELECT SUM(CASE WHEN transaction_type = 'deposit' OR transaction_type = 'transfer_in' THEN amount ELSE 0 END) AS deposits,
                                      SUM(CASE WHEN transaction_type = 'withdrawal' OR transaction_type = 'transfer_out' OR transaction_type = 'loan_payment' OR transaction_type = 'card_payment' THEN amount ELSE 0 END) AS withdrawals
                               FROM transactions WHERE DATE(transaction_date) = CURDATE()";
    $result_today_transactions = $conn->query($sql_today_transactions);
    if ($result_today_transactions) {
        $today_transactions_data = $result_today_transactions->fetch_assoc();
        $total_deposits_today = $today_transactions_data['deposits'] ?? 0;
        $total_withdrawals_today = $today_transactions_data['withdrawals'] ?? 0;
    }

}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">التقارير المالية</h1>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">الرصيد الإجمالي للبنك</h2>
        <p class="text-2xl font-bold text-green-600"><?= number_format($total_bank_balance, 2) ?> LYD</p>
        <p class="text-sm text-gray-500 mt-2">إجمالي الرصيد في جميع الحسابات النشطة</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">إجمالي القروض المصروفة</h2>
        <p class="text-2xl font-bold text-blue-600"><?= number_format($total_loans_amount, 2) ?> LYD</p>
        <p class="text-sm text-gray-500 mt-2">إجمالي المبالغ المصروفة كقروض</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">حالة القروض</h2>
        <p class="text-lg font-bold text-green-600">المكتملة: <?= $total_completed_loans ?></p>
        <p class="text-lg font-bold text-yellow-600">المعلقة: <?= $total_pending_loans ?></p>
        <p class="text-sm text-gray-500 mt-2">عدد القروض حسب الحالة</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">إيداعات اليوم</h2>
        <p class="text-2xl font-bold text-green-600">+<?= number_format($total_deposits_today, 2) ?> LYD</p>
        <p class="text-sm text-gray-500 mt-2">إجمالي الإيداعات والتحويلات الواردة اليوم</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">سحوبات اليوم</h2>
        <p class="text-2xl font-bold text-red-600">-<?= number_format($total_withdrawals_today, 2) ?> LYD</p>
        <p class="text-sm text-gray-500 mt-2">إجمالي السحوبات والتحويلات الصادرة اليوم</p>
    </div>

    </div>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">ملخص الرسوم البيانية</h2>
    <div class="h-80">
        <canvas id="financialChart"></canvas>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const ctx = document.getElementById('financialChart');
    if (ctx) {
        new Chart(ctx, {
            type: 'line', // يمكن تغيير النوع إلى 'bar', 'pie'
            data: {
                labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'],
                datasets: [{
                    label: 'الرصيد الإجمالي للبنك (مليون)',
                    data: [100, 120, 110, 150, 130, 170], // بيانات افتراضية
                    borderColor: 'rgb(75, 192, 192)',
                    tension: 0.1,
                    fill: false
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
                        text: 'تطور الرصيد الإجمالي خلال الأشهر'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'الرصيد (مليون دينار ليبي)'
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
?>