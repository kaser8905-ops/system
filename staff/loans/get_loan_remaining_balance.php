<?php
// staff/loans/get_loan_remaining_balance.php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/auth.php';

header('Content-Type: application/json');
require_role('staff'); // تأكد من أن الموظف لديه صلاحية الوصول

$loan_id = $_GET['loan_id'] ?? null;

$response = ['success' => false, 'message' => '', 'remaining_balance' => 0];

if (!$loan_id || !filter_var($loan_id, FILTER_VALIDATE_INT)) {
    $response['message'] = 'معرف القرض غير صالح.';
} else {
    if (isset($conn)) {
        // جلب إجمالي مبلغ القرض وإجمالي المدفوعات حتى الآن
        $stmt = $conn->prepare("SELECT l.loan_amount, SUM(lp.amount_paid) AS total_paid
                                FROM loans l
                                LEFT JOIN loan_payments lp ON l.loan_id = lp.loan_id
                                WHERE l.loan_id = ?
                                GROUP BY l.loan_id");
        $stmt->bind_param("i", $loan_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $loan_data = $result->fetch_assoc();
        $stmt->close();

        if ($loan_data) {
            $total_paid = $loan_data['total_paid'] ?? 0;
            $remaining_balance = $loan_data['loan_amount'] - $total_paid;
            
            $response['success'] = true;
            $response['remaining_balance'] = $remaining_balance;
        } else {
            $response['message'] = 'القرض غير موجود.';
        }
    } else {
        $response['message'] = 'خطأ في الاتصال بقاعدة البيانات.';
    }
}

echo json_encode($response);
?>