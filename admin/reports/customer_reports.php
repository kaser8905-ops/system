<?php
// admin/reports/customer_reports.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$total_customers = 0;
$active_customers = 0;
$pending_customers = 0;
$inactive_customers = 0;
$customers_by_city = [];
$customers_by_reg_month = [];

if (isset($conn)) {
    // إجمالي العملاء حسب الحالة
    $sql_customer_counts = "SELECT status, COUNT(*) AS count FROM customers GROUP BY status";
    $result_customer_counts = $conn->query($sql_customer_counts);
    if ($result_customer_counts) {
        while ($row = $result_customer_counts->fetch_assoc()) {
            if ($row['status'] === 'active') $active_customers = $row['count'];
            elseif ($row['status'] === 'pending') $pending_customers = $row['count'];
            elseif ($row['status'] === 'inactive') $inactive_customers = $row['count'];
            $total_customers += $row['count'];
        }
    }

    // العملاء حسب المدينة
    $sql_customers_by_city = "SELECT city, COUNT(*) AS count FROM customers GROUP BY city ORDER BY count DESC LIMIT 5";
    $result_customers_by_city = $conn->query($sql_customers_by_city);
    if ($result_customers_by_city) {
        $customers_by_city = $result_customers_by_city->fetch_all(MYSQLI_ASSOC);
    }

    // العملاء حسب شهر التسجيل (لآخر 6 أشهر مثلاً)
    $sql_customers_by_reg_month = "SELECT DATE_FORMAT(registration_date, '%Y-%m') AS month, COUNT(*) AS count 
                                   FROM customers 
                                   WHERE registration_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
                                   GROUP BY month ORDER BY month ASC";
    $result_customers_by_reg_month = $conn->query($sql_customers_by_reg_month);
    if ($result_customers_by_reg_month) {
        $customers_by_reg_month = $result_customers_by_reg_month->fetch_all(MYSQLI_ASSOC);
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تقارير العملاء</h1>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-6">
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">إجمالي العملاء</h2>
        <p class="text-3xl font-bold text-blue-600"><?= number_format($total_customers) ?></p>
        <p class="text-sm text-gray-500 mt-2">إجمالي عدد العملاء المسجلين</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">حالة العملاء</h2>
        <p class="text-lg font-bold text-green-600">نشط: <?= number_format($active_customers) ?></p>
        <p class="text-lg font-bold text-yellow-600">معلق: <?= number_format($pending_customers) ?></p>
        <p class="text-lg font-bold text-red-600">غير نشط: <?= number_format($inactive_customers) ?></p>
        <p class="text-sm text-gray-500 mt-2">توزيع العملاء حسب الحالة</p>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">العملاء حسب المدينة</h2>
        <ul class="space-y-2 text-gray-700">
            <?php if (!empty($customers_by_city)): ?>
                <?php foreach ($customers_by_city as $city_data): ?>
                    <li><?= htmlspecialchars($city_data['city']) ?>: <span class="font-bold"><?= number_format($city_data['count']) ?></span></li>
                <?php endforeach; ?>
            <?php else: ?>
                <li>لا توجد بيانات للمدن.</li>
            <?php endif; ?>
        </ul>
    </div>
    </div>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">الرسوم البيانية للعملاء</h2>
    <div class="h-80 grid grid-cols-1 md:grid-cols-2 gap-4">
        <div>
            <canvas id="customerStatusChart"></canvas>
        </div>
        <div>
            <canvas id="customerRegistrationChart"></canvas>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Chart for Customer Status
    const customerStatusCtx = document.getElementById('customerStatusChart');
    if (customerStatusCtx) {
        new Chart(customerStatusCtx, {
            type: 'pie', // Pie chart for distribution
            data: {
                labels: ['نشط', 'معلق', 'غير نشط'],
                datasets: [{
                    label: 'حالة العملاء',
                    data: [<?= $active_customers ?>, <?= $pending_customers ?>, <?= $inactive_customers ?>], // بيانات من PHP
                    backgroundColor: [
                        'rgba(57, 209, 57, 0.7)', // Primary green
                        'rgba(243, 156, 18, 0.7)', // Warning orange
                        'rgba(231, 76, 60, 0.7)' // Danger red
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
                        text: 'توزيع العملاء حسب الحالة'
                    }
                }
            }
        });
    }

    // Chart for Customer Registration by Month
    const customerRegistrationCtx = document.getElementById('customerRegistrationChart');
    if (customerRegistrationCtx) {
        const months = [<?php echo implode(',', array_map(function($m){ return "'" . $m['month'] . "'"; }, $customers_by_reg_month)); ?>];
        const counts = [<?php echo implode(',', array_map(function($m){ return $m['count']; }, $customers_by_reg_month)); ?>];

        new Chart(customerRegistrationCtx, {
            type: 'bar', // Bar chart for monthly counts
            data: {
                labels: months,
                datasets: [{
                    label: 'تسجيل العملاء شهريًا',
                    data: counts,
                    backgroundColor: 'rgba(52, 152, 219, 0.7)', // Blue
                    borderColor: 'rgba(52, 152, 219, 1)',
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
                        text: 'العملاء الجدد حسب الشهر (آخر 6 أشهر)'
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'عدد العملاء'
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