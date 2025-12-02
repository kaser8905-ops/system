<?php
// admin/accounts/add.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$feedback_message = '';
$feedback_type = '';
$customers = [];
$account_types = [];

// جلب قائمة العملاء
if (isset($conn)) {
    $sql_customers = "SELECT customer_id, first_name, last_name FROM customers WHERE status = 'active' ORDER BY first_name ASC";
    $result_customers = $conn->query($sql_customers);
    if ($result_customers) {
        $customers = $result_customers->fetch_all(MYSQLI_ASSOC);
    }

    // جلب أنواع الحسابات
    $sql_types = "SELECT type_id, type_name FROM account_types ORDER BY type_name ASC";
    $result_types = $conn->query($sql_types);
    if ($result_types) {
        $account_types = $result_types->fetch_all(MYSQLI_ASSOC);
    }
}

// يمكن أن تأتي معرف العميل من URL إذا كنت تفتح حساباً لعميل معين
$preselected_customer_id = $_GET['customer_id'] ?? ($_POST['customer_id'] ?? '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $customer_id = trim($_POST['customer_id'] ?? '');
    $account_type_id = trim($_POST['account_type_id'] ?? '');
    $initial_balance = trim($_POST['initial_balance'] ?? '0');
    $currency = trim($_POST['currency'] ?? 'LYD');

    if (empty($customer_id) || empty($account_type_id) || !is_numeric($initial_balance) || $initial_balance < 0) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة بشكل صحيح.';
        $feedback_type = 'error';
    } else {
        // توليد رقم حساب فريد (مثال بسيط، يجب أن يكون أكثر قوة في نظام حقيقي)
        $account_number = generate_unique_account_number($conn); 

        $stmt = $conn->prepare("INSERT INTO accounts (customer_id, account_number, account_type_id, balance, currency, status) VALUES (?, ?, ?, ?, ?, 'active')");
        $stmt->bind_param("isids", $customer_id, $account_number, $account_type_id, $initial_balance, $currency);

        if ($stmt->execute()) {
            $feedback_message = 'تم فتح الحساب بنجاح! رقم الحساب: ' . $account_number;
            $feedback_type = 'success';
            $_POST = []; // Clear form fields
            $preselected_customer_id = '';
        } else {
            $feedback_message = 'حدث خطأ أثناء فتح الحساب: ' . $stmt->error;
            $feedback_type = 'error';
        }
        $stmt->close();
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">فتح حساب جديد</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="add.php" method="POST" class="space-y-4">
        <div>
            <label for="customer_id" class="block text-gray-700 text-sm font-bold mb-2">العميل:</label>
            <select id="customer_id" name="customer_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">اختر عميل</option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= $customer['customer_id'] ?>" <?= ($preselected_customer_id == $customer['customer_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="account_type_id" class="block text-gray-700 text-sm font-bold mb-2">نوع الحساب:</label>
            <select id="account_type_id" name="account_type_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="">اختر نوع الحساب</option>
                <?php foreach ($account_types as $type): ?>
                    <option value="<?= $type['type_id'] ?>" <?= (($_POST['account_type_id'] ?? '') == $type['type_id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($type['type_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div>
            <label for="initial_balance" class="block text-gray-700 text-sm font-bold mb-2">الرصيد الافتتاحي:</label>
            <input type="number" step="0.01" id="initial_balance" name="initial_balance" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['initial_balance'] ?? '0') ?>" required min="0">
        </div>
        <div>
            <label for="currency" class="block text-gray-700 text-sm font-bold mb-2">العملة:</label>
            <input type="text" id="currency" name="currency" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['currency'] ?? 'LYD') ?>" required maxlength="5">
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                فتح الحساب
            </button>
            <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                إلغاء
            </a>
        </div>
    </form>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>