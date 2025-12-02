<?php
// staff/loans/applications.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff');

$pending_loan_applications = [];
$feedback_message = '';
$feedback_type = '';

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

// معالجة قبول/رفض الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['loan_id'])) {
    $loan_id = trim($_POST['loan_id']);
    $action = $_POST['action']; // 'approve' or 'reject'
    $processed_by = $_SESSION['user_id'];

    if (!filter_var($loan_id, FILTER_VALIDATE_INT)) {
        $feedback_message = "معرف القرض غير صالح.";
        $feedback_type = "error";
    } else {
        $conn->begin_transaction();
        try {
            // التحقق من حالة القرض الحالية قبل التعديل
            $stmt_check = $conn->prepare("SELECT status FROM loans WHERE loan_id = ? FOR UPDATE");
            $stmt_check->bind_param("i", $loan_id);
            $stmt_check->execute();
            $current_loan_status = $stmt_check->get_result()->fetch_assoc()['status'] ?? null;
            $stmt_check->close();

            if ($current_loan_status !== 'pending') {
                throw new Exception("حالة القرض ليست معلقة ولا يمكن معالجتها.");
            }

            if ($action === 'approve') {
                $new_status = 'approved';
                // عند الموافقة، قم بإضافة مبلغ القرض إلى حساب العميل
                $stmt_get_account_info = $conn->prepare("SELECT account_id, balance FROM accounts WHERE account_id = (SELECT account_id FROM loans WHERE loan_id = ?) FOR UPDATE");
                $stmt_get_account_info->bind_param("i", $loan_id);
                $stmt_get_account_info->execute();
                $account_row = $stmt_get_account_info->get_result()->fetch_assoc();
                $stmt_get_account_info->close();

                if (!$account_row) {
                    throw new Exception("الحساب المرتبط بالقرض غير موجود.");
                }

                $loan_amount_query = $conn->prepare("SELECT loan_amount FROM loans WHERE loan_id = ?");
                $loan_amount_query->bind_param("i", $loan_id);
                $loan_amount_query->execute();
                $loan_amount_result = $loan_amount_query->get_result();
                $loan_amount = $loan_amount_result->fetch_assoc()['loan_amount'];
                $loan_amount_query->close();

                $new_account_balance = $account_row['balance'] + $loan_amount;
                $stmt_update_account_balance = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
                $stmt_update_account_balance->bind_param("di", $new_account_balance, $account_row['account_id']);
                if (!$stmt_update_account_balance->execute()) {
                    throw new Exception("فشل تحديث رصيد حساب العميل بعد الموافقة على القرض.");
                }
                $stmt_update_account_balance->close();

                // تسجيل معاملة الإيداع للقرض
                $transaction_type = 'deposit'; // أو 'loan_disbursement'
                $description = 'إيداع مبلغ القرض في الحساب';
                $stmt_insert_transaction = $conn->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, processed_by) VALUES (?, ?, ?, ?, ?)");
                $stmt_insert_transaction->bind_param("isdsi", $account_row['account_id'], $transaction_type, $loan_amount, $description, $processed_by);
                if (!$stmt_insert_transaction->execute()) {
                    throw new Exception("فشل تسجيل معاملة صرف القرض.");
                }
                $stmt_insert_transaction->close();

            } elseif ($action === 'reject') {
                $new_status = 'rejected';
            } else {
                throw new Exception("إجراء غير صالح.");
            }

            $stmt_update_loan = $conn->prepare("UPDATE loans SET status = ?, approved_by = ? WHERE loan_id = ?");
            $stmt_update_loan->bind_param("sii", $new_status, $processed_by, $loan_id);
            if (!$stmt_update_loan->execute()) {
                throw new Exception("فشل تحديث حالة القرض: " . $stmt_update_loan->error);
            }
            $stmt_update_loan->close();

            $conn->commit();
            $feedback_message = "تم " . ($action === 'approve' ? "الموافقة" : "رفض") . " على طلب القرض بنجاح.";
            $feedback_type = "success";
            // إعادة توجيه لتحديث القائمة وتجنب إعادة إرسال النموذج
            redirect('applications.php');
        } catch (Exception $e) {
            $conn->rollback();
            $feedback_message = "خطأ في معالجة طلب القرض: " . $e->getMessage();
            $feedback_type = "error";
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">طلبات القروض المعلقة</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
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
                                <form action="applications.php" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من الموافقة على هذا القرض؟');">
                                    <input type="hidden" name="loan_id" value="<?= $loan['loan_id'] ?>">
                                    <input type="hidden" name="action" value="approve">
                                    <button type="submit" class="text-green-600 hover:text-green-800" title="موافقة">
                                        <i class="fas fa-check-circle"></i>
                                    </button>
                                </form>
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