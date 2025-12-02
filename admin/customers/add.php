<?php
// admin/customers/add.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$feedback_message = '';
$feedback_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $national_id = trim($_POST['national_id'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $status = $_POST['status'] ?? 'pending'; // يمكن أن يكون نشطًا مباشرة أو قيد المراجعة

    $registered_by = $_SESSION['user_id']; // معرف المستخدم الحالي

    if (empty($first_name) || empty($last_name) || empty($national_id) || empty($date_of_birth) || empty($phone_number) || empty($email) || empty($city)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة.';
        $feedback_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $feedback_message = 'صيغة البريد الإلكتروني غير صحيحة.';
        $feedback_type = 'error';
    } else {
        // التحقق مما إذا كان الرقم الوطني أو البريد الإلكتروني أو رقم الهاتف موجودًا بالفعل
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM customers WHERE national_id = ? OR email = ? OR phone_number = ?");
        $stmt_check->bind_param("sss", $national_id, $email, $phone_number);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $feedback_message = 'عميل بنفس الرقم الوطني أو البريد الإلكتروني أو رقم الهاتف موجود بالفعل.';
            $feedback_type = 'error';
        } else {
            $stmt = $conn->prepare("INSERT INTO customers (first_name, last_name, national_id, date_of_birth, phone_number, email, address, city, status, registered_by) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssssssssi", $first_name, $last_name, $national_id, $date_of_birth, $phone_number, $email, $address, $city, $status, $registered_by);

            if ($stmt->execute()) {
                $feedback_message = 'تمت إضافة العميل بنجاح!';
                $feedback_type = 'success';
                $_POST = []; // Clear form fields
            } else {
                $feedback_message = 'حدث خطأ أثناء إضافة العميل: ' . $stmt->error;
                $feedback_type = 'error';
            }
            $stmt->close();
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إضافة عميل جديد</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="add.php" method="POST" class="space-y-4">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="first_name" class="block text-gray-700 text-sm font-bold mb-2">الاسم الأول:</label>
                <input type="text" id="first_name" name="first_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['first_name'] ?? '') ?>" required>
            </div>
            <div>
                <label for="last_name" class="block text-gray-700 text-sm font-bold mb-2">اسم العائلة:</label>
                <input type="text" id="last_name" name="last_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['last_name'] ?? '') ?>" required>
            </div>
        </div>
        <div>
            <label for="national_id" class="block text-gray-700 text-sm font-bold mb-2">الرقم الوطني/الهوية:</label>
            <input type="text" id="national_id" name="national_id" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['national_id'] ?? '') ?>" required>
        </div>
        <div>
            <label for="date_of_birth" class="block text-gray-700 text-sm font-bold mb-2">تاريخ الميلاد:</label>
            <input type="date" id="date_of_birth" name="date_of_birth" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? '') ?>" required>
        </div>
        <div>
            <label for="phone_number" class="block text-gray-700 text-sm font-bold mb-2">رقم الهاتف:</label>
            <input type="text" id="phone_number" name="phone_number" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['phone_number'] ?? '') ?>" required>
        </div>
        <div>
            <label for="email" class="block text-gray-700 text-sm font-bold mb-2">البريد الإلكتروني:</label>
            <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>
        <div>
            <label for="address" class="block text-gray-700 text-sm font-bold mb-2">العنوان:</label>
            <input type="text" id="address" name="address" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['address'] ?? '') ?>">
        </div>
        <div>
            <label for="city" class="block text-gray-700 text-sm font-bold mb-2">المدينة:</label>
            <input type="text" id="city" name="city" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['city'] ?? '') ?>" required>
        </div>
        <div>
            <label for="status" class="block text-gray-700 text-sm font-bold mb-2">الحالة:</label>
            <select id="status" name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                <option value="active" <?= (($_POST['status'] ?? '') === 'active') ? 'selected' : '' ?>>نشط</option>
                <option value="pending" <?= (($_POST['status'] ?? '') === 'pending') ? 'selected' : '' ?>>قيد المراجعة</option>
                <option value="inactive" <?= (($_POST['status'] ?? '') === 'inactive') ? 'selected' : '' ?>>غير نشط</option>
            </select>
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                إضافة عميل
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