<?php
// admin/customers/edit.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$customer_id = $_GET['id'] ?? null;
$customer_data = null;
$feedback_message = '';
$feedback_type = '';

if (!$customer_id || !filter_var($customer_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف العميل غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب بيانات العميل لعرضها في النموذج
    $stmt = $conn->prepare("SELECT customer_id, first_name, last_name, national_id, date_of_birth, phone_number, email, address, city, status FROM customers WHERE customer_id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer_data = $result->fetch_assoc();
    $stmt->close();

    if (!$customer_data) {
        $feedback_message = 'العميل غير موجود.';
        $feedback_type = 'error';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $customer_data) {
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $national_id = trim($_POST['national_id'] ?? '');
    $date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $phone_number = trim($_POST['phone_number'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $city = trim($_POST['city'] ?? '');
    $status = $_POST['status'] ?? 'pending';

    if (empty($first_name) || empty($last_name) || empty($national_id) || empty($date_of_birth) || empty($phone_number) || empty($email) || empty($city)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المطلوبة.';
        $feedback_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $feedback_message = 'صيغة البريد الإلكتروني غير صحيحة.';
        $feedback_type = 'error';
    } else {
        // التحقق من تكرار الرقم الوطني أو البريد الإلكتروني أو رقم الهاتف (باستثناء العميل الحالي)
        $stmt_check = $conn->prepare("SELECT COUNT(*) FROM customers WHERE (national_id = ? OR email = ? OR phone_number = ?) AND customer_id != ?");
        $stmt_check->bind_param("sssi", $national_id, $email, $phone_number, $customer_id);
        $stmt_check->execute();
        $stmt_check->bind_result($count);
        $stmt_check->fetch();
        $stmt_check->close();

        if ($count > 0) {
            $feedback_message = 'عميل بنفس الرقم الوطني أو البريد الإلكتروني أو رقم الهاتف موجود بالفعل.';
            $feedback_type = 'error';
        } else {
            $stmt = $conn->prepare("UPDATE customers SET first_name = ?, last_name = ?, national_id = ?, date_of_birth = ?, phone_number = ?, email = ?, address = ?, city = ?, status = ? WHERE customer_id = ?");
            $stmt->bind_param("sssssssssi", $first_name, $last_name, $national_id, $date_of_birth, $phone_number, $email, $address, $city, $status, $customer_id);

            if ($stmt->execute()) {
                $feedback_message = 'تم تحديث بيانات العميل بنجاح!';
                $feedback_type = 'success';
                // تحديث بيانات العميل المعروضة بعد الحفظ
                $customer_data['first_name'] = $first_name;
                $customer_data['last_name'] = $last_name;
                $customer_data['national_id'] = $national_id;
                $customer_data['date_of_birth'] = $date_of_birth;
                $customer_data['phone_number'] = $phone_number;
                $customer_data['email'] = $email;
                $customer_data['address'] = $address;
                $customer_data['city'] = $city;
                $customer_data['status'] = $status;
            } else {
                $feedback_message = 'حدث خطأ أثناء تحديث العميل: ' . $stmt->error;
                $feedback_type = 'error';
            }
            $stmt->close();
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تعديل العميل: <?= htmlspecialchars($customer_data['first_name'] ?? '') . ' ' . htmlspecialchars($customer_data['last_name'] ?? '') ?></h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($customer_data): ?>
        <form action="edit.php?id=<?= $customer_data['customer_id'] ?>" method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-gray-700 text-sm font-bold mb-2">الاسم الأول:</label>
                    <input type="text" id="first_name" name="first_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['first_name']) ?>" required>
                </div>
                <div>
                    <label for="last_name" class="block text-gray-700 text-sm font-bold mb-2">اسم العائلة:</label>
                    <input type="text" id="last_name" name="last_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['last_name']) ?>" required>
                </div>
            </div>
            <div>
                <label for="national_id" class="block text-gray-700 text-sm font-bold mb-2">الرقم الوطني/الهوية:</label>
                <input type="text" id="national_id" name="national_id" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['national_id']) ?>" required>
            </div>
            <div>
                <label for="date_of_birth" class="block text-gray-700 text-sm font-bold mb-2">تاريخ الميلاد:</label>
                <input type="date" id="date_of_birth" name="date_of_birth" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['date_of_birth']) ?>" required>
            </div>
            <div>
                <label for="phone_number" class="block text-gray-700 text-sm font-bold mb-2">رقم الهاتف:</label>
                <input type="text" id="phone_number" name="phone_number" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['phone_number']) ?>" required>
            </div>
            <div>
                <label for="email" class="block text-gray-700 text-sm font-bold mb-2">البريد الإلكتروني:</label>
                <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['email']) ?>" required>
            </div>
            <div>
                <label for="address" class="block text-gray-700 text-sm font-bold mb-2">العنوان:</label>
                <input type="text" id="address" name="address" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['address']) ?>">
            </div>
            <div>
                <label for="city" class="block text-gray-700 text-sm font-bold mb-2">المدينة:</label>
                <input type="text" id="city" name="city" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($customer_data['city']) ?>" required>
            </div>
            <div>
                <label for="status" class="block text-gray-700 text-sm font-bold mb-2">الحالة:</label>
                <select id="status" name="status" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" required>
                    <option value="active" <?= ($customer_data['status'] === 'active') ? 'selected' : '' ?>>نشط</option>
                    <option value="pending" <?= ($customer_data['status'] === 'pending') ? 'selected' : '' ?>>قيد المراجعة</option>
                    <option value="inactive" <?= ($customer_data['status'] === 'inactive') ? 'selected' : '' ?>>غير نشط</option>
                </select>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                    تحديث العميل
                </button>
                <a href="list.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                    إلغاء
                </a>
            </div>
        </form>
    <?php elseif (!$feedback_message): ?>
        <p class="text-center text-gray-500">جاري تحميل بيانات العميل...</p>
    <?php endif; ?>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>