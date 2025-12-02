<?php
// staff/loans/payments.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff');

$feedback_message = '';
$feedback_type = '';
$active_loans = [];

// جلب القروض النشطة التي لم تكتمل بعد
if (isset($conn)) {
    $sql_loans = "SELECT l.loan_id, l.loan_amount, l.monthly_payment, l.term_months, l.start_date, l.status,
                         c.first_name, c.last_name, a.account_number
                  FROM loans l
                  JOIN customers c ON l.customer_id = c.customer_id
                  JOIN accounts a ON l.account_id = a.account_id
                  WHERE l.status = 'approved' AND l.loan_id NOT IN (SELECT DISTINCT loan_id FROM loan_payments WHERE remaining_balance <= 0)
                  ORDER BY c.first_name, l.start_date DESC";
    $result_loans = $conn->query($sql_loans);
    if ($result_loans) {
        $active_loans = $result_loans->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات القروض: " . $conn->error;
        $feedback_type = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $loan_id = trim($_POST['loan_id'] ?? '');
    $amount_paid = trim($_POST['amount_paid'] ?? '');
    $processed_by = $_SESSION['user_id'];

    if (empty($loan_id) || !is_numeric($amount_paid) || $amount_paid <= 0) {
        $feedback_message = 'الرجاء اختيار قرض وإدخال مبلغ دفع صحيح.';
        $feedback_type = 'error';
    } else {
        $conn->begin_transaction();

        try {
            // 1. جلب تفاصيل القرض والرصيد المتبقي (أو إجمالي مبلغ القرض إذا كانت هذه أول دفعة)
            $stmt_loan_info = $conn->prepare("SELECT l.loan_amount, l.monthly_payment, l.interest_rate, l.account_id,
                                                     (SELECT SUM(amount_paid) FROM loan_payments WHERE loan_id = ?) as total_paid_so_far
                                              FROM loans l WHERE l.loan_id = ? FOR UPDATE");
            $stmt_loan_info->bind_param("ii", $loan_id, $loan_id);
            $stmt_loan_info->execute();
            $loan_details = $stmt_loan_info->get_result()->fetch_assoc();
            $stmt_loan_info->close();

            if (!$loan_details) {
                throw new Exception("القرض المحدد غير موجود أو غير نشط.");
            }

            $current_remaining_balance = $loan_details['loan_amount'] - ($loan_details['total_paid_so_far'] ?? 0);
            if ($amount_paid > $current_remaining_balance) {
                throw new Exception("المبلغ المدفوع أكبر من الرصيد المتبقي للقرض.");
            }

            // حساب جزء الأصل والفائدة المدفوعة (تبسيط، قد يحتاج لمنطق أكثر تعقيداً للقروض الحقيقية)
            $annual_interest_rate = $loan_details['interest_rate'] / 100;
            $monthly_interest_rate = $annual_interest_rate / 12;

            // إذا كانت هذه أول دفعة أو لم يتم حساب الفائدة بدقة سابقاً
            // يمكن تبسيطها هنا بافتراض أن جزء من الدفعة يذهب للفائدة والباقي للأصل
            $interest_for_period = $current_remaining_balance * $monthly_interest_rate;
            $principal_paid = $amount_paid - $interest_for_period;
            if ($principal_paid < 0) { // لو الفائدة أكبر من المبلغ المدفوع (دفعة جزئية صغيرة جداً)
                $principal_paid = 0;
                $interest_paid = $amount_paid;
            } else {
                $interest_paid = $interest_for_period;
            }

            $new_remaining_balance = $current_remaining_balance - $amount_paid;

            // 2. تسجيل الدفعة
            $stmt_insert_payment = $conn->prepare("INSERT INTO loan_payments (loan_id, payment_date, amount_paid, principal_paid, interest_paid, remaining_balance) VALUES (?, NOW(), ?, ?, ?, ?)");
            $stmt_insert_payment->bind_param("idddd", $loan_id, $amount_paid, $principal_paid, $interest_paid, $new_remaining_balance);
            if (!$stmt_insert_payment->execute()) {
                throw new Exception("فشل تسجيل دفعة القرض: " . $stmt_insert_payment->error);
            }
            $stmt_insert_payment->close();

            // 3. تحديث حالة القرض إذا تم إكماله
            if ($new_remaining_balance <= 0) {
                $stmt_update_loan_status = $conn->prepare("UPDATE loans SET status = 'completed' WHERE loan_id = ?");
                $stmt_update_loan_status->bind_param("i", $loan_id);
                if (!$stmt_update_loan_status->execute()) {
                    throw new Exception("فشل تحديث حالة القرض إلى مكتمل.");
                }
                $stmt_update_loan_status->close();
            }

            // 4. تسجيل معاملة سحب من حساب العميل (بافتراض أن الدفع يتم من حساب العميل)
            // ستحتاج إلى معرفة حساب العميل المرتبط بالقرض
            $account_id_for_loan = $loan_details['account_id'];
            $stmt_get_account_balance = $conn->prepare("SELECT balance FROM accounts WHERE account_id = ? FOR UPDATE");
            $stmt_get_account_balance->bind_param("i", $account_id_for_loan);
            $stmt_get_account_balance->execute();
            $account_balance_row = $stmt_get_account_balance->get_result()->fetch_assoc();
            $stmt_get_account_balance->close();

            if (!$account_balance_row || $account_balance_row['balance'] < $amount_paid) {
                throw new Exception("رصيد حساب العميل غير كافٍ لدفع القسط.");
            }

            $new_account_balance = $account_balance_row['balance'] - $amount_paid;
            $stmt_update_account_balance = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
            $stmt_update_account_balance->bind_param("di", $new_account_balance, $account_id_for_loan);
            if (!$stmt_update_account_balance->execute()) {
                throw new Exception("فشل تحديث رصيد حساب العميل بعد دفعة القرض.");
            }
            $stmt_update_account_balance->close();

            $transaction_type_payment = 'loan_payment';
            $description_payment = 'دفعة قسط القرض رقم ' . $loan_id;
            $stmt_insert_transaction = $conn->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, processed_by) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert_transaction->bind_param("isdsi", $account_id_for_loan, $transaction_type_payment, $amount_paid, $description_payment, $processed_by);
            if (!$stmt_insert_transaction->execute()) {
                throw new Exception("فشل تسجيل معاملة دفعة القرض.");
            }
            $stmt_insert_transaction->close();


            $conn->commit();
            $feedback_message = 'تم تسجيل دفعة القرض بنجاح! الرصيد المتبقي: ' . number_format($new_remaining_balance, 2) . ' LYD';
            $feedback_type = 'success';
            $_POST = []; // مسح حقول النموذج
        } catch (Exception $e) {
            $conn->rollback();
            $feedback_message = 'خطأ في تسجيل دفعة القرض: ' . $e->getMessage();
            $feedback_type = 'error';
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تسجيل دفعة قروض</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="payments.php" method="POST" class="space-y-4">
        <div>
            <label for="loan_id" class="block text-gray-700 text-sm font-bold mb-2">اختر القرض:</label>
            <select id="loan_id" name="loan_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">-- اختر قرض --</option>
                <?php foreach ($active_loans as $loan): ?>
                    <option value="<?= $loan['loan_id'] ?>" 
                            data-monthly-payment="<?= $loan['monthly_payment'] ?>"
                            data-loan-amount="<?= $loan['loan_amount'] ?>"
                            <?= (($_POST['loan_id'] ?? '') == $loan['loan_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($loan['first_name'] . ' ' . $loan['last_name'] . ' - حساب: ' . $loan['account_number'] . ' - مبلغ القرض: ' . number_format($loan['loan_amount'], 2) . ' LYD') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="selectedLoanInfo" class="bg-gray-50 p-3 rounded-lg text-sm text-gray-700 hidden">
            <p><strong>العميل:</strong> <span id="infoLoanCustomerName"></span></p>
            <p><strong>رقم الحساب:</strong> <span id="infoLoanAccountNumber"></span></p>
            <p><strong>مبلغ القرض:</strong> <span id="infoLoanAmount" class="font-bold"></span></p>
            <p><strong>القسط الشهري المتوقع:</strong> <span id="infoMonthlyPayment" class="font-bold text-green-600"></span></p>
            <p><strong>الرصيد المتبقي (تقريبي):</strong> <span id="infoRemainingBalance" class="font-bold text-red-600"></span></p>
        </div>

        <div>
            <label for="amount_paid" class="block text-gray-700 text-sm font-bold mb-2">المبلغ المدفوع (LYD):</label>
            <input type="number" step="0.01" id="amount_paid" name="amount_paid" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['amount_paid'] ?? '') ?>" required min="0.01">
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                تسجيل الدفعة
            </button>
            <a href="../loans/list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                إلغاء
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const loanSelect = document.getElementById('loan_id');
    const selectedLoanInfoDiv = document.getElementById('selectedLoanInfo');
    const infoLoanCustomerName = document.getElementById('infoLoanCustomerName');
    const infoLoanAccountNumber = document.getElementById('infoLoanAccountNumber');
    const infoLoanAmount = document.getElementById('infoLoanAmount');
    const infoMonthlyPayment = document.getElementById('infoMonthlyPayment');
    const infoRemainingBalance = document.getElementById('infoRemainingBalance');

    loanSelect.addEventListener('change', async function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const loanId = selectedOption.value;
            const monthlyPayment = selectedOption.dataset.monthlyPayment;
            const loanAmount = selectedOption.dataset.loanAmount;

            // جلب الرصيد المتبقي فعليًا من الخادم
            try {
                const response = await fetch(`get_loan_remaining_balance.php?loan_id=${loanId}`);
                const data = await response.json();
                
                if (data.success) {
                    infoLoanCustomerName.textContent = selectedOption.textContent.split(' - ')[0];
                    infoLoanAccountNumber.textContent = selectedOption.textContent.split(' - حساب: ')[1].split(' - ')[0];
                    infoLoanAmount.textContent = `${parseFloat(loanAmount).toLocaleString()} LYD`;
                    infoMonthlyPayment.textContent = `${parseFloat(monthlyPayment).toLocaleString()} LYD`;
                    infoRemainingBalance.textContent = `${parseFloat(data.remaining_balance).toLocaleString()} LYD`;
                    selectedLoanInfoDiv.classList.remove('hidden');
                } else {
                    selectedLoanInfoDiv.classList.add('hidden');
                    alert('خطأ في جلب الرصيد المتبقي للقرض: ' + data.message);
                }
            } catch (error) {
                console.error('Error fetching loan remaining balance:', error);
                selectedLoanInfoDiv.classList.add('hidden');
                alert('حدث خطأ أثناء جلب بيانات القرض.');
            }
        } else {
            selectedLoanInfoDiv.classList.add('hidden');
        }
    });

    if (loanSelect.value) {
        loanSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>