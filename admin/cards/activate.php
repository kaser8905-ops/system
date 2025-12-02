<?php
// admin/cards/activate.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$card_id = $_GET['id'] ?? null;
$card_data = null;
$feedback_message = '';
$feedback_type = '';

if (!$card_id || !filter_var($card_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف البطاقة غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب بيانات البطاقة
    $stmt = $conn->prepare("SELECT ca.*, c.first_name, c.last_name, a.account_number 
                            FROM cards ca 
                            JOIN customers c ON ca.customer_id = c.customer_id 
                            JOIN accounts a ON ca.account_id = a.account_id 
                            WHERE ca.card_id = ?");
    $stmt->bind_param("i", $card_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $card_data = $result->fetch_assoc();
    $stmt->close();

    if (!$card_data) {
        $feedback_message = 'البطاقة غير موجودة.';
        $feedback_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $card_data) {
    $new_status = trim($_POST['status'] ?? '');
    $processed_by = $_SESSION['user_id'];

    if (empty($new_status)) {
        $feedback_message = 'الرجاء اختيار حالة جديدة للبطاقة.';
        $feedback_type = 'error';
    } else {
        $stmt = $conn->prepare("UPDATE cards SET status = ? WHERE card_id = ?");
        $stmt->bind_param("si", $new_status, $card_id);

        if ($stmt->execute()) {
            $feedback_message = 'تم تحديث حالة البطاقة بنجاح!';
            $feedback_type = 'success';
            // تحديث بيانات البطاقة المعروضة
            $card_data['status'] = $new_status;

            // تسجيل إجراء في سجل التدقيق
            $stmt_audit = $conn->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
            $action_desc = "تغيير حالة بطاقة إلى " . $new_status;
            $module = "Cards";
            $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
            $stmt_audit->bind_param("issis", $processed_by, $action_desc, $module, $card_id, $ip_address);
            $stmt_audit->execute();
            $stmt_audit->close();

        } else {
            $feedback_message = 'حدث خطأ أثناء تحديث حالة البطاقة: ' . $stmt->error;
            $feedback_type = 'error';
        }
        $stmt->close();
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تغيير حالة البطاقة: **** **** **** <?= substr(htmlspecialchars($card_data['card_number'] ?? 'N/A'), -4) ?></h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($card_data): ?>
        <div class="mb-6 border-b pb-4">
            <h2 class="text-xl font-bold text-gray-800 mb-2">تفاصيل البطاقة</h2>
            <p><strong>العميل:</strong> <?= htmlspecialchars($card_data['first_name'] . ' ' . $card_data['last_name']) ?></p>
            <p><strong>رقم الحساب:</strong> <?= htmlspecialchars($card_data['account_number']) ?></p>
            <p><strong>نوع البطاقة:</strong> <?= get_arabic_card_type($card_data['card_type']) ?></p>
            <p><strong>تاريخ الانتهاء:</strong> <?= format_date($card_data['expiry_date']) ?></p>
            <p><strong>الحالة الحالية:</strong> <span class="px-2 py-1 text-xs rounded-full 
                <?php 
                    if ($card_data['status'] === 'active') echo 'bg-green-100 text-green-800';
                    elseif ($card_data['status'] === 'blocked' || $card_data['status'] === 'lost' || $card_data['status'] === 'stolen') echo 'bg-red-100 text-red-800';
                    else echo 'bg-yellow-100 text-yellow-800';
                ?>">
                <?= get_arabic_card_status($card_data['status']) ?>
            </span></p>
        </div>

        <form action="activate.php?id=<?= $card_data['card_id'] ?>" method="POST" class="space-y-4">
            <div>
                <label for="status" class="block text-gray-700 text-sm font-bold mb-2">تغيير الحالة إلى:</label>
                <select id="status" name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    <option value="active" <?= ($card_data['status'] === 'active') ? 'selected' : '' ?>>نشط</option>
                    <option value="inactive" <?= ($card_data['status'] === 'inactive') ? 'selected' : '' ?>>غير نشط</option>
                    <option value="blocked" <?= ($card_data['status'] === 'blocked') ? 'selected' : '' ?>>محظورة</option>
                    <option value="lost" <?= ($card_data['status'] === 'lost') ? 'selected' : '' ?>>مفقودة</option>
                    <option value="stolen" <?= ($card_data['status'] === 'stolen') ? 'selected' : '' ?>>مسروقة</option>
                </select>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                    تحديث حالة البطاقة
                </button>
                <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                    إلغاء
                </a>
            </div>
        </form>
    <?php elseif (!$feedback_message): ?>
        <p class="text-center text-gray-500">جاري تحميل بيانات البطاقة...</p>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';

// هذه الوظائف يمكن تضمينها في functions.php لتجنب التكرار



?>