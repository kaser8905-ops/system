<?php
// admin/accounts/edit.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // Only admins can access this page

$account_id = $_GET['id'] ?? null;
$account_data = null;
$feedback_message = '';
$feedback_type = '';
$account_types = []; // To populate the account type dropdown

// Fetch account types for the dropdown
if (isset($conn)) {
    $sql_types = "SELECT type_id, type_name FROM account_types ORDER BY type_name ASC";
    $result_types = $conn->query($sql_types);
    if ($result_types) {
        $account_types = $result_types->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب أنواع الحسابات: " . $conn->error;
        $feedback_type = "error";
    }
}

if (!$account_id || !filter_var($account_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف الحساب غير صالح.';
    $feedback_type = 'error';
} else {
    // Fetch existing account data along with customer name and account type name
    $stmt = $conn->prepare("SELECT a.*, c.first_name, c.last_name, at.type_name AS current_type_name
                            FROM accounts a
                            JOIN customers c ON a.customer_id = c.customer_id
                            JOIN account_types at ON a.account_type_id = at.type_id
                            WHERE a.account_id = ?");
    $stmt->bind_param("i", $account_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $account_data = $result->fetch_assoc();
    $stmt->close();

    if (!$account_data) {
        $feedback_message = 'الحساب غير موجود.';
        $feedback_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $account_data) {
    $account_number = trim($_POST['account_number'] ?? '');
    $account_type_id = trim($_POST['account_type_id'] ?? '');
    $balance = trim($_POST['balance'] ?? '');
    $currency = trim($_POST['currency'] ?? '');
    $status = $_POST['status'] ?? '';

    if (empty($account_number) || empty($account_type_id) || !is_numeric($balance) || $balance < 0 || empty($currency) || empty($status)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة بشكل صحيح.';
        $feedback_type = 'error';
    } else {
        // Check if account number already exists for another account
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM accounts WHERE account_number = ? AND account_id != ?");
        $stmt_check->bind_param("si", $account_number, $account_id);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $feedback_message = 'رقم الحساب موجود بالفعل لحساب آخر.';
            $feedback_type = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE accounts SET account_number = ?, account_type_id = ?, balance = ?, currency = ?, status = ? WHERE account_id = ?");
            $stmt->bind_param("sisdsi", $account_number, $account_type_id, $balance, $currency, $status, $account_id);

            if ($stmt->execute()) {
                $feedback_message = 'تم تحديث بيانات الحساب بنجاح!';
                $feedback_type = 'success';
                // Refresh account_data to show updated info on the form
                $stmt_refresh = $conn->prepare("SELECT a.*, c.first_name, c.last_name, at.type_name AS current_type_name
                                                FROM accounts a
                                                JOIN customers c ON a.customer_id = c.customer_id
                                                JOIN account_types at ON a.account_type_id = at.type_id
                                                WHERE a.account_id = ?");
                $stmt_refresh->bind_param("i", $account_id);
                $stmt_refresh->execute();
                $account_data = $stmt_refresh->get_result()->fetch_assoc();
                $stmt_refresh->close();
            } else {
                $feedback_message = 'حدث خطأ أثناء تحديث الحساب: ' . $stmt->error;
                $feedback_type = 'error';
            }
            $stmt->close();
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تعديل الحساب المصرفي: <?= htmlspecialchars($account_data['account_number'] ?? 'N/A') ?></h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($account_data): ?>
        <form action="edit.php?id=<?= $account_data['account_id'] ?>" method="POST" class="space-y-4">
            <div>
                <label for="customer_name" class="block text-gray-700 text-sm font-bold mb-2">العميل:</label>
                <input type="text" id="customer_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight bg-gray-100 cursor-not-allowed" value="<?= htmlspecialchars($account_data['first_name'] . ' ' . $account_data['last_name']) ?>" readonly disabled>
            </div>
            <div>
                <label for="account_number" class="block text-gray-700 text-sm font-bold mb-2">رقم الحساب:</label>
                <input type="text" id="account_number" name="account_number" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($account_data['account_number']) ?>" required>
            </div>
            <div>
                <label for="account_type_id" class="block text-gray-700 text-sm font-bold mb-2">نوع الحساب:</label>
                <select id="account_type_id" name="account_type_id" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    <?php foreach ($account_types as $type): ?>
                        <option value="<?= $type['type_id'] ?>" <?= ($account_data['account_type_id'] == $type['type_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($type['type_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="balance" class="block text-gray-700 text-sm font-bold mb-2">الرصيد:</label>
                <input type="number" step="0.01" id="balance" name="balance" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($account_data['balance']) ?>" required min="0">
            </div>
            <div>
                <label for="currency" class="block text-gray-700 text-sm font-bold mb-2">العملة:</label>
                <input type="text" id="currency" name="currency" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($account_data['currency']) ?>" required maxlength="5">
            </div>
            <div>
                <label for="status" class="block text-gray-700 text-sm font-bold mb-2">الحالة:</label>
                <select id="status" name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    <option value="active" <?= ($account_data['status'] === 'active') ? 'selected' : '' ?>>نشط</option>
                    <option value="frozen" <?= ($account_data['status'] === 'frozen') ? 'selected' : '' ?>>مجمد</option>
                    <option value="closed" <?= ($account_data['status'] === 'closed') ? 'selected' : '' ?>>مغلق</option>
                </select>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                    تحديث الحساب
                </button>
                <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                    إلغاء
                </a>
            </div>
        </form>
    <?php elseif (!$feedback_message): ?>
        <p class="text-center text-gray-500">جاري تحميل بيانات الحساب...</p>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>