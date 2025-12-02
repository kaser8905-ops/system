<?php
// admin/customers/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$customers = [];
if (isset($conn)) {
    // جلب العملاء مع معلومات الحساب والرصيد (إذا وجدت)
    $sql = "SELECT c.*, a.account_number, at.type_name, a.balance 
            FROM customers c 
            LEFT JOIN accounts a ON c.customer_id = a.customer_id 
            LEFT JOIN account_types at ON a.account_type_id = at.type_id
            ORDER BY c.registration_date DESC";
    $result = $conn->query($sql);
    if ($result) {
        $customers = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        echo "<div class='bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4'>خطأ في جلب بيانات العملاء: " . $conn->error . "</div>";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة العملاء</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">قائمة العملاء</h2>
        <a href="add.php" class="bg-green-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
            <i class="fas fa-user-plus ml-2"></i> إضافة عميل جديد
        </a>
    </div>
    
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
                    // لإظهار عميل واحد فقط حتى لو كان لديه حسابات متعددة في هذا العرض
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
                            <td class="py-4 px-4 text-gray-700"><?= $customer['account_number'] ? '**** ' . substr($customer['account_number'], -4) : 'لا يوجد' ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($customer['type_name'] ?? 'N/A') ?></td>
                            <td class="py-4 px-4 font-medium"><?= number_format($customer['balance'] ?? 0, 2) ?> LYD</td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full <?= $status_class ?>"><?= get_customer_status_arabic($customer['status']) ?></span>
                            </td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="view.php?id=<?= $customer['customer_id'] ?>" class="text-green-600 hover:text-green-800" title="عرض التفاصيل">
                                    <i class="fas fa-eye"></i>
                                </a>
                                <a href="edit.php?id=<?= $customer['customer_id'] ?>" class="text-blue-600 hover:text-blue-800" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="delete.php?id=<?= $customer['customer_id'] ?>" class="text-red-600 hover:text-red-800" title="حذف" onclick="return confirm('هل أنت متأكد من حذف هذا العميل؟ سيؤدي ذلك إلى حذف حساباته وكل ما يتعلق به.');">
                                    <i class="fas fa-trash"></i>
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
?>