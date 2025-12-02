<?php
// includes/header.php


// includes/header.php

// الترتيب الصحيح للتضمين
require_once __DIR__ . '/../config/database.php';   // 1. اتصال قاعدة البيانات أولاً
require_once __DIR__ . '/../config/functions.php';   // 2. الوظائف الأساسية المساعدة (بما في ذلك is_https())
require_once __DIR__ . '/session_management.php';  
// includes/header.php

// تعيين قيمة افتراضية للمتغير $is_login_page
// هذا يحل مشكلة التحذير Undefined variable
$is_login_page = false;

// ... (باقي كود header.php كما هو، بداية من require_once __DIR__ . '/../config/database.php';) ...
$_SESSION['test_session_variable'] = 'الجلسة تعمل!';
error_log("Session ID: " . session_id());
error_log("CSRF Token in Session: " . ($_SESSION['csrf_token'] ?? 'غير موجود'));
error_log("CSRF Token in Form: " . ($_POST['csrf_token'] ?? 'غير موجود'));
// نهاية كود الاختبار المؤقت

$page_feedback_message = get_and_clear_feedback_message();
// ...
require_once __DIR__ . '/../config/auth.php';       // 4. وظائف المصادقة (تعتمد على الجلسات وقاعدة البيانات والوظائف الأخرى)
$csrf_token = generate_csrf_token(); 
$page_feedback_message = get_and_clear_feedback_message();
// ... بقية كود includes/header.php ...

// التحقق من تسجيل الدخول قبل عرض أي محتوى (باستثناء صفحة تسجيل الدخول نفسها)
// تأكد أن هذا الجزء لا يعمل في صفحة login.php
if (!isset($is_login_page) || !$is_login_page) {
    if (!is_logged_in()) {
        redirect('login.php'); // وظيفة redirect يجب أن تكون في functions.php
    }
    // جلب معلومات المستخدم المسجل دخول حاليا
    $current_user = app_get_current_user(); // وظيفة get_current_user يجب أن تكون في functions.php
    $user_full_name = $current_user['full_name'] ?? 'مستخدم';
    $user_role = $current_user['role'] ?? 'زائر';
    $user_image = 'https://randomuser.me/api/portraits/men/32.jpg'; // يمكن جلبها من قاعدة البيانات
}

