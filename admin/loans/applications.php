<?php
// admin/loans/applications.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$pending_loan_applications = [];
$feedback_message = '';
$feedback_type = '';

// جلب رسائل التغذية الراجعة (feedback messages) من الجلسة إذا كانت موجودة
if (isset($_SESSION['feedback_message'])) {
    $feedback_message = $_SESSION['feedback_message'];
    $feedback_type = $_SESSION['feedback_type'];
    unset($_SESSION['feedback_message']); // حذف الرسالة بعد عرضها
    unset($_SESSION['feedback_type']);
}


if (isset($conn)) {
    // جلب طلبات القروض المعلقة
    $sql = "SELECT l.*, c.first_name, c.last_name, a.account_number 
            FROM loans l 
            JOIN customers c ON l.customer_id = c.customer_id 
            JOIN accounts a ON l.account_id = a.account_id
            WHERE l.status = 'pending' ORDER BY l.start_date ASC"; // عرض الأقدم أولاً
    $result = $conn->query($sql);
    if ($result) {
        $pending_loan_applications = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب طلبات القروض: " . $conn->error;
        $feedback_type = "error";
    }
}

// *** تم حذف منطق معالجة POST (الموافقة/الرفض) من هنا 
// *** ليتم التعامل معه في ملفات approve.php و reject.php المنفصلة.

// معالجة الرفض: هذه ستكون عملية POST إلى ملف reject.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reject' && isset($_POST['loan_id'])) {
    $loan_id = trim($_POST['loan_id']);
    // في نظام إنتاجي، يجب أن يتم توجيه هذا إلى reject.php
    // ولكن نظرًا لأننا لا ننشئ reject.php منفصلاً بناءً على طلبك السابق،
    // سنعيد المنطق هنا للحفاظ على الوظيفة.
    // الأفضل هو إنشاء reject.php مثل approve.php تماماً.
    $processed_by = $_SESSION['user_id'];
    $conn->begin_transaction();
    try {
        $stmt_check = $conn->prepare("SELECT status FROM loans WHERE loan_id = ? FOR UPDATE");
        $stmt_check->bind_param("i", $loan_id);
        $stmt_check->execute();
        $current_loan_status = $stmt_check->get_result()->fetch_assoc()['status'] ?? null;
        $stmt_check->close();

        if ($current_loan_status !== 'pending') {
            throw new Exception("حالة القرض ليست معلقة ولا يمكن رفضها.");
        }

        $new_status = 'rejected';
        $stmt_update_loan = $conn->prepare("UPDATE loans SET status = ?, approved_by = ? WHERE loan_id = ?");
        $stmt_update_loan->bind_param("sii", $new_status, $processed_by, $loan_id);
        if (!$stmt_update_loan->execute()) {
            throw new Exception("فشل تحديث حالة القرض إلى مرفوض: " . $stmt_update_loan->error);
        }
        $stmt_update_loan->close();

        $stmt_audit = $conn->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
        $action_desc = "رفض طلب القرض";
        $module = "Loans";
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
        $stmt_audit->bind_param("issis", $processed_by, $action_desc, $module, $loan_id, $ip_address);
        $stmt_audit->execute();
        $stmt_audit->close();

        $conn->commit();
        $_SESSION['feedback_message'] = "تم رفض طلب القرض بنجاح.";
        $_SESSION['feedback_type'] = "success";
        redirect('applications.php'); // إعادة توجيه لتحديث القائمة
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['feedback_message'] = "خطأ في معالجة رفض القرض: " . $e->getMessage();
        $_SESSION['feedback_type'] = "error";
        redirect('applications.php'); // إعادة توجيه
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">طلبات القروض المعلقة</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">الطلبات بانتظار المراجعة</h2>
        <a href="list.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-700 transition duration-300">
            <i class="fas fa-hand-holding-usd ml-2"></i> عرض جميع القروض
        </a>
    </div>

    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($pending_loan_applications)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">رقم الطلب</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">الحساب</th>
                        <th class="py-3 px-4">المبلغ</th>
                        <th class="py-3 px-4">الفائدة</th>
                        <th class="py-3 px-4">المدة (شهر)</th>
                        <th class="py-3 px-4">القسط الشهري</th>
                        <th class="py-3 px-4">تاريخ الطلب</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($pending_loan_applications as $loan): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['loan_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['account_number']) ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($loan['loan_amount'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['interest_rate']) ?>%</td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($loan['term_months']) ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($loan['monthly_payment'], 2) ?> LYD</td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($loan['start_date']) ?></td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="approve.php?loan_id=<?= $loan['loan_id'] ?>" 
                                   class="text-green-600 hover:text-green-800" 
                                   title="موافقة" 
                                   onclick="return confirm('هل أنت متأكد من الموافقة على هذا القرض؟ سيتم إيداع المبلغ في حساب العميل.');">
                                    <i class="fas fa-check-circle"></i>
                                </a>
                                <form action="applications.php" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من رفض هذا القرض؟');">
                                    <input type="hidden" name="loan_id" value="<?= $loan['loan_id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="رفض">
                                        <i class="fas fa-times-circle"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد طلبات قروض معلقة حالياً.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
// get_arabic_loan_status وظيفة موجودة في functions.php
?>