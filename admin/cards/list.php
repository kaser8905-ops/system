<?php
// admin/cards/list.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // هذه الصفحة للمسؤولين فقط

$cards = [];
$feedback_message = '';
$feedback_type = '';

if (isset($conn)) {
    $sql = "SELECT ca.*, c.first_name, c.last_name, a.account_number 
            FROM cards ca 
            JOIN customers c ON ca.customer_id = c.customer_id 
            JOIN accounts a ON ca.account_id = a.account_id 
            ORDER BY ca.issue_date DESC";
    $result = $conn->query($sql);
    if ($result) {
        $cards = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات البطاقات: " . $conn->error;
        $feedback_type = "error";
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة البطاقات المصرفية</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">قائمة البطاقات</h2>
        <a href="requests.php" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300">
            <i class="fas fa-plus-circle ml-2"></i> عرض طلبات البطاقات
        </a>
    </div>
    
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($cards)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">رقم البطاقة</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">النوع</th>
                        <th class="py-3 px-4">تاريخ الانتهاء</th>
                        <th class="py-3 px-4">تاريخ الإصدار</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($cards as $card): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700">**** **** **** <?= substr(htmlspecialchars($card['card_number']), -4) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($card['first_name'] . ' ' . $card['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($card['account_number']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= get_arabic_card_type($card['card_type']) ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($card['expiry_date']) ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($card['issue_date']) ?></td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full 
                                    <?php 
                                        if ($card['status'] === 'active') echo 'bg-green-100 text-green-800';
                                        elseif ($card['status'] === 'blocked' || $card['status'] === 'lost' || $card['status'] === 'stolen') echo 'bg-red-100 text-red-800';
                                        else echo 'bg-yellow-100 text-yellow-800'; // inactive
                                    ?>">
                                    <?= get_arabic_card_status($card['status']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="activate.php?id=<?= $card['card_id'] ?>" class="text-blue-600 hover:text-blue-800" title="تفعيل/تجميد" onclick="return confirm('هل أنت متأكد من تغيير حالة هذه البطاقة؟');">
                                    <i class="fas fa-toggle-on"></i>
                                </a>
                                <a href="reports.php?card_id=<?= $card['card_id'] ?>" class="text-purple-600 hover:text-purple-800" title="معاملات البطاقة">
                                    <i class="fas fa-receipt"></i>
                                </a>
                                </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد بطاقات مصرفية مصدرة لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';

// هذه الوظائف يمكن تضمينها في functions.php لتجنب التكرار


?>