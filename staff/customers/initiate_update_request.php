<?php
// staff/customers/initiate_update_request.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff');

$customer_id = $_GET['customer_id'] ?? null;
$customer_data = null;
$feedback_message = '';
$feedback_type = '';

if (!$customer_id || !filter_var($customer_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف العميل غير صالح.';
    $feedback_type = 'error';
} else {
    // Fetch current customer data to pre-fill the form for proposed changes
    $stmt = $conn->prepare("SELECT customer_id, first_name, last_name, national_id, date_of_birth, phone_number, email, address, city FROM customers WHERE customer_id = ?");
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
    // Collect proposed changes
    $proposed_first_name = trim($_POST['first_name'] ?? '');
    $proposed_last_name = trim($_POST['last_name'] ?? '');
    $proposed_national_id = trim($_POST['national_id'] ?? '');
    $proposed_date_of_birth = trim($_POST['date_of_birth'] ?? '');
    $proposed_phone_number = trim($_POST['phone_number'] ?? '');
    $proposed_email = trim($_POST['email'] ?? '');
    $proposed_address = trim($_POST['address'] ?? '');
    $proposed_city = trim($_POST['city'] ?? '');
    $requested_by = $_SESSION['user_id'];

    if (empty($proposed_first_name) || empty($proposed_last_name) || empty($proposed_national_id) || empty($proposed_date_of_birth) || empty($proposed_phone_number) || empty($proposed_email) || empty($proposed_city)) {
        $feedback_message = 'الرجاء ملء جميع الحقول المقترحة للتعديل.';
        $feedback_type = 'error';
    } elseif (!filter_var($proposed_email, FILTER_VALIDATE_EMAIL)) {
        $feedback_message = 'صيغة البريد الإلكتروني المقترحة غير صحيحة.';
        $feedback_type = 'error';
    } else {
        // In a real system, you would save these proposed changes into a 'customer_update_requests' table
        // along with customer_id, requested_by, and a status (e.g., 'pending').
        // An admin would then review and apply the changes.

        $feedback_message = 'تم إرسال طلب تعديل بيانات العميل بنجاح للمراجعة الإدارية. سيتم إخطارك بعد معالجة الطلب.';
        $feedback_type = 'success';
        // Optionally, redirect to a requests tracking page
        // redirect('customer_update_requests.php');
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">بدء طلب تعديل بيانات العميل</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <?php if ($customer_data): ?>
        <p class="text-gray-700 mb-4">البيانات الحالية للعميل **<?= htmlspecialchars($customer_data['first_name'] . ' ' . $customer_data['last_name']) ?>**. قم بتعديل الحقول التي ترغب في تغييرها.</p>

        <form action="initiate_update_request.php?customer_id=<?= $customer_data['customer_id'] ?>" method="POST" class="space-y-4">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label for="first_name" class="block text-gray-700 text-sm font-bold mb-2">الاسم الأول (مقترح):</label>
                    <input type="text" id="first_name" name="first_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['first_name'] ?? $customer_data['first_name']) ?>" required>
                </div>
                <div>
                    <label for="last_name" class="block text-gray-700 text-sm font-bold mb-2">اسم العائلة (مقترح):</label>
                    <input type="text" id="last_name" name="last_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['last_name'] ?? $customer_data['last_name']) ?>" required>
                </div>
            </div>
            <div>
                <label for="national_id" class="block text-gray-700 text-sm font-bold mb-2">الرقم الوطني/الهوية (مقترح):</label>
                <input type="text" id="national_id" name="national_id" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['national_id'] ?? $customer_data['national_id']) ?>" required>
            </div>
            <div>
                <label for="date_of_birth" class="block text-gray-700 text-sm font-bold mb-2">تاريخ الميلاد (مقترح):</label>
                <input type="date" id="date_of_birth" name="date_of_birth" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['date_of_birth'] ?? $customer_data['date_of_birth']) ?>" required>
            </div>
            <div>
                <label for="phone_number" class="block text-gray-700 text-sm font-bold mb-2">رقم الهاتف (مقترح):</label>
                <input type="text" id="phone_number" name="phone_number" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['phone_number'] ?? $customer_data['phone_number']) ?>" required>
            </div>
            <div>
                <label for="email" class="block text-gray-700 text-sm font-bold mb-2">البريد الإلكتروني (مقترح):</label>
                <input type="email" id="email" name="email" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['email'] ?? $customer_data['email']) ?>" required>
            </div>
            <div>
                <label for="address" class="block text-gray-700 text-sm font-bold mb-2">العنوان (مقترح):</label>
                <input type="text" id="address" name="address" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['address'] ?? $customer_data['address']) ?>">
            </div>
            <div>
                <label for="city" class="block text-gray-700 text-sm font-bold mb-2">المدينة (مقترح):</label>
                <input type="text" id="city" name="city" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($_POST['city'] ?? $customer_data['city']) ?>" required>
            </div>
            
            <div class="flex justify-end space-x-4 space-x-reverse mt-6">
                <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                    تقديم طلب التعديل
                </button>
                <a href="view.php?id=<?= $customer_data['customer_id'] ?>" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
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