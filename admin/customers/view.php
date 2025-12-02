<?php
// admin/customers/view.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$customer_id = $_GET['id'] ?? null;
$customer_details = null;
$customer_accounts = [];
$customer_transactions = [];
$customer_loans = [];
$customer_cards = [];
$feedback_message = '';
$feedback_type = '';

if (!$customer_id || !filter_var($customer_id, FILTER_VALIDATE_INT)) {
    $feedback_message = 'معرف العميل غير صالح.';
    $feedback_type = 'error';
} else {
    // جلب تفاصيل العميل الأساسية
    $stmt = $conn->prepare("SELECT * FROM customers WHERE customer_id = ?");
    $stmt->bind_param("i", $customer_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $customer_details = $result->fetch_assoc();
    $stmt->close();

    if (!$customer_details) {
        $feedback_message = 'العميل غير موجود.';
        $feedback_type = 'error';
    } else {
        // جلب حسابات العميل
        $stmt = $conn->prepare("SELECT a.*, at.type_name FROM accounts a JOIN account_types at ON a.account_type_id = at.type_id WHERE a.customer_id = ? ORDER BY a.open_date DESC");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $customer_accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // جلب معاملات العميل
        $stmt = $conn->prepare("SELECT t.*, a.account_number FROM transactions t JOIN accounts a ON t.account_id = a.account_id WHERE a.customer_id = ? ORDER BY t.transaction_date DESC LIMIT 10");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $customer_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // جلب قروض العميل
        $stmt = $conn->prepare("SELECT * FROM loans WHERE customer_id = ? ORDER BY start_date DESC");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $customer_loans = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        // جلب بطاقات العميل
        $stmt = $conn->prepare("SELECT * FROM cards WHERE customer_id = ? ORDER BY issue_date DESC");
        $stmt->bind_param("i", $customer_id);
        $stmt->execute();
        $customer_cards = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">تفاصيل العميل: <?= htmlspecialchars($customer_details['first_name'] ?? '') . ' ' . htmlspecialchars($customer_details['last_name'] ?? '') ?></h1>

<?php if ($feedback_message): ?>
    <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
        <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
    </div>
<?php endif; ?>

<?php if ($customer_details): ?>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 mb-6">
        <div class="lg:col-span-1 bg-white p-6 rounded-xl shadow-sm card">
            <h2 class="text-xl font-bold text-gray-800 mb-4">معلومات أساسية</h2>
            <div class="space-y-3 text-gray-700">
                <p><strong>الاسم الكامل:</strong> <?= htmlspecialchars($customer_details['first_name'] . ' ' . $customer_details['last_name']) ?></p>
                <p><strong>الرقم الوطني:</strong> <?= htmlspecialchars($customer_details['national_id']) ?></p>
                <p><strong>تاريخ الميلاد:</strong> <?= format_date($customer_details['date_of_birth']) ?></p>
                <p><strong>رقم الهاتف:</strong> <?= htmlspecialchars($customer_details['phone_number']) ?></p>
                <p><strong>البريد الإلكتروني:</strong> <?= htmlspecialchars($customer_details['email']) ?></p>
                <p><strong>العنوان:</strong> <?= htmlspecialchars($customer_details['address']) ?></p>
                <p><strong>المدينة:</strong> <?= htmlspecialchars($customer_details['city']) ?></p>
                <p><strong>الحالة:</strong> <span class="px-2 py-1 text-xs rounded-full <?= $customer_details['status'] === 'active' ? 'bg-green-100 text-green-800' : ($customer_details['status'] === 'pending' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800') ?>"><?= get_customer_status_arabic($customer_details['status']) ?></span></p>
                <p><strong>تاريخ التسجيل:</strong> <?= format_date_time($customer_details['registration_date']) ?></p>
            </div>
            <div class="mt-6 flex justify-end">
                <a href="edit.php?id=<?= $customer_details['customer_id'] ?>" class="bg-blue-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-700 transition duration-300">
                    <i class="fas fa-edit ml-2"></i> تعديل بيانات العميل
                </a>
            </div>
        </div>

        <div class="lg:col-span-2 bg-white p-6 rounded-xl shadow-sm card">
            <h2 class="text-xl font-bold text-gray-800 mb-4">حسابات العميل</h2>
            <?php if (!empty($customer_accounts)): ?>
                <div class="space-y-4">
                    <?php foreach ($customer_accounts as $account): ?>
                        <div class="p-4 rounded-lg border border-gray-200">
                            <div class="flex justify-between items-center mb-2">
                                <h3 class="font-bold text-lg text-gray-800"><?= htmlspecialchars($account['type_name']) ?></h3>
                                <span class="px-2 py-1 text-xs rounded-full <?= $account['status'] === 'active' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>"><?= ($account['status'] === 'active') ? 'نشط' : 'مغلق/مجمد' ?></span>
                            </div>
                            <p class="text-gray-700"><strong>رقم الحساب:</strong> <?= htmlspecialchars($account['account_number']) ?></p>
                            <p class="text-gray-700"><strong>الرصيد:</strong> <span class="font-bold text-green-600"><?= number_format($account['balance'], 2) ?> LYD</span></p>
                            <p class="text-gray-700"><strong>تاريخ الفتح:</strong> <?= format_date($account['open_date']) ?></p>
                            <div class="mt-3 flex justify-end space-x-2 space-x-reverse">
                                <a href="../accounts/statements.php?account_id=<?= $account['account_id'] ?>" class="text-sm text-blue-600 hover:underline">كشف حساب</a>
                                <a href="../accounts/edit.php?id=<?= $account['account_id'] ?>" class="text-sm text-purple-600 hover:underline">تعديل الحساب</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <p class="text-center text-gray-500">لا توجد حسابات لهذا العميل.</p>
            <?php endif; ?>
            <div class="mt-6 text-center">
                <a href="../accounts/add.php?customer_id=<?= $customer_id ?>" class="bg-blue-500 text-white px-4 py-2 rounded-lg font-medium hover:bg-blue-600 transition duration-300">
                    <i class="fas fa-plus ml-2"></i> فتح حساب جديد
                </a>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">المعاملات الأخيرة</h2>
        <div class="overflow-x-auto">
            <?php if (!empty($customer_transactions)): ?>
                <table class="w-full table-auto text-right">
                    <thead>
                        <tr class="text-gray-600 border-b">
                            <th class="py-3 px-4">رقم الحساب</th>
                            <th class="py-3 px-4">النوع</th>
                            <th class="py-3 px-4">المبلغ</th>
                            <th class="py-3 px-4">التاريخ والوقت</th>
                            <th class="py-3 px-4">الوصف</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($customer_transactions as $transaction): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['account_number']) ?></td>
                                <td class="py-4 px-4 text-gray-700">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' ?>">
                                        <?= get_arabic_transaction_type($transaction['transaction_type']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 font-bold <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'text-green-600' : 'text-red-600' ?>">
                                    <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? '+' : '-' ?><?= number_format($transaction['amount'], 2) ?> LYD
                                </td>
                                <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($transaction['transaction_date']) ?></td>
                                <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($transaction['description']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-gray-500">لا توجد معاملات لهذا العميل.</p>
            <?php endif; ?>
            <div class="mt-6 text-center">
                <a href="../transactions/list.php?customer_id=<?= $customer_id ?>" class="text-green-600 hover:underline">عرض جميع المعاملات</a>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">القروض</h2>
        <div class="overflow-x-auto">
            <?php if (!empty($customer_loans)): ?>
                <table class="w-full table-auto text-right">
                    <thead>
                        <tr class="text-gray-600 border-b">
                            <th class="py-3 px-4">المبلغ</th>
                            <th class="py-3 px-4">الفائدة</th>
                            <th class="py-3 px-4">المدة (شهور)</th>
                            <th class="py-3 px-4">القسط الشهري</th>
                            <th class="py-3 px-4">الحالة</th>
                            <th class="py-3 px-4">تاريخ البدء</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($customer_loans as $loan): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-4 px-4 font-medium"><?= number_format($loan['loan_amount'], 2) ?> LYD</td>
                                <td class="py-4 px-4 text-gray-700"><?= $loan['interest_rate'] ?>%</td>
                                <td class="py-4 px-4 text-gray-700"><?= $loan['term_months'] ?></td>
                                <td class="py-4 px-4 font-medium"><?= number_format($loan['monthly_payment'], 2) ?> LYD</td>
                                <td class="py-4 px-4">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php 
                                            if ($loan['status'] === 'approved') echo 'bg-green-100 text-green-800';
                                            elseif ($loan['status'] === 'pending') echo 'bg-yellow-100 text-yellow-800';
                                            elseif ($loan['status'] === 'rejected') echo 'bg-red-100 text-red-800';
                                            else echo 'bg-gray-100 text-gray-800';
                                        ?>">
                                        <?= get_arabic_loan_status($loan['status']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($loan['start_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-gray-500">لا توجد قروض لهذا العميل.</p>
            <?php endif; ?>
            <div class="mt-6 text-center">
                <a href="../loans/applications.php?customer_id=<?= $customer_id ?>" class="text-green-600 hover:underline">عرض جميع طلبات القروض</a>
            </div>
        </div>
    </div>

    <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
        <h2 class="text-xl font-bold text-gray-800 mb-4">البطاقات المصدرة</h2>
        <div class="overflow-x-auto">
            <?php if (!empty($customer_cards)): ?>
                <table class="w-full table-auto text-right">
                    <thead>
                        <tr class="text-gray-600 border-b">
                            <th class="py-3 px-4">رقم البطاقة</th>
                            <th class="py-3 px-4">النوع</th>
                            <th class="py-3 px-4">تاريخ الانتهاء</th>
                            <th class="py-3 px-4">الحالة</th>
                            <th class="py-3 px-4">تاريخ الإصدار</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($customer_cards as $card): ?>
                            <tr class="hover:bg-gray-50">
                                <td class="py-4 px-4 text-gray-700">**** **** **** <?= substr(htmlspecialchars($card['card_number']), -4) ?></td>
                                <td class="py-4 px-4 text-gray-700"><?= get_arabic_card_type($card['card_type']) ?></td>
                                <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($card['expiry_date']) ?></td>
                                <td class="py-4 px-4">
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php 
                                            if ($card['status'] === 'active') echo 'bg-green-100 text-green-800';
                                            elseif ($card['status'] === 'blocked' || $card['status'] === 'lost' || $card['status'] === 'stolen') echo 'bg-red-100 text-red-800';
                                            else echo 'bg-yellow-100 text-yellow-800';
                                        ?>">
                                        <?= get_arabic_card_status($card['status']) ?>
                                    </span>
                                </td>
                                <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($card['issue_date']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-center text-gray-500">لا توجد بطاقات لهذا العميل.</p>
            <?php endif; ?>
            <div class="mt-6 text-center">
                <a href="../cards/requests.php?customer_id=<?= $customer_id ?>" class="text-green-600 hover:underline">إدارة طلبات البطاقات</a>
            </div>
        </div>
    </div>

<?php else: ?>
    <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4">
        <span class="block sm:inline">العميل المطلوب غير موجود أو حدث خطأ.</span>
    </div>
<?php endif; ?>

<?php
include_once __DIR__ . '/../../includes/footer.php';

?>