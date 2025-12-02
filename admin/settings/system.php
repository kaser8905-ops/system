<?php
// admin/settings/system.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // Only admins can access this page

$feedback_message = '';
$feedback_type = '';

// In a real system, these settings would be stored in a dedicated 'settings' table
// For this example, we'll use placeholder values that an admin could theoretically update.
// You'd fetch these from your database here.
$bank_name = "بنك الوحدة المصرفي";
$default_currency = "LYD";
$default_interest_rate_loans = 5.00; // Example
$default_interest_rate_savings = 1.50; // Example
$min_account_balance_current = 50.00; // Example

// Assume you fetch these from a 'settings' table:
/*
if (isset($conn)) {
    $stmt = $conn->prepare("SELECT setting_key, setting_value FROM system_settings");
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        if ($row['setting_key'] === 'bank_name') $bank_name = $row['setting_value'];
        if ($row['setting_key'] === 'default_currency') $default_currency = $row['setting_value'];
        // ... and so on for other settings
    }
    $stmt->close();
}
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $new_bank_name = trim($_POST['bank_name'] ?? '');
    $new_default_currency = trim($_POST['default_currency'] ?? '');
    $new_default_interest_rate_loans = trim($_POST['default_interest_rate_loans'] ?? '');
    $new_default_interest_rate_savings = trim($_POST['default_interest_rate_savings'] ?? '');
    $new_min_account_balance_current = trim($_POST['min_account_balance_current'] ?? '');

    // Basic validation
    if (empty($new_bank_name) || empty($new_default_currency) || !is_numeric($new_default_interest_rate_loans) || !is_numeric($new_default_interest_rate_savings) || !is_numeric($new_min_account_balance_current)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة بقيم صحيحة.';
        $feedback_type = 'error';
    } else {
        // In a real system, you'd update your 'system_settings' table here.
        // Example:
        /*
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE system_settings SET setting_value = ? WHERE setting_key = ?");
            $stmt->bind_param("ss", $new_bank_name, 'bank_name');
            $stmt->execute();
            // Repeat for other settings
            $conn->commit();
            $feedback_message = 'تم تحديث إعدادات النظام بنجاح!';
            $feedback_type = 'success';
            // Update local variables to show new settings
            $bank_name = $new_bank_name;
            $default_currency = $new_default_currency;
            $default_interest_rate_loans = $new_default_interest_rate_loans;
            $default_interest_rate_savings = $new_default_interest_rate_savings;
            $min_account_balance_current = $new_min_account_balance_current;

        } catch (Exception $e) {
            $conn->rollback();
            $feedback_message = 'خطأ في تحديث الإعدادات: ' . $e->getMessage();
            $feedback_type = 'error';
        }
        $stmt->close();
        */
        $feedback_message = 'تمت محاكاة تحديث إعدادات النظام بنجاح! (في نظام حقيقي يتم حفظ البيانات في قاعدة البيانات).';
        $feedback_type = 'success';
        // Simulate update
        $bank_name = $new_bank_name;
        $default_currency = $new_default_currency;
        $default_interest_rate_loans = $new_default_interest_rate_loans;
        $default_interest_rate_savings = $new_default_interest_rate_savings;
        $min_account_balance_current = $new_min_account_balance_current;
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إعدادات النظام</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="system.php" method="POST" class="space-y-4">
        <div>
            <label for="bank_name" class="block text-gray-700 text-sm font-bold mb-2">اسم البنك:</label>
            <input type="text" id="bank_name" name="bank_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($bank_name) ?>" required>
        </div>
        <div>
            <label for="default_currency" class="block text-gray-700 text-sm font-bold mb-2">العملة الافتراضية:</label>
            <input type="text" id="default_currency" name="default_currency" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($default_currency) ?>" required maxlength="5">
        </div>
        <div>
            <label for="default_interest_rate_loans" class="block text-gray-700 text-sm font-bold mb-2">نسبة الفائدة الافتراضية للقروض (%):</label>
            <input type="number" step="0.01" id="default_interest_rate_loans" name="default_interest_rate_loans" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($default_interest_rate_loans) ?>" required min="0">
        </div>
        <div>
            <label for="default_interest_rate_savings" class="block text-gray-700 text-sm font-bold mb-2">نسبة الفائدة الافتراضية لحسابات التوفير (%):</label>
            <input type="number" step="0.01" id="default_interest_rate_savings" name="default_interest_rate_savings" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($default_interest_rate_savings) ?>" required min="0">
        </div>
        <div>
            <label for="min_account_balance_current" class="block text-gray-700 text-sm font-bold mb-2">الحد الأدنى للرصيد للحسابات الجارية:</label>
            <input type="number" step="0.01" id="min_account_balance_current" name="min_account_balance_current" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($min_account_balance_current) ?>" required min="0">
        </div>
        
        <div class="flex justify-end mt-6">
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                حفظ الإعدادات
            </button>
        </div>
    </form>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>