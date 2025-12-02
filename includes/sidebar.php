<?php
// includes/sidebar.php
// هذا الملف يقوم ببناء الشريط الجانبي (Sidebar) بناءً على دور المستخدم الحالي.

// المتغيرات التالية يجب أن تكون مُعرّفة ومتاحة من includes/header.php:
// $user_role        : دور المستخدم الحالي ('admin' أو 'staff').
// $user_full_name   : الاسم الكامل للمستخدم.
// $user_image       : رابط صورة المستخدم.
// $current_page     : اسم الملف الحالي (مثال: 'index.php').
// $current_dir      : اسم المجلد الحالي (مثال: 'admin' أو 'customers').
// $parent_dir       : اسم المجلد الأب (مثال: 'admin' إذا كان الحالي 'users').

$sidebar_menu = [];

// تحديد عناصر القائمة بناءً على دور المستخدم
if (isset($user_role)) { // التأكد من أن $user_role مُعرفة
    if ($user_role === 'admin') {
        $sidebar_menu = [
            ['link' => '/bank-system/admin/index.php', 'icon' => 'fas fa-home', 'text' => 'الرئيسية', 'base_name' => 'index'],
            ['link' => '/bank-system/admin/users/list.php', 'icon' => 'fas fa-users', 'text' => 'المستخدمين', 'base_name' => 'users'],
            ['link' => '/bank-system/admin/customers/list.php', 'icon' => 'fas fa-user-friends', 'text' => 'العملاء', 'base_name' => 'customers'],
            ['link' => '/bank-system/admin/accounts/list.php', 'icon' => 'fas fa-wallet', 'text' => 'الحسابات', 'base_name' => 'accounts'],
            ['link' => '/bank-system/admin/transactions/list.php', 'icon' => 'fas fa-exchange-alt', 'text' => 'المعاملات', 'base_name' => 'transactions'],
            ['link' => '/bank-system/admin/loans/list.php', 'icon' => 'fas fa-hand-holding-usd', 'text' => 'القروض', 'base_name' => 'loans'],
            ['link' => '/bank-system/admin/cards/list.php', 'icon' => 'fas fa-credit-card', 'text' => 'البطاقات', 'base_name' => 'cards'],
            ['link' => '/bank-system/admin/reports/index.php', 'icon' => 'fas fa-chart-line', 'text' => 'التقارير', 'base_name' => 'reports'],
            ['link' => '/bank-system/admin/settings/system.php', 'icon' => 'fas fa-cog', 'text' => 'الإعدادات', 'base_name' => 'settings'],
        ];
    } elseif (isset($user_role) && $user_role === 'staff') { // تأكد من $user_role هنا أيضاً
        $sidebar_menu = [
            ['link' => '/bank-system/staff/index.php', 'icon' => 'fas fa-home', 'text' => 'الرئيسية', 'base_name' => 'index'],
            ['link' => '/bank-system/staff/customers/list.php', 'icon' => 'fas fa-user-friends', 'text' => 'العملاء', 'base_name' => 'customers'],
            ['link' => '/bank-system/staff/accounts/list.php', 'icon' => 'fas fa-wallet', 'text' => 'الحسابات', 'base_name' => 'accounts'],
            ['link' => '/bank-system/staff/transactions/deposit.php', 'icon' => 'fas fa-plus', 'text' => 'إيداع', 'base_name' => 'transactions'],
            ['link' => '/bank-system/staff/transactions/withdrawal.php', 'icon' => 'fas fa-minus', 'text' => 'سحب', 'base_name' => 'transactions'],
            ['link' => '/bank-system/staff/transactions/transfer.php', 'icon' => 'fas fa-exchange-alt', 'text' => 'تحويل', 'base_name' => 'transactions'],
            ['link' => '/bank-system/staff/loans/applications.php', 'icon' => 'fas fa-hand-holding-usd', 'text' => 'طلبات القروض', 'base_name' => 'loans'],
            ['link' => '/bank-system/staff/profile.php', 'icon' => 'fas fa-user-circle', 'text' => 'ملفي الشخصي', 'base_name' => 'profile'],
        ];
    }
}

// هذه المتغيرات يتم تحديدها في header.php
if (!isset($current_page)) {
    $current_page = basename($_SERVER['PHP_SELF']);
    $current_dir = basename(dirname($_SERVER['PHP_SELF']));
    $parent_dir = basename(dirname(dirname($_SERVER['PHP_SELF'])));
}

?>
<aside class="fixed z-40 w-64 bg-white shadow-md h-screen sticky top-0 pt-4 sidebar transition-all duration-300 transform hidden -translate-x-full md:block md:relative md:translate-x-0" id="sidebar">
    <div class="p-4">
        <div class="flex items-center space-x-2 space-x-reverse mb-8 user-info">
            <img src="<?= $user_image ?? 'https://randomuser.me/api/portraits/men/32.jpg' ?>" alt="User" class="w-10 h-10 rounded-full border-2 border-green-500">
            <div>
                <h3 class="font-bold text-gray-800"><?= $user_full_name ?? 'مستخدم' ?></h3>
                <p class="text-xs text-gray-500"><?= (isset($user_role) && $user_role === 'admin') ? 'مسؤول' : 'موظف' ?></p>
            </div>
        </div>
        
        <nav>
            <ul class="space-y-2">
                <?php foreach ($sidebar_menu as $item): ?>
                    <?php
                    $is_active = false;
                    $item_link_parts = explode('/', $item['link']);
                    $item_link_last_part = end($item_link_parts);
                    $item_dir_from_link = (count($item_link_parts) > 2) ? $item_link_parts[count($item_link_parts) - 2] : '';

                    // التحقق من النشاط بناءً على اسم المجلد الحالي واسم الوحدة في القائمة
                    if ($item['base_name'] === $current_dir) {
                        $is_active = true;
                    } 
                    // معالجة خاصة لروابط الـ index (dashboard) لما يكون في مجلد الـ root بتاع الدور
                    elseif ($current_page === 'index.php') {
                        // لو المستخدم مسؤول وفي لوحة تحكم المسؤول (admin/index.php)
                        if (isset($user_role) && $user_role === 'admin' && $item['link'] === '../admin/index.php') {
                            $is_active = true;
                        }
                        // لو المستخدم موظف وفي لوحة تحكم الموظف (staff/index.php)
                        elseif (isset($user_role) && $user_role === 'staff' && $item['link'] === '../staff/index.php') {
                            $is_active = true;
                        }
                        // لو في public/index.php (صفحة تسجيل الدخول الرئيسية)
                        elseif ($current_dir === 'public' && $item['base_name'] === 'index') {
                            $is_active = true;
                        }
                    }
                    ?>
                    <li>
                        <a href="<?= $item['link'] ?>" class="flex items-center space-x-2 space-x-reverse p-3 rounded-lg <?= $is_active ? 'bg-green-100 text-green-700' : 'hover:bg-gray-100 text-gray-700' ?> nav-item">
                            <i class="<?= $item['icon'] ?>"></i>
                            <span class="nav-item-text"><?= $item['text'] ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>
        
        <div class="mt-8 quick-help">
            <div class="bg-green-50 p-4 rounded-lg">
                <h4 class="font-bold text-green-700 mb-2">مساعدة سريعة</h4>
                <p class="text-sm text-gray-600 mb-3">هل تحتاج إلى مساعدة؟ فريق الدعم لدينا متاح على مدار الساعة</p>
                <button class="bg-green-600 text-white px-4 py-2 rounded-lg text-sm w-full hover:bg-green-700 transition duration-300">
                    تواصل معنا
                </button>
            </div>
        </div>
    </div>
</aside>