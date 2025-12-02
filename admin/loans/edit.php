<?php
// admin/loans/edit.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$loan_id = $_GET['id'] ?? null;
$loan_data = null;
$feedback_message = '';
$feedback_type = '';
$customers = []; // لقائمة العملاء إذا كنت تريد تغيير العميل (عادة لا يتم)
$accounts = [];   // لقائمة الحسابات إذا كنت تريد تغيير الحساب (عادة لا يتم)

// جلب قائمة العملاء والحسابات (إذا لزم الأمر، عادة ما تكون القروض مرتبطة بعميل وحساب ثابت)
if (isset($conn)) {
    $sql_customers = "SELECT customer_id, first_name, last_name FROM customers ORDER BY first_name ASC";
    $result_customers = $conn->query($sql_customers);
    if ($result_customers) {
        $customers = $result_customers->fetch_all(MYSQLI_ASSOC);
    }

    $sql_accounts = "SELECT account_id, account_number, c.first_name, c.last_name 
                     FROM accounts a JOIN customers c ON a.customer_id = c.customer_id ORDER BY c.first_name, a.account_number ASC";
    $result_accounts = $conn->query($sql_accounts);
    if ($result_accounts) {
        $accounts = $result_accounts->fetch_all(MYSQLI_ASSOC);
    }
}

