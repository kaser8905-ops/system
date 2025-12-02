<?php
// admin/settings/logs.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // Only admins can access this page

$audit_logs = [];
$feedback_message = '';
$feedback_type = '';

// Fetch audit logs from database
if (isset($conn)) {
    // Join with users table to get full name of the user who performed the action
    $sql = "SELECT al.*, u.username, u.full_name FROM audit_logs al LEFT JOIN users u ON al.user_id = u.user_id ORDER BY al.timestamp DESC LIMIT 100"; // Limit to recent 100 logs
    $result = $conn->query($sql);
    if ($result) {
        $audit_logs = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب سجلات التدقيق: " . $conn->error;
        $feedback_type = "error";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">سجلات النظام (Audit Logs)</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">أحدث 100 سجل</h2>
    
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($audit_logs)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">التاريخ والوقت</th>
                        <th class="py-3 px-4">المستخدم</th>
                        <th class="py-3 px-4">الإجراء</th>
                        <th class="py-3 px-4">الوحدة</th>
                        <th class="py-3 px-4">معرف السجل المتأثر</th>
                        <th class="py-3 px-4">عنوان IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($audit_logs as $log): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($log['timestamp']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($log['full_name'] ?? $log['username'] ?? 'مستخدم محذوف') ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($log['action']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($log['module']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($log['record_id'] ?? 'N/A') ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= htmlspecialchars($log['ip_address'] ?? 'N/A') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد سجلات تدقيق لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>