// يمكن إضافة منطق لجلب البيانات الخاصة بالرأس مثل الإشعارات، لكن سنبقيها بسيطة هنا.
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, minimum-scale=1.0, maximum-scale=1.0, user-scalable=no, shrink-to-fit=no">
    <title>نظام الوحدة المصرفي - Wahda Bank</title>
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/custom-animations.css">

    <style>
        /* كود CSS الخاص بك من index.php يوضع هنا */
        @import url('https://fonts.googleapis.com/css2?family=Tajawal:wght@400;500;700;900&display=swap');
        
        :root {
            --primary: #39d139;
            --primary-dark: #49d449;
            --secondary: #34495e;
            --light: #ecf0f1;
            --dark: #2c3e50;
            --danger: #e74c3c;
            --warning: #f39c12;
        }
        
        body {
            font-family: 'Tajawal', sans-serif;
            background-color: #f7fafc;
        }
        
        .sidebar {
            transition: all 0.3s ease;
            overflow-y: auto;
            -webkit-overflow-scrolling: touch;
        }
        /* Desktop and tablet styles */
        @media (min-width: 768px) {
            .sidebar:not(.collapsed) {
                width: 16rem;
            }
            
            .sidebar.collapsed {
                width: 4rem;
                overflow: hidden;
            }
            .sidebar.collapsed .nav-item-text,
            .sidebar.collapsed .user-info,
            .sidebar.collapsed .quick-help {
                opacity: 0;
                width: 0;
                height: 0;
                margin: 0;
                padding: 0;
                visibility: hidden;
                transition: all 0.3s ease;
            }
            .sidebar.collapsed .nav-item i {
                margin-left: 0;
                margin-right: 0;
            }
            .sidebar.collapsed .nav-item {
                justify-content: center;
                padding-left: 0;
                padding-right: 0;
            }
        }
        /* Mobile styles - Enhanced */
        @media (max-width: 767px) {
            html {
                -webkit-text-size-adjust: 100%;
                -ms-text-size-adjust: 100%;
                touch-action: manipulation;
                overflow-x: hidden;
                width: 100%;
                height: 100%;
            }
            
            body {
                overflow-x: hidden;
                width: 100%;
                min-height: 100%;
                -webkit-overflow-scrolling: touch;
                overscroll-behavior-y: none;
            }
            
            .sidebar {
                position: fixed;
                width: 85%;
                right: -100%;
                top: 0;
                height: 100vh;
                z-index: 1000;
                transition: transform 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                will-change: transform;
                backface-visibility: hidden;
                transform: translateZ(0);
                -webkit-overflow-scrolling: touch;
                overflow-y: auto;
            }
            
            .sidebar.open {
                right: 0;
                transform: translateX(-100%);
                box-shadow: -5px 0 15px rgba(0,0,0,0.1);
            }
            
            /* Prevent layout shifts */
            #app {
                position: relative;
                overflow: hidden;
            }
            
            /* Better tap targets */
            button, a, [role="button"] {
                min-width: 44px;
                min-height: 44px;
            }
            
            /* Disable zoom on inputs */
            input, select, textarea {
                font-size: 16px !important;
                touch-action: manipulation;
            }
            
            /* Better scrolling */
            .overflow-x-auto {
                -webkit-overflow-scrolling: touch;
            }
            
            /* Hide desktop toggle on mobile */
            #desktop-sidebar-toggle {
                display: none !important;
            }
        }
        
        .sidebar:hover {
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }
        
        /* Prevent unwanted mobile behaviors */
        * {
            -webkit-tap-highlight-color: transparent;
            -webkit-touch-callout: none;
        }
        
        /* Better scrolling experience */
        html {
            scroll-behavior: smooth;
            overscroll-behavior-y: contain;
            height: 100%;
        }
        
        /* Fix for iOS viewport height */
        @supports (-webkit-touch-callout: none) {
            .h-screen {
                height: -webkit-fill-available !important;
            }
            body {
                overscroll-behavior-y: none;
            }
        }
        
        .card {
            transition: all 0.3s ease;
            transform: translateY(0);
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .btn-primary {
            background-color: var(--primary);
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
        }
        
        .chat-bubble {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0% {
                box-shadow: 0 0 0 0 rgba(46, 204, 113, 0.7);
            }
            70% {
                box-shadow: 0 0 0 10px rgba(46, 204, 113, 0);
            }
            100% {
                box-shadow: 0 0 0 0 rgba(46, 204, 113, 0);
            }
        }
        
        .floating {
            animation: floating 3s ease-in-out infinite;
        }
        
        @keyframes floating {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-10px); }
            100% { transform: translateY(0px); }
        }
        
        .slide-in {
            animation: slideIn 0.5s ease-out forwards;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
    </style>
</head>
<body class="bg-gray-100" id="app" style="overflow-x: hidden;">
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="container mx-auto px-4">
            <div class="flex justify-between items-center py-4">
                <div class="flex items-center">
                    <img src="https://wahda.ly/img/brand-logo.672f5ad3.png" alt="Wahda Bank Logo" class="h-12">
                </div>
                
                <div class="flex items-center space-x-4 space-x-reverse">
                    <button id="desktop-sidebar-toggle" class="hidden md:block text-gray-800 hover:text-green-600 focus:outline-none">
                        <i class="fas fa-bars text-xl"></i>
                    </button>
               <div class="relative group">
    <button class="flex items-center space-x-2 space-x-reverse">
        <img src="<?= $user_image ?>" alt="User" class="w-10 h-10 rounded-full border-2 border-green-500">
        <span class="hidden md:inline text-gray-700 font-medium"><?= $user_full_name ?></span>
        <i class="fas fa-chevron-down text-sm text-gray-600"></i>
    </button>
    
    <div class="absolute hidden group-hover:block right-0 bg-white rounded-md shadow-lg py-1 z-50"
         style="top: 100%; margin-top: -8px; width: 224px;"> <?php if (isset($user_role) && $user_role === 'admin'): ?>
            <a href="/bank-system/admin/profile.php" class="block px-4 py-2 text-gray-800 hover:bg-green-100">الحساب الشخصي</a>
            <a href="/bank-system/admin/settings/system.php" class="block px-4 py-2 text-gray-800 hover:bg-green-100">الإعدادات</a>
        <?php elseif (isset($user_role) && $user_role === 'staff'): ?>
            <a href="/bank-system/staff/profile.php" class="block px-4 py-2 text-gray-800 hover:bg-green-100">الحساب الشخصي</a>
        <?php endif; ?>
        <a href="../public/logout.php" class="block px-4 py-2 text-gray-800 hover:bg-green-100">تسجيل الخروج</a>
    </div>
</div>
                    </div>
                    
                    <div class="flex items-center space-x-4 space-x-reverse">
                        <button class="md:hidden text-gray-800 focus:outline-none" id="sidebar-toggle">
                            <i class="fas fa-bars text-xl"></i>
                        </button>
                        <button class="md:hidden text-gray-800 focus:outline-none" id="mobile-menu-button">
                            <i class="fas fa-ellipsis-h text-xl"></i>
                        </button>
                    </div>
                </div>
            </div>
            
            
<div class="md:hidden hidden" id="mobile-menu">
    <div class="px-2 pt-2 pb-3 space-y-1 sm:px-3">
        <?php
// ... (تضمينات الملفات) ...
// كود الاختبار المؤقت
error_log("Header: is_login_page = " . var_export($is_login_page, true));
error_log("Header: is_logged_in() = " . var_export(is_logged_in(), true));
if (isset($_SESSION['user_id'])) {
     error_log("Header: SESSION[user_id] = " . $_SESSION['user_id']);
     error_log("Header: SESSION[role] = " . ($_SESSION['role'] ?? 'غير موجود'));
}
error_log("Header: current_user (after get_current_user) = " . var_export($current_user, true));
error_log("Header: user_role (final) = " . var_export($user_role, true));
// نهاية كود الاختبار المؤقت
?>
        <?php 
        // تأكد أن $user_role معرفة قبل استخدامها.
        // إذا لم تكن معرفة، لن يتم عرض أي شيء.
        if (isset($user_role)): 
            if ($user_role === 'admin'): ?>
                <a href="/bank-system/admin/index.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الرئيسية</a>
                <a href="/bank-system/admin/users/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">المستخدمين</a>
                <a href="/bank-system/admin/customers/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">العملاء</a>
                <a href="/bank-system/admin/accounts/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الحسابات</a>
                <a href="/bank-system/admin/transactions/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">المعاملات</a>
                <a href="/bank-system/admin/loans/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">القروض</a>
                <a href="/bank-system/admin/cards/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">البطاقات</a>
                <a href="/bank-system/admin/reports/index.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">التقارير</a>
                <a href="/bank-system/admin/settings/system.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الإعدادات</a>
                <a href="/bank-system/admin/contact_support.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الدعم</a>
            <?php elseif ($user_role === 'staff'): ?>
                <a href="/bank-system/staff/index.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الرئيسية</a>
                <a href="/bank-system/staff/customers/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">العملاء</a>
                <a href="/bank-system/staff/accounts/list.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الحسابات</a>
                <a href="/bank-system/staff/transactions/deposit.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">إيداع</a>
                <a href="/bank-system/staff/transactions/withdrawal.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">سحب</a>
                <a href="/bank-system/staff/transactions/transfer.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">تحويل</a>
                <a href="/bank-system/staff/loans/applications.php" class="block px-3 py-2 text-gray-800 hover:text-green-100">طلبات القروض</a>
                <a href="/bank-system/staff/profile.php" class="block px-3 py-2 text-gray-800 hover:text-green-100">ملفي الشخصي</a>
                <a href="/bank-system/staff/contact_support.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">الدعم</a>
            <?php endif; ?>
        <?php else: // حالة افتراضية أو للمستخدمين غير المسجلين دخولهم (وهم على الأرجح لن يروا هذه القائمة أصلاً) ?>
            <a href="/bank-system/public/login.php" class="block px-3 py-2 text-gray-800 hover:text-green-600">تسجيل الدخول</a>
        <?php endif; ?>
    </div>
</div>
</div>
            </div>
        </div>
    </nav>
    <div class="flex">
        <?php include_once 'sidebar.php'; // تضمين الشريط الجانبي ?>
        <main class="flex-1 p-6">