if (!$loan_id || !filter_var($loan_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف القرض غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب بيانات القرض الحالية
    $stmt = $conn->prepare("SELECT l.*, c.first_name, c.last_name, a.account_number 
                            FROM loans l 
                            JOIN customers c ON l.customer_id = c.customer_id 
                            JOIN accounts a ON l.account_id = a.account_id 
                            WHERE l.loan_id = ?");
    $stmt->bind_param("i", $loan_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $loan_data = $result->fetch_assoc();
    $stmt->close();

    if (!$loan_data) {
        $feedback_message = 'القرض غير موجود.';
        $feedback_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $loan_data) {
    // هذه الحقول يجب أن تُعدّل بعناية فائقة، خاصةً مبلغ القرض الأصلي والفوائد.
    // عادة، يتم تعديل مبلغ القرض المتبقي من خلال الدفعات، وليس تعديل مباشر للمبلغ الأصلي.
    // لكن المسؤول قد يحتاج لتعديل بعض الخصائص الإدارية أو حالة القرض.
    $loan_amount = trim($_POST['loan_amount'] ?? $loan_data['loan_amount']);
    $interest_rate = trim($_POST['interest_rate'] ?? $loan_data['interest_rate']);
    $term_months = trim($_POST['term_months'] ?? $loan_data['term_months']);
    $monthly_payment = trim($_POST['monthly_payment'] ?? $loan_data['monthly_payment']); // يمكن إعادة حسابها
    $start_date = trim($_POST['start_date'] ?? $loan_data['start_date']);
    $status = trim($_POST['status'] ?? $loan_data['status']);

    if (!is_numeric($loan_amount) || $loan_amount <= 0 || !is_numeric($interest_rate) || $interest_rate < 0 || !is_numeric($term_months) || $term_months <= 0 || empty($start_date) || empty($status)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة بشكل صحيح.';
        $feedback_type = 'error';
    } else {
        // حساب تاريخ الانتهاء بناءً على تاريخ البدء والمدة
        $end_date_obj = new DateTime($start_date);
        $end_date_obj->modify('+' . $term_months . ' months');
        $end_date = $end_date_obj->format('Y-m-d');

        // إعادة حساب القسط الشهري إذا تغيرت المعلمات (اختياري، يمكن أن يظل يدوياً)
        // إذا كنت تعيد حسابها هنا، تأكد أنك تستخدم نفس المنطق في الحاسبة
        $annual_interest_rate_calc = $interest_rate / 100;
        $monthly_interest_rate_calc = $annual_interest_rate_calc / 12;
        if ($monthly_interest_rate_calc === 0) {
            $calculated_monthly_payment = $loan_amount / $term_months;
        } else {
            $calculated_monthly_payment = $loan_amount * ($monthly_interest_rate_calc * pow(1 + $monthly_interest_rate_calc, $term_months)) / (pow(1 + $monthly_interest_rate_calc, $term_months) - 1);
        }
        $monthly_payment = $calculated_monthly_payment; // استخدام القيمة المحسوبة

        $stmt = $conn->prepare("UPDATE loans SET loan_amount = ?, interest_rate = ?, term_months = ?, monthly_payment = ?, start_date = ?, end_date = ?, status = ? WHERE loan_id = ?");
        $stmt->bind_param("ddidsdsi", $loan_amount, $interest_rate, $term_months, $monthly_payment, $start_date, $end_date, $status, $loan_id);

        if ($stmt->execute()) {
            $feedback_message = 'تم تحديث بيانات القرض بنجاح!';
            $feedback_type = 'success';
            // تحديث البيانات لعرضها في النموذج
            $loan_data['loan_amount'] = $loan_amount;
            $loan_data['interest_rate'] = $interest_rate;
            $loan_data['term_months'] = $term_months;
            $loan_data['monthly_payment'] = $monthly_payment;
            $loan_data['start_date'] = $start_date;
            $loan_data['end_date'] = $end_date;
            $loan_data['status'] = $status;
        } else {
            $feedback_message = 'حدث خطأ أثناء تحديث القرض: ' . $stmt->error;
            $feedback_type = 'error';
        }
        $stmt->close();
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تعديل القرض: رقم <?= htmlspecialchars($loan_data['loan_id'] ?? 'N/A') ?></h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($loan_data): ?>
        <form action="edit.php?id=<?= $loan_data['loan_id'] ?>" method="POST" class="space-y-4">
            <div>
                <label for="customer_name" class="block text-gray-700 text-sm font-bold mb-2">العميل:</label>
                <input type="text" id="customer_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100 cursor-not-allowed" value="<?= htmlspecialchars($loan_data['first_name'] . ' ' . $loan_data['last_name']) ?>" readonly disabled>
            </div>
            <div>
                <label for="account_number" class="block text-gray-700 text-sm font-bold mb-2">رقم الحساب المرتبط:</label>
                <input type="text" id="account_number" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100 cursor-not-allowed" value="<?= htmlspecialchars($loan_data['account_number']) ?>" readonly disabled>
            </div>
            <div>
                <label for="loan_amount" class="block text-gray-700 text-sm font-bold mb-2">مبلغ القرض:</label>
                <input type="number" step="0.01" id="loan_amount" name="loan_amount" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($loan_data['loan_amount']) ?>" required min="0.01">
            </div>
            <div>
                <label for="interest_rate" class="block text-gray-700 text-sm font-bold mb-2">نسبة الفائدة (%):</label>
                <input type="number" step="0.01" id="interest_rate" name="interest_rate" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($loan_data['interest_rate']) ?>" required min="0">
            </div>
            <div>
                <label for="term_months" class="block text-gray-700 text-sm font-bold mb-2">مدة السداد (شهور):</label>
                <input type="number" id="term_months" name="term_months" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($loan_data['term_months']) ?>" required min="1">
            </div>
            <div>
                <label for="monthly_payment_display" class="block text-gray-700 text-sm font-bold mb-2">القسط الشهري المحسوب:</label>
                <input type="text" id="monthly_payment_display" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100 cursor-not-allowed" value="<?= number_format($loan_data['monthly_payment'], 2) ?> LYD" readonly disabled>
                <input type="hidden" name="monthly_payment" value="<?= htmlspecialchars($loan_data['monthly_payment']) ?>"> </div>
            <div>
                <label for="start_date" class="block text-gray-700 text-sm font-bold mb-2">تاريخ البدء:</label>
                <input type="date" id="start_date" name="start_date" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($loan_data['start_date']) ?>" required>
            </div>
            <div>
                <label for="end_date_display" class="block text-gray-700 text-sm font-bold mb-2">تاريخ الانتهاء المحسوب:</label>
                <input type="text" id="end_date_display" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100 cursor-not-allowed" value="<?= format_date($loan_data['end_date']) ?>" readonly disabled>
            </div>
            <div>
                <label for="status" class="block text-gray-700 text-sm font-bold mb-2">الحالة:</label>
                <select id="status" name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    <option value="pending" <?= ($loan_data['status'] === 'pending') ? 'selected' : '' ?>>معلق</option>
                    <option value="approved" <?= ($loan_data['status'] === 'approved') ? 'selected' : '' ?>>موافق عليه</option>
                    <option value="rejected" <?= ($loan_data['status'] === 'rejected') ? 'selected' : '' ?>>مرفوض</option>
                    <option value="completed" <?= ($loan_data['status'] === 'completed') ? 'selected' : '' ?>>مكتمل</option>
                </select>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                    تحديث القرض
                </button>
                <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                    إلغاء
                </a>
            </div>
        </form>
    <?php elseif (!$feedback_message): ?>
        <p class="text-center text-gray-500">جاري تحميل بيانات القرض...</p>
    <?php endif; ?>
</div>

<script>
// وظيفة إعادة حساب القسط الشهري وتاريخ الانتهاء في جانب العميل
document.addEventListener('DOMContentLoaded', function() {
    const loanAmountInput = document.getElementById('loan_amount');
    const interestRateInput = document.getElementById('interest_rate');
    const termMonthsInput = document.getElementById('term_months');
    const startDateInput = document.getElementById('start_date');
    const monthlyPaymentDisplay = document.getElementById('monthly_payment_display');
    const hiddenMonthlyPaymentInput = document.querySelector('input[name="monthly_payment"]');
    const endDateDisplay = document.getElementById('end_date_display');

    function calculateLoanDetails() {
        const loanAmount = parseFloat(loanAmountInput.value);
        const interestRate = parseFloat(interestRateInput.value);
        const termMonths = parseInt(termMonthsInput.value);
        const startDate = startDateInput.value;

        if (isNaN(loanAmount) || isNaN(interestRate) || isNaN(termMonths) || termMonths <= 0 || !startDate) {
            monthlyPaymentDisplay.value = 'الرجاء إدخال قيم صحيحة';
            hiddenMonthlyPaymentInput.value = '';
            endDateDisplay.value = '';
            return;
        }

        const annualInterestRate = interestRate / 100;
        const monthlyInterestRate = annualInterestRate / 12;

        let monthlyPayment;
        if (monthlyInterestRate === 0) {
            monthlyPayment = loanAmount / termMonths;
        } else {
            monthlyPayment = loanAmount * (monthlyInterestRate * Math.pow(1 + monthlyInterestRate, termMonths)) / (Math.pow(1 + monthlyInterestRate, termMonths) - 1);
        }

        monthlyPaymentDisplay.value = monthlyPayment.toLocaleString('ar-EG', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' LYD';
        hiddenMonthlyPaymentInput.value = monthlyPayment.toFixed(2); // لإرسالها بدقة

        // حساب تاريخ الانتهاء
        try {
            const start = new Date(startDate);
            start.setMonth(start.getMonth() + termMonths);
            endDateDisplay.value = start.toLocaleDateString('en-CA'); // YYYY-MM-DD format
        } catch (e) {
            endDateDisplay.value = 'تاريخ غير صالح';
        }
    }

    loanAmountInput.addEventListener('input', calculateLoanDetails);
    interestRateInput.addEventListener('input', calculateLoanDetails);
    termMonthsInput.addEventListener('input', calculateLoanDetails);
    startDateInput.addEventListener('change', calculateLoanDetails); // Use change for date input

    calculateLoanDetails(); // Initial calculation on page load
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';

// هذه الوظائف يمكن تضمينها في functions.php لتجنب التكرار

?>