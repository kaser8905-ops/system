<?php
// public/index.php
include_once __DIR__ . '/../includes/header.php';
if ($current_user === null) {
    // إذا كان current_user فارغاً (null)، فهذا يعني أن هناك خطأ ما في الجلسة أو في جلب بيانات المستخدم.
    // قم بتعيين رسالة خطأ وإعادة التوجيه إلى صفحة تسجيل الدخول.
    set_feedback_message('فشلت عملية التحقق من بيانات المستخدم. الرجاء تسجيل الدخول مرة أخرى.', 'error');
    redirect('login.php');
}
// هذا هو الجزء الذي ستقوم فيه بجلب البيانات من قاعدة البيانات وعرضها
// مثال: جلب الرصيد الإجمالي
// $conn هو كائن الاتصال بقاعدة البيانات من database.php
// تأكد من أن $current_user متاح هنا من header.php
if (isset($conn) && isset($current_user)) {
    // جلب الرصيد الإجمالي (كمثال)
    $stmt = $conn->prepare("SELECT SUM(balance) AS total_balance FROM accounts WHERE customer_id IN (SELECT customer_id FROM customers WHERE registered_by = ?)");
    $stmt->bind_param("i", $current_user['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $dashboard_data['total_balance'] = $result->fetch_assoc()['total_balance'] ?? 0;
    $stmt->close();

    // جلب عدد العملاء (كمثال)
    $stmt = $conn->prepare("SELECT COUNT(*) AS total_customers FROM customers WHERE registered_by = ?");
    $stmt->bind_param("i", $current_user['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $dashboard_data['total_customers'] = $result->fetch_assoc()['total_customers'] ?? 0;
    $stmt->close();

    // جلب أحدث التحويلات (كمثال)
    $stmt = $conn->prepare("SELECT t.*, a.account_number, c.first_name, c.last_name FROM transactions t JOIN accounts a ON t.account_id = a.account_id JOIN customers c ON a.customer_id = c.customer_id WHERE t.processed_by = ? ORDER BY transaction_date DESC LIMIT 4");
    $stmt->bind_param("i", $current_user['user_id']);
    $stmt->execute();
    $recent_transactions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

} else {
    $dashboard_data = [
        'total_balance' => 'N/A',
        'total_customers' => 'N/A',
        'transactions_today' => 'N/A',
        'loan_requests' => 'N/A'
    ];
    $recent_transactions = [];
}
?>

<div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">الرصيد الإجمالي</p>
                <h3 class="text-2xl font-bold text-green-600"><?= number_format($dashboard_data['total_balance'], 2) ?> <span class="text-sm">LYD</span></h3>
            </div>
            <div class="bg-green-100 p-3 rounded-full">
                <i class="fas fa-wallet text-green-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-green-600 mt-2"><i class="fas fa-arrow-up"></i> 12% عن الشهر الماضي</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">عدد العملاء</p>
                <h3 class="text-2xl font-bold text-blue-600"><?= number_format($dashboard_data['total_customers']) ?></h3>
            </div>
            <div class="bg-blue-100 p-3 rounded-full">
                <i class="fas fa-users text-blue-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-blue-600 mt-2"><i class="fas fa-arrow-up"></i> 5 عملاء جدد اليوم</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">التحويلات اليوم</p>
                <h3 class="text-2xl font-bold text-purple-600">78 <span class="text-sm">عملية</span></h3>
            </div>
            <div class="bg-purple-100 p-3 rounded-full">
                <i class="fas fa-exchange-alt text-purple-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-purple-600 mt-2"><i class="fas fa-arrow-down"></i> 2% عن الأمس</p>
    </div>
    
    <div class="bg-white p-6 rounded-xl shadow-sm card">
        <div class="flex items-center justify-between">
            <div>
                <p class="text-gray-500">طلبات القروض</p>
                <h3 class="text-2xl font-bold text-orange-600">15</h3>
            </div>
            <div class="bg-orange-100 p-3 rounded-full">
                <i class="fas fa-hand-holding-usd text-orange-600 text-xl"></i>
            </div>
        </div>
        <p class="text-sm text-orange-600 mt-2"><i class="fas fa-arrow-up"></i> 3 طلبات جديدة</p>
    </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2">
        <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">أحدث التحويلات</h2>
                <a href="transactions/list.php" class="text-green-600 hover:underline">عرض الكل</a>
            </div>
            
            <div class="space-y-4">
                <?php if (!empty($recent_transactions)): ?>
                    <?php foreach ($recent_transactions as $transaction): ?>
                        <div class="flex items-center justify-between p-3 hover:bg-gray-50 rounded-lg transition duration-200">
                            <div class="flex items-center space-x-3 space-x-reverse">
                                <div class="bg-purple-100 p-2 rounded-full">
                                    <i class="fas fa-exchange-alt text-purple-600"></i>
                                </div>
                                <div>
                                    <h4 class="font-medium">
                                        <?php 
                                            if ($transaction['transaction_type'] == 'transfer_out') {
                                                echo 'تحويل إلى ' . htmlspecialchars($transaction['first_name'] . ' ' . $transaction['last_name']);
                                            } elseif ($transaction['transaction_type'] == 'deposit') {
                                                echo 'إيداع نقدي';
                                            } elseif ($transaction['transaction_type'] == 'withdrawal') {
                                                echo 'سحب نقدي';
                                            } else {
                                                echo 'معاملة أخرى';
                                            }
                                        ?>
                                    </h4>
                                    <p class="text-xs text-gray-500"><?= format_date_time($transaction['transaction_date']) ?></p>
                                </div>
                            </div>
                            <div class="text-right">
                                <p class="font-bold <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? 'text-green-500' : 'text-red-500' ?>">
                                    <?= ($transaction['transaction_type'] == 'deposit' || $transaction['transaction_type'] == 'transfer_in') ? '+' : '-' ?> <?= number_format($transaction['amount'], 2) ?> LYD
                                </p>
                                <p class="text-xs text-gray-500">حساب رقم: <?= $transaction['account_number'] ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="text-center text-gray-500">لا توجد تحويلات حديثة لعرضها.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-xl shadow-sm card">
            <h2 class="text-xl font-bold text-gray-800 mb-6">إجراءات سريعة</h2>
            
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <a href="transactions/transfer.php" class="flex flex-col items-center justify-center p-4 bg-green-50 rounded-lg hover:bg-green-100 transition duration-200">
                    <div class="bg-green-100 p-3 rounded-full mb-2">
                        <i class="fas fa-exchange-alt text-green-600"></i>
                    </div>
                    <span class="text-sm font-medium">تحويل مالي</span>
                </a>
                
                <a href="payments/bill.php" class="flex flex-col items-center justify-center p-4 bg-blue-50 rounded-lg hover:bg-blue-100 transition duration-200">
                    <div class="bg-blue-100 p-3 rounded-full mb-2">
                        <i class="fas fa-mobile-alt text-blue-600"></i>
                    </div>
                    <span class="text-sm font-medium">دفع فاتورة</span>
                </a>
                
                <a href="transactions/qr_scan.php" class="flex flex-col items-center justify-center p-4 bg-purple-50 rounded-lg hover:bg-purple-100 transition duration-200">
                    <div class="bg-purple-100 p-3 rounded-full mb-2">
                        <i class="fas fa-qrcode text-purple-600"></i>
                    </div>
                    <span class="text-sm font-medium">مسح رمز</span>
                </a>
                
                <a href="loans/applications.php" class="flex flex-col items-center justify-center p-4 bg-orange-50 rounded-lg hover:bg-orange-100 transition duration-200">
                    <div class="bg-orange-100 p-3 rounded-full mb-2">
                        <i class="fas fa-hand-holding-usd text-orange-600"></i>
                    </div>
                    <span class="text-sm font-medium">طلب قرض</span>
                </a>
            </div>
        </div>
    </div>
    
    <div>
        <div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-xl font-bold text-gray-800">الحسابات</h2>
                <a href="accounts/list.php" class="text-green-600 hover:underline">إدارة</a>
            </div>
            
            <div class="space-y-4">
                <?php
                // جلب حسابات المستخدم (مثال)
                $user_accounts = [];
                if (isset($conn) && isset($current_user)) {
                    $stmt = $conn->prepare("SELECT a.*, at.type_name FROM accounts a JOIN account_types at ON a.account_type_id = at.type_id WHERE a.customer_id IN (SELECT customer_id FROM customers WHERE registered_by = ?)");
                    $stmt->bind_param("i", $current_user['user_id']);
                    $stmt->execute();
                    $user_accounts = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt->close();
                }
                
                if (!empty($user_accounts)):
                    foreach ($user_accounts as $account):
                        $bg_class = ($account['type_name'] === 'حساب جاري') ? 'from-green-500 to-green-600' : 'from-blue-500 to-blue-600';
                        $icon_class = ($account['type_name'] === 'حساب جاري') ? 'fas fa-wallet' : 'fas fa-piggy-bank';
                ?>
                    <div class="p-4 bg-gradient-to-r <?= $bg_class ?> rounded-lg text-white">
                        <div class="flex justify-between items-start">
                            <div>
                                <p class="text-sm"><?= htmlspecialchars($account['type_name']) ?></p>
                                <h3 class="text-xl font-bold"><?= number_format($account['balance'], 2) ?> LYD</h3>
                            </div>
                            <div class="bg-white bg-opacity-20 p-2 rounded-full">
                                <i class="<?= $icon_class ?>"></i>
                            </div>
                        </div>
                        <div class="flex justify-between items-center mt-4">
                            <span class="text-xs">**** <?= substr($account['account_number'], -4) ?></span>
                            <span class="text-xs"><?= strtoupper($account['currency']) ?></span>
                        </div>
                    </div>
                <?php 
                    endforeach;
                else: 
                ?>
                    <p class="text-center text-gray-500">لا توجد حسابات لعرضها.</p>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="bg-white p-6 rounded-xl shadow-sm card">
            <h2 class="text-xl font-bold text-gray-800 mb-6">حاسبة القروض</h2>
            
            <div class="space-y-4">
                <div>
                    <label for="loanAmount" class="block text-sm font-medium text-gray-700 mb-1">مبلغ القرض</label>
                    <div class="relative">
                        <input type="range" class="w-full h-2 bg-green-200 rounded-lg appearance-none cursor-pointer" min="1000" max="100000" step="1000" value="30000" id="loanAmount">
                        <div class="flex justify-between text-xs text-gray-500 mt-1">
                            <span>1,000</span>
                            <span>100,000</span>
                        </div>
                        <div class="mt-2">
                            <input type="text" class="w-full p-2 border border-gray-300 rounded-lg text-center font-bold" id="loanAmountValue" value="30,000 LYD" readonly>
                        </div>
                    </div>
                </div>
                
                <div>
                    <label for="loanTerm" class="block text-sm font-medium text-gray-700 mb-1">فترة السداد (شهور)</label>
                    <div class="relative">
                        <input type="range" class="w-full h-2 bg-green-200 rounded-lg appearance-none cursor-pointer" min="6" max="60" step="1" value="24" id="loanTerm">
                        <div class="flex justify-between text-xs text-gray-500 mt-1">
                            <span>6</span>
                            <span>60</span>
                        </div>
                        <div class="mt-2">
                            <input type="text" class="w-full p-2 border border-gray-300 rounded-lg text-center font-bold" id="loanTermValue" value="24 شهر" readonly>
                        </div>
                    </div>
                </div>
                
                <div class="p-4 bg-gray-50 rounded-lg mt-4">
                    <div class="flex justify-between mb-2">
                        <span class="text-gray-600">القسط الشهري:</span>
                        <span class="font-bold text-green-600" id="calculatedMonthlyPayment">1,450 LYD</span>
                    </div>
                    <div class="flex justify-between mb-2">
                        <span class="text-gray-600">إجمالي المبلغ:</span>
                        <span class="font-bold" id="calculatedTotalAmount">34,800 LYD</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-600">إجمالي الفائدة:</span>
                        <span class="font-bold" id="calculatedTotalInterest">4,800 LYD</span>
                    </div>
                </div>
                
                <button class="w-full bg-green-600 text-white py-2 rounded-lg font-medium mt-4 hover:bg-green-700 transition duration-300">
                    قدم طلب القرض الآن
                </button>
            </div>
        </div>
    </div>
</div>

<div class="bg-white p-6 rounded-xl shadow-sm mt-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">أحدث العملاء</h2>
        <a href="customers/list.php" class="text-green-600 hover:underline">عرض الكل</a>
    </div>
    
    <div class="overflow-x-auto">
        <table class="w-full table-auto">
            <thead>
                <tr class="text-gray-600 border-b">
                    <th class="text-right py-3 px-4">الاسم</th>
                    <th class="text-right py-3 px-4">رقم الحساب</th>
                    <th class="text-right py-3 px-4">نوع الحساب</th>
                    <th class="text-right py-3 px-4">الرصيد</th>
                    <th class="text-right py-3 px-4">تاريخ الإنشاء</th>
                    <th class="text-right py-3 px-4">الحالة</th>
                    <th class="text-right py-3 px-4">إجراءات</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                <?php
                // جلب أحدث العملاء (مثال)
                $recent_customers = [];
                if (isset($conn) && isset($current_user)) {
                    $stmt = $conn->prepare("SELECT c.*, a.account_number, at.type_name, a.balance FROM customers c LEFT JOIN accounts a ON c.customer_id = a.customer_id LEFT JOIN account_types at ON a.account_type_id = at.type_id WHERE c.registered_by = ? ORDER BY c.registration_date DESC LIMIT 3");
                    $stmt->bind_param("i", $current_user['user_id']);
                    $stmt->execute();
                    $recent_customers = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt->close();
                }

                if (!empty($recent_customers)):
                    foreach ($recent_customers as $customer):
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
                        <td class="py-4 px-4 text-gray-700"><?= $customer['account_number'] ? '**** ' . substr($customer['account_number'], -4) : 'لا يوجد' ?></td>
                        <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($customer['type_name'] ?? 'N/A') ?></td>
                        <td class="py-4 px-4 font-medium"><?= number_format($customer['balance'] ?? 0, 2) ?> LYD</td>
                        <td class="py-4 px-4 text-sm text-gray-500"><?= format_date($customer['registration_date']) ?></td>
                        <td class="py-4 px-4">
                            <span class="px-2 py-1 text-xs rounded-full <?= $status_class ?>"><?= get_customer_status_arabic($customer['status']) ?></span>
                        </td>
                        <td class="py-4 px-4">
                            <a href="customers/view.php?id=<?= $customer['customer_id'] ?>" class="text-green-600 hover:text-green-800">
                                <i class="fas fa-eye"></i>
                            </a>
                        </td>
                    </tr>
                <?php 
                    endforeach;
                else: 
                ?>
                    <tr>
                        <td colspan="7" class="py-4 px-4 text-center text-gray-500">لا توجد بيانات عملاء حديثة لعرضها.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
include_once __DIR__ . '/../includes/footer.php';
?>