<?php
// admin/loans/approve.php
include_once __DIR__ . '/../../config/database.php';
include_once __DIR__ . '/../../config/auth.php';
include_once __DIR__ . '/../../config/functions.php'; // لـ redirect و get_arabic_loan_status

require_role('admin'); // هذه الصفحة للمسؤولين فقط

$loan_id = $_GET['loan_id'] ?? null; // استلام معرف القرض من الرابط
$feedback_message = '';
$feedback_type = '';
$processed_by = $_SESSION['user_id']; // المستخدم الذي يقوم بالعملية

if (!$loan_id || !filter_var($loan_id, FILTER_VALIDATE_INT)) {
    $_SESSION['feedback_message'] = 'معرف القرض غير صالح لعملية الموافقة.';
    $_SESSION['feedback_type'] = 'error';
    redirect('applications.php'); // إعادة التوجيه إلى صفحة طلبات القروض
}

$conn->begin_transaction(); // بدء المعاملة لضمان سلامة البيانات

try {
    // 1. جلب حالة القرض الحالية وتفاصيله الضرورية وقفل الصف
    $stmt_check = $conn->prepare("SELECT status, account_id, loan_amount FROM loans WHERE loan_id = ? FOR UPDATE");
    $stmt_check->bind_param("i", $loan_id);
    $stmt_check->execute();
    $loan_info = $stmt_check->get_result()->fetch_assoc();
    $stmt_check->close();

    if (!$loan_info) {
        throw new Exception("القرض المحدد غير موجود.");
    }
    if ($loan_info['status'] !== 'pending') {
        throw new Exception("لا يمكن الموافقة على القرض؛ حالته ليست 'معلقة'.");
    }

    $account_id_to_deposit = $loan_info['account_id'];
    $loan_amount_to_deposit = $loan_info['loan_amount'];
    
    // 2. تحديث حالة القرض إلى 'approved'
    $new_status = 'approved';
    $stmt_update_loan = $conn->prepare("UPDATE loans SET status = ?, approved_by = ? WHERE loan_id = ?");
    $stmt_update_loan->bind_param("sii", $new_status, $processed_by, $loan_id);
    if (!$stmt_update_loan->execute()) {
        throw new Exception("فشل تحديث حالة القرض إلى موافق عليه: " . $stmt_update_loan->error);
    }
    $stmt_update_loan->close();

    // 3. إضافة مبلغ القرض إلى رصيد حساب العميل
    $stmt_get_account_balance = $conn->prepare("SELECT balance FROM accounts WHERE account_id = ? FOR UPDATE");
    $stmt_get_account_balance->bind_param("i", $account_id_to_deposit);
    $stmt_get_account_balance->execute();
    $account_row = $stmt_get_account_balance->get_result()->fetch_assoc();
    $stmt_get_account_balance->close();

    if (!$account_row) {
        throw new Exception("الحساب المرتبط بالقرض غير موجود أو غير نشط.");
    }

    $new_account_balance = $account_row['balance'] + $loan_amount_to_deposit;
    $stmt_update_account_balance = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
    $stmt_update_account_balance->bind_param("di", $new_account_balance, $account_id_to_deposit);
    if (!$stmt_update_account_balance->execute()) {
        throw new Exception("فشل تحديث رصيد حساب العميل بعد الموافقة على القرض: " . $stmt_update_account_balance->error);
    }
    $stmt_update_account_balance->close();

    // 4. تسجيل معاملة صرف القرض في جدول المعاملات
    $transaction_type = 'deposit'; // أو 'loan_disbursement' إذا كان موجودًا في ENUM
    $description = 'صرف مبلغ القرض رقم ' . $loan_id;
    $stmt_insert_transaction = $conn->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, processed_by) VALUES (?, ?, ?, ?, ?)");
    $stmt_insert_transaction->bind_param("isdsi", $account_id_to_deposit, $transaction_type, $loan_amount_to_deposit, $description, $processed_by);
    if (!$stmt_insert_transaction->execute()) {
        throw new Exception("فشل تسجيل معاملة صرف القرض: " . $stmt_insert_transaction->error);
    }
    $stmt_insert_transaction->close();

    // 5. تسجيل إجراء في سجل التدقيق
    $stmt_audit = $conn->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
    $action_desc = "الموافقة على طلب القرض";
    $module = "Loans";
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
    $stmt_audit->bind_param("issis", $processed_by, $action_desc, $module, $loan_id, $ip_address);
    $stmt_audit->execute();
    $stmt_audit->close();

    $conn->commit(); // تأكيد جميع التغييرات
    $_SESSION['feedback_message'] = 'تمت الموافقة على القرض بنجاح وتم إيداع المبلغ في حساب العميل.';
    $_SESSION['feedback_type'] = 'success';

} catch (Exception $e) {
    $conn->rollback(); // التراجع عن جميع التغييرات في حالة حدوث أي خطأ
    $_SESSION['feedback_message'] = 'خطأ في معالجة الموافقة على القرض: ' . $e->getMessage();
    $_SESSION['feedback_type'] = 'error';
}

// إعادة التوجيه دائمًا إلى صفحة طلبات القروض بعد المعالجة
redirect('applications.php');
?>