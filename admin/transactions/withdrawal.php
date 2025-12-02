<?php
// admin/transactions/withdrawal.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff'); // يمكن للموظف والمسؤول إجراء عمليات السحب

$feedback_message = '';
$feedback_type = '';
$accounts = [];

// جلب جميع الحسابات النشطة لكي يختار منها المستخدم
if (isset($conn)) {
    $sql_accounts = "SELECT a.account_id, a.account_number, a.balance, a.currency, c.first_name, c.last_name, at.type_name 
                     FROM accounts a 
                     JOIN customers c ON a.customer_id = c.customer_id 
                     JOIN account_types at ON a.account_type_id = at.type_id
                     WHERE a.status = 'active' ORDER BY c.first_name, a.account_number ASC";
    $result_accounts = $conn->query($sql_accounts);
    if ($result_accounts) {
        $accounts = $result_accounts->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات الحسابات: " . $conn->error;
        $feedback_type = "error";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $account_id = trim($_POST['account_id'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $description = trim($_POST['description'] ?? 'سحب نقدي');
    $processed_by = $_SESSION['user_id'];

    if (empty($account_id) || !is_numeric($amount) || $amount <= 0) {
        $feedback_message = 'الرجاء اختيار حساب وإدخال مبلغ سحب صحيح.';
        $feedback_type = 'error';
    } else {
        $conn->begin_transaction(); // بدء المعاملة

        try {
            // 1. جلب الرصيد الحالي للحساب
            $stmt_get_balance = $conn->prepare("SELECT balance FROM accounts WHERE account_id = ? FOR UPDATE");
            $stmt_get_balance->bind_param("i", $account_id);
            $stmt_get_balance->execute();
            $result_balance = $stmt_get_balance->get_result();
            $current_account = $result_balance->fetch_assoc();
            $stmt_get_balance->close();

            if (!$current_account) {
                throw new Exception("الحساب المحدد غير موجود.");
            }

            // 2. التحقق من كفاية الرصيد
            if ($current_account['balance'] < $amount) {
                throw new Exception("الرصيد الحالي غير كافٍ لإجراء عملية السحب.");
            }

            // 3. تحديث رصيد الحساب
            $new_balance = $current_account['balance'] - $amount;
            $stmt_update_balance = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
            $stmt_update_balance->bind_param("di", $new_balance, $account_id);
            if (!$stmt_update_balance->execute()) {
                throw new Exception("فشل تحديث رصيد الحساب: " . $stmt_update_balance->error);
            }
            $stmt_update_balance->close();

            // 4. تسجيل المعاملة
            $transaction_type = 'withdrawal';
            $stmt_insert_transaction = $conn->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, processed_by) VALUES (?, ?, ?, ?, ?)");
            $stmt_insert_transaction->bind_param("isdsi", $account_id, $transaction_type, $amount, $description, $processed_by);
            if (!$stmt_insert_transaction->execute()) {
                throw new Exception("فشل تسجيل المعاملة: " . $stmt_insert_transaction->error);
            }
            $stmt_insert_transaction->close();

            $conn->commit(); // تأكيد المعاملة
            $feedback_message = 'تم السحب بنجاح! الرصيد الجديد: ' . number_format($new_balance, 2) . ' LYD';
            $feedback_type = 'success';
            $_POST = []; // مسح حقول النموذج
        } catch (Exception $e) {
            $conn->rollback(); // التراجع عن المعاملة في حالة حدوث خطأ
            $feedback_message = 'خطأ في عملية السحب: ' . $e->getMessage();
            $feedback_type = 'error';
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إجراء عملية سحب</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="withdrawal.php" method="POST" class="space-y-4">
        <div>
            <label for="account_id" class="block text-gray-700 text-sm font-bold mb-2">اختر حساب العميل:</label>
            <select id="account_id" name="account_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">-- اختر حساب --</option>
                <?php foreach ($accounts as $account): ?>
                    <option value="<?= $account['account_id'] ?>" 
                            data-balance="<?= $account['balance'] ?>"
                            data-currency="<?= $account['currency'] ?>"
                            <?= (($_POST['account_id'] ?? '') == $account['account_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name'] . ' - ' . $account['account_number'] . ' (' . $account['type_name'] . ') - الرصيد: ' . number_format($account['balance'], 2) . ' ' . $account['currency']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="selectedAccountInfo" class="bg-gray-50 p-3 rounded-lg text-sm text-gray-700 hidden">
            <p><strong>العميل:</strong> <span id="infoCustomerName"></span></p>
            <p><strong>رقم الحساب:</strong> <span id="infoAccountNumber"></span></p>
            <p><strong>نوع الحساب:</strong> <span id="infoAccountType"></span></p>
            <p><strong>الرصيد الحالي:</strong> <span id="infoCurrentBalance" class="font-bold"></span></p>
        </div>

        <div>
            <label for="amount" class="block text-gray-700 text-sm font-bold mb-2">المبلغ (LYD):</label>
            <input type="number" step="0.01" id="amount" name="amount" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" required min="0.01">
        </div>
        <div>
            <label for="description" class="block text-gray-700 text-sm font-bold mb-2">الوصف (اختياري):</label>
            <textarea id="description" name="description" rows="3" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500"><?= htmlspecialchars($_POST['description'] ?? 'سحب نقدي') ?></textarea>
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-red-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-red-700 transition duration-300">
                سحب المبلغ
            </button>
            <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                إلغاء
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const accountSelect = document.getElementById('account_id');
    const selectedAccountInfoDiv = document.getElementById('selectedAccountInfo');
    const infoCustomerName = document.getElementById('infoCustomerName');
    const infoAccountNumber = document.getElementById('infoAccountNumber');
    const infoAccountType = document.getElementById('infoAccountType');
    const infoCurrentBalance = document.getElementById('infoCurrentBalance');

    accountSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const customerName = selectedOption.textContent.split(' - ')[0];
            const accountNumber = selectedOption.textContent.split(' - ')[1].split(' ')[0];
            const accountType = selectedOption.textContent.split(' - ')[2].split(')')[0];
            const currentBalance = selectedOption.dataset.balance;
            const currency = selectedOption.dataset.currency;

            infoCustomerName.textContent = customerName;
            infoAccountNumber.textContent = accountNumber;
            infoAccountType.textContent = accountType;
            infoCurrentBalance.textContent = `${parseFloat(currentBalance).toLocaleString()} ${currency}`;
            selectedAccountInfoDiv.classList.remove('hidden');
        } else {
            selectedAccountInfoDiv.classList.add('hidden');
        }
    });

    // لضمان عرض معلومات الحساب عند تحميل الصفحة إذا كان هناك اختيار مسبق
    if (accountSelect.value) {
        accountSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>