<?php
// admin/transactions/transfer.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff'); // يمكن للموظف والمسؤول إجراء عمليات التحويل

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
    $from_account_id = trim($_POST['from_account_id'] ?? '');
    $to_account_id = trim($_POST['to_account_id'] ?? '');
    $amount = trim($_POST['amount'] ?? '');
    $description = trim($_POST['description'] ?? 'تحويل مالي');
    $processed_by = $_SESSION['user_id'];

    if (empty($from_account_id) || empty($to_account_id) || !is_numeric($amount) || $amount <= 0) {
        $feedback_message = 'الرجاء اختيار الحسابات وإدخال مبلغ تحويل صحيح.';
        $feedback_type = 'error';
    } elseif ($from_account_id === $to_account_id) {
        $feedback_message = 'لا يمكن التحويل إلى نفس الحساب.';
        $feedback_type = 'error';
    } else {
        $conn->begin_transaction(); // بدء المعاملة

        try {
            // 1. جلب رصيد الحساب المُرسِل وقفل الصف
            $stmt_from = $conn->prepare("SELECT balance FROM accounts WHERE account_id = ? FOR UPDATE");
            $stmt_from->bind_param("i", $from_account_id);
            $stmt_from->execute();
            $result_from = $stmt_from->get_result();
            $from_account = $result_from->fetch_assoc();
            $stmt_from->close();

            if (!$from_account) {
                throw new Exception("الحساب المُرسِل غير موجود.");
            }

            // 2. التحقق من كفاية الرصيد في الحساب المُرسِل
            if ($from_account['balance'] < $amount) {
                throw new Exception("الرصيد في الحساب المُرسِل غير كافٍ لإجراء التحويل.");
            }

            // 3. جلب رصيد الحساب المُستقبِل وقفل الصف
            $stmt_to = $conn->prepare("SELECT balance FROM accounts WHERE account_id = ? FOR UPDATE");
            $stmt_to->bind_param("i", $to_account_id);
            $stmt_to->execute();
            $result_to = $stmt_to->get_result();
            $to_account = $result_to->fetch_assoc();
            $stmt_to->close();

            if (!$to_account) {
                throw new Exception("الحساب المُستقبِل غير موجود.");
            }

            // 4. تحديث رصيد الحساب المُرسِل
            $new_balance_from = $from_account['balance'] - $amount;
            $stmt_update_from = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
            $stmt_update_from->bind_param("di", $new_balance_from, $from_account_id);
            if (!$stmt_update_from->execute()) {
                throw new Exception("فشل تحديث رصيد الحساب المُرسِل: " . $stmt_update_from->error);
            }
            $stmt_update_from->close();

            // 5. تحديث رصيد الحساب المُستقبِل
            $new_balance_to = $to_account['balance'] + $amount;
            $stmt_update_to = $conn->prepare("UPDATE accounts SET balance = ? WHERE account_id = ?");
            $stmt_update_to->bind_param("di", $new_balance_to, $to_account_id);
            if (!$stmt_update_to->execute()) {
                throw new Exception("فشل تحديث رصيد الحساب المُستقبِل: " . $stmt_update_to->error);
            }
            $stmt_update_to->close();

            // 6. تسجيل معاملة السحب للحساب المُرسِل
            $transaction_type_out = 'transfer_out';
            $reference_number_out = 'TRF' . uniqid() . '_' . $from_account_id; // رقم مرجعي فريد
            $stmt_insert_out = $conn->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, reference_number, related_account_id, processed_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt_insert_out->bind_param("isdsiii", $from_account_id, $transaction_type_out, $amount, $description, $reference_number_out, $to_account_id, $processed_by);
            if (!$stmt_insert_out->execute()) {
                throw new Exception("فشل تسجيل معاملة الصادر: " . $stmt_insert_out->error);
            }
            $stmt_insert_out->close();

            // 7. تسجيل معاملة الإيداع للحساب المُستقبِل
            $transaction_type_in = 'transfer_in';
            $reference_number_in = 'TRF' . uniqid() . '_' . $to_account_id; // رقم مرجعي فريد
            $stmt_insert_in = $conn->prepare("INSERT INTO transactions (account_id, transaction_type, amount, description, reference_number, related_account_id, processed_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt_insert_in->bind_param("isdsiii", $to_account_id, $transaction_type_in, $amount, $description, $reference_number_in, $from_account_id, $processed_by);
            if (!$stmt_insert_in->execute()) {
                throw new Exception("فشل تسجيل معاملة الوارد: " . $stmt_insert_in->error);
            }
            $stmt_insert_in->close();

            $conn->commit(); // تأكيد المعاملة
            $feedback_message = 'تم التحويل بنجاح! الرصيد الجديد للحساب المُرسِل: ' . number_format($new_balance_from, 2) . ' LYD. الرصيد الجديد للحساب المُستقبِل: ' . number_format($new_balance_to, 2) . ' LYD.';
            $feedback_type = 'success';
            $_POST = []; // مسح حقول النموذج
        } catch (Exception $e) {
            $conn->rollback(); // التراجع عن المعاملة في حالة حدوث خطأ
            $feedback_message = 'خطأ في عملية التحويل: ' . $e->getMessage();
            $feedback_type = 'error';
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إجراء عملية تحويل مالي</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="transfer.php" method="POST" class="space-y-4">
        <div>
            <label for="from_account_id" class="block text-gray-700 text-sm font-bold mb-2">الحساب المُرسِل:</label>
            <select id="from_account_id" name="from_account_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">-- اختر حساب --</option>
                <?php foreach ($accounts as $account): ?>
                    <option value="<?= $account['account_id'] ?>" 
                            data-balance="<?= $account['balance'] ?>"
                            data-currency="<?= $account['currency'] ?>"
                            data-customer="<?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name']) ?>"
                            data-account-number="<?= htmlspecialchars($account['account_number']) ?>"
                            data-account-type="<?= htmlspecialchars($account['type_name']) ?>"
                            <?= (($_POST['from_account_id'] ?? '') == $account['account_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name'] . ' - ' . $account['account_number'] . ' (' . $account['type_name'] . ') - الرصيد: ' . number_format($account['balance'], 2) . ' ' . $account['currency']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <div id="fromAccountInfo" class="bg-gray-50 p-3 rounded-lg text-sm text-gray-700 hidden">
            <p><strong>العميل:</strong> <span id="fromCustomerName"></span></p>
            <p><strong>رقم الحساب:</strong> <span id="fromAccountNumber"></span></p>
            <p><strong>نوع الحساب:</strong> <span id="fromAccountType"></span></p>
            <p><strong>الرصيد الحالي:</strong> <span id="fromCurrentBalance" class="font-bold"></span></p>
        </div>

        <div>
            <label for="to_account_id" class="block text-gray-700 text-sm font-bold mb-2">الحساب المُستقبِل:</label>
            <select id="to_account_id" name="to_account_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">-- اختر حساب --</option>
                <?php foreach ($accounts as $account): ?>
                    <option value="<?= $account['account_id'] ?>" 
                            data-customer="<?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name']) ?>"
                            data-account-number="<?= htmlspecialchars($account['account_number']) ?>"
                            data-account-type="<?= htmlspecialchars($account['type_name']) ?>"
                            <?= (($_POST['to_account_id'] ?? '') == $account['account_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($account['first_name'] . ' ' . $account['last_name'] . ' - ' . $account['account_number'] . ' (' . $account['type_name'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="toAccountInfo" class="bg-gray-50 p-3 rounded-lg text-sm text-gray-700 hidden">
            <p><strong>العميل:</strong> <span id="toCustomerName"></span></p>
            <p><strong>رقم الحساب:</strong> <span id="toAccountNumber"></span></p>
            <p><strong>نوع الحساب:</strong> <span id="toAccountType"></span></p>
        </div>

        <div>
            <label for="amount" class="block text-gray-700 text-sm font-bold mb-2">المبلغ (LYD):</label>
            <input type="number" step="0.01" id="amount" name="amount" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['amount'] ?? '') ?>" required min="0.01">
        </div>
        <div>
            <label for="description" class="block text-gray-700 text-sm font-bold mb-2">الوصف (اختياري):</label>
            <textarea id="description" name="description" rows="3" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500"><?= htmlspecialchars($_POST['description'] ?? 'تحويل مالي') ?></textarea>
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-blue-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300">
                إجراء التحويل
            </button>
            <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                إلغاء
            </a>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fromAccountSelect = document.getElementById('from_account_id');
    const fromAccountInfoDiv = document.getElementById('fromAccountInfo');
    const fromCustomerName = document.getElementById('fromCustomerName');
    const fromAccountNumber = document.getElementById('fromAccountNumber');
    const fromAccountType = document.getElementById('fromAccountType');
    const fromCurrentBalance = document.getElementById('fromCurrentBalance');

    const toAccountSelect = document.getElementById('to_account_id');
    const toAccountInfoDiv = document.getElementById('toAccountInfo');
    const toCustomerName = document.getElementById('toCustomerName');
    const toAccountNumber = document.getElementById('toAccountNumber');
    const toAccountType = document.getElementById('toAccountType');

    function updateAccountInfo(selectElement, infoDiv, customerNameSpan, accountNumberSpan, accountTypeSpan, currentBalanceSpan = null) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        if (selectedOption.value) {
            infoDiv.classList.remove('hidden');
            customerNameSpan.textContent = selectedOption.dataset.customer;
            accountNumberSpan.textContent = selectedOption.dataset.accountNumber;
            accountTypeSpan.textContent = selectedOption.dataset.accountType;
            if (currentBalanceSpan) {
                currentBalanceSpan.textContent = `${parseFloat(selectedOption.dataset.balance).toLocaleString()} ${selectedOption.dataset.currency}`;
            }
        } else {
            infoDiv.classList.add('hidden');
        }
    }

    fromAccountSelect.addEventListener('change', function() {
        updateAccountInfo(this, fromAccountInfoDiv, fromCustomerName, fromAccountNumber, fromAccountType, fromCurrentBalance);
    });

    toAccountSelect.addEventListener('change', function() {
        updateAccountInfo(this, toAccountInfoDiv, toCustomerName, toAccountNumber, toAccountType);
    });

    // تحديث المعلومات عند التحميل الأولي للصفحة إذا كانت هناك قيمة محددة
    if (fromAccountSelect.value) {
        fromAccountSelect.dispatchEvent(new Event('change'));
    }
    if (toAccountSelect.value) {
        toAccountSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>