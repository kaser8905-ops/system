<?php
// staff/customers/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff'); // Only staff and admins can access this page

$customers = [];
$current_staff_id = $_SESSION['user_id'];
$feedback_message = '';
$feedback_type = '';

if (isset($conn)) {
    // A staff member might see all active customers, or only those they've registered.
    // For this example, we'll fetch all active customers to keep it flexible.
    // To restrict to customers registered by the current staff, uncomment the following:
    /*
    $sql = "SELECT c.*, a.account_number, at.type_name, a.balance
            FROM customers c
            LEFT JOIN accounts a ON c.customer_id = a.customer_id
            LEFT JOIN account_types at ON a.account_type_id = at.type_id
            WHERE c.status = 'active' AND c.registered_by = ? ORDER BY c.registration_date DESC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $current_staff_id);
    $stmt->execute();
    $result = $stmt->get_result();
    */

    $sql = "SELECT c.*, a.account_number, at.type_name, a.balance
            FROM customers c
            LEFT JOIN accounts a ON c.customer_id = a.customer_id
            LEFT JOIN account_types at ON a.account_type_id = at.type_id
            WHERE c.status = 'active' ORDER BY c.registration_date DESC";
    $result = $conn->query($sql);

    if ($result) {
        $customers = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات العملاء: " . $conn->error;
        $feedback_type = "error";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">قائمة العملاء</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">العملاء النشطون</h2>
        <a href="../customers/add_customer_workflow.php" class="bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
            <i class="fas fa-user-plus ml-2"></i> بدء تسجيل عميل جديد
        </a>
    </div>

    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>
    
    <div class="overflow-x-auto">
        <?php if (!empty($customers)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">الاسم</th>
                        <th class="py-3 px-4">رقم الهوية الوطنية</th>
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">نوع الحساب</th>
                        <th class="py-3 px-4">الرصيد</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php
                    // To show each customer once even if they have multiple accounts in this list view
                    $displayed_customers = [];
                    foreach ($customers as $customer):
                        if (in_array($customer['customer_id'], $displayed_customers)) continue;
                        $displayed_customers[] = $customer['customer_id'];

                        $status_class = '';
                        if ($customer['status'] === 'active') {
                            $status_class = 'bg-green-100 text-green-800';
                        } elseif ($customer['status'] === 'pending') {
                            $status_class = 'bg-yellow-100 text-yellow-800';
                        } else {
                            $status_class = 'bg-red-100 text-red-800';
                        }
                    ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4">
                                <div class="flex items-center space-x-3 space-x-reverse">
                                    <img src="https://randomuser.me/api/portraits/<?= (rand(0,1) ? 'men' : 'women') ?>/<?= rand(1,99) ?>.jpg" alt="User" class="w-10 h-10 rounded-full">
                                    <div>
                                        <h4 class="font-medium"><?= htmlspecialchars($customer['first_name'] . ' ' . $customer['last_name']) ?></h4>
                                        <p class="text-xs text-gray-500"><?= htmlspecialchars($customer['email']) ?></p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($customer['national_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= $customer['account_number'] ? '**** ' . substr($customer['account_number'], -4) : 'لا يوجد حساب' ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($customer['type_name'] ?? 'N/A') ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($customer['balance'] ?? 0, 2) ?> LYD</td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full <?= $status_class ?>"><?= get_customer_status_arabic($customer['status']) ?></span>
                            </td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="view.php?id=<?= $customer['customer_id'] ?>" class="text-green-600 hover:text-green-800" title="عرض التفاصيل">
                                    <i class="fas fa-eye"></i>
                                </a>
                                </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد بيانات عملاء لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
// get_customer_status_arabic function is assumed to be in functions.php
?>