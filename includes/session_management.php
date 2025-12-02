<?php
// includes/session_management.php

/**
 * وظيفة لبدء جلسة آمنة
 * تضمن إعدادات أمان أساسية للجلسة لمنع هجمات مثل تثبيت الجلسة (Session Fixation).
 */
function start_secure_session() {
    // تعيين خصائص ملفات تعريف الارتباط (Cookies) للجلسة
    // httponly: يمنع الوصول إلى ملف تعريف الارتباط عبر JavaScript (مهم للأمان)
    // secure: يضمن إرسال ملف تعريف الارتباط عبر HTTPS فقط (مهم في بيئة الإنتاج)
    // samesite: يمنع إرسال ملف تعريف الارتباط مع طلبات Cross-Site (مهم ضد CSRF)
    session_set_cookie_params([
        'httponly' => true,
        'secure'   => is_https(), // تحقق مما إذا كانت الصفحة تستخدم HTTPS
        'samesite' => 'Lax' // يمكن استخدام 'Strict' لأمان أعلى ولكن قد يسبب مشاكل في بعض حالات إعادة التوجيه
    ]);

    // بدء الجلسة إذا لم تكن قد بدأت بالفعل
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }

    // تجديد معرف الجلسة بانتظام لمنع هجمات تثبيت الجلسة (Session Fixation)
    // يتم التجديد عند تسجيل الدخول وعند مرور وقت معين (مثلاً كل 30 دقيقة)
    if (!isset($_SESSION['last_regenerate_time'])) {
        $_SESSION['last_regenerate_time'] = time();
        session_regenerate_id(true); // يولد معرف جلسة جديد ويحذف القديم
    } elseif (time() - $_SESSION['last_regenerate_time'] > 1800) { // 1800 ثانية = 30 دقيقة
        session_regenerate_id(true);
        $_SESSION['last_regenerate_time'] = time();
    }
}

/**
 * وظيفة للتحقق مما إذا كان الاتصال يستخدم HTTPS.
 * @return bool True إذا كان HTTPS، False بخلاف ذلك.
 */


// استدعاء وظيفة بدء الجلسة الآمنة تلقائياً عند تضمين هذا الملف
start_secure_session();

// ملاحظة: وظائف تسجيل الدخول (login) وتسجيل الخروج (logout) والتحقق من الصلاحيات
// موجودة في ملف auth.php، والتي تعتمد على هذه الجلسة.
// لا تقم بتكرار منطق auth.php هنا.
?>
