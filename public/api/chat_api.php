<?php
// public/api/chat_api.php
// هذا الملف هو نقطة النهاية (API Endpoint) للدردشة التلقائية للتعامل مع طلبات قاعدة البيانات.

// السماح بالوصول من أي مصدر (Cross-Origin Resource Sharing - CORS)
// في بيئة الإنتاج، يفضل تقييد هذا لاسم الدومين الخاص بك فقط لأسباب أمنية.
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// تضمين ملفات الإعدادات الأساسية
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/functions.php'; // يحتوي على الدوال المساعدة
require_once __DIR__ . '/../../includes/session_management.php'; // لضمان عمل الجلسات وتتبع حالة الدردشة
// require_once __DIR__ . '/../../config/auth.php'; // لم يعد يُستخدم get_current_user مباشرة لفرض تسجيل الدخول هنا

// التأكد من أن الطلب من نوع POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'طريقة الطلب غير مدعومة.']);
    exit();
}

// جلب البيانات المرسلة من JavaScript
$input_data = json_decode(file_get_contents('php://input'), true);

$user_message = $input_data['message'] ?? '';
// بما أن الدردشة لا تتطلب تسجيل دخول، $user_id من الجلسة غير مستخدم لمعرف العميل
// $user_id = $_SESSION['user_id'] ?? null; 

$response_data = ['status' => 'success', 'message' => '', 'next_state' => ''];
$lower_case_message = mb_strtolower($user_message, 'UTF-8');

// ----------------------------------------------------------------------
// إدارة حالة المحادثة في الجلسة (لضمان تدفق صحيح)
// ----------------------------------------------------------------------
// States:
// 'initial'                : بداية الدردشة أو بعد إعادة التعيين.
// 'awaiting_account_num'   : ننتظر من المستخدم يدخل رقم حساب.
// 'awaiting_service_choice_on_account': بعد التحقق من رقم الحساب، ننتظر اختيار خدمة على هذا الحساب.
// 'awaiting_general_service_choice': ننتظر اختيار خدمة عامة (للمستخدمين غير المرتبطين بحساب).
$chat_state = $_SESSION['chat_state'] ?? 'initial';
$selected_service_id = $_SESSION['selected_service_id'] ?? null;
$valid_account_number = $_SESSION['valid_account_number'] ?? null; // رقم الحساب الذي تم التحقق منه ووجد


// ----------------------------------------------------------------------
// منطق معالجة طلبات الدردشة
// ----------------------------------------------------------------------

// 1. معالجة طلب "بدء جديد" / "menu" لإعادة التعيين أو بدء المحادثة
if ($lower_case_message === 'بدء جديد' || $lower_case_message === 'menu' || $chat_state === 'initial') {
    $_SESSION['chat_state'] = 'awaiting_account_num'; // نبدأ دائماً بطلب رقم الحساب
    $_SESSION['selected_service_id'] = null;
    $_SESSION['valid_account_number'] = null;
    
    $response_data['message'] = "مرحباً بك في خدمة الدردشة الآلية لبنك الوحدة المصرفي! يرجى إدخال **رقم حسابك** للاستعلام عن خدماته:";
    $response_data['next_state'] = 'ask_account_number';
}
// 2. حالة انتظار رقم الحساب (awaiting_account_num) - الأولوية القصوى
elseif ($chat_state === 'awaiting_account_num') {
    $account_number_input = filter_var($user_message, FILTER_SANITIZE_NUMBER_INT);

    if (empty($account_number_input) || !preg_match('/^\d{10,20}$/', $account_number_input)) {
        $response_data['message'] = "رقم حساب غير صالح. يرجى إدخال رقم حساب صحيح (أرقام فقط، من 10 إلى 20 رقم).";
        $response_data['next_state'] = 'ask_account_number';
    } else {
        // التحقق من وجود رقم الحساب ونشاطه (بدون ربطه بـ user_id أو registered_by)
        $stmt_check_account = $conn->prepare("SELECT account_id, customer_id, account_number, status FROM accounts WHERE account_number = ?");
        $stmt_check_account->bind_param("s", $account_number_input);
        $stmt_check_account->execute();
        $result_check_account = $stmt_check_account->get_result();
        $account_details = $result_check_account->fetch_assoc();
        $stmt_check_account->close();

        if (!$account_details) {
            $response_data['message'] = "عذراً، رقم الحساب **{$account_number_input}** غير موجود. يرجى التأكد من الرقم.";
            $response_data['next_state'] = 'ask_account_number'; // إعادة طلب رقم الحساب
        } else {
            if ($account_details['status'] !== 'active') {
                $response_data['message'] = "الحساب رقم **{$account_number_input}** غير نشط حالياً (" . get_arabic_account_status($account_details['status']) . "). لا يمكن الاستعلام عنه.";
                $response_data['next_state'] = 'ask_account_number'; // إعادة طلب رقم الحساب
            } else {
                // رقم الحساب صحيح وموجود ونشط
                $_SESSION['valid_account_number'] = $account_number_input; // تخزين رقم الحساب الذي تم التحقق منه
                $_SESSION['chat_state'] = 'awaiting_service_choice_on_account'; // الآن ننتظر اختيار خدمة على هذا الحساب
                
                $response_data['message'] = "شكراً! رقم حسابك **{$account_number_input}** صحيح ونشط. يرجى اختيار الخدمة التي ترغب بها على هذا الحساب:";
                $response_data['next_state'] = 'ask_service_choice_on_account'; // إظهار قائمة الخدمات للحساب
            }
        }
    }
}
// 3. حالة انتظار اختيار الخدمة على الحساب (awaiting_service_choice_on_account)
elseif ($chat_state === 'awaiting_service_choice_on_account') {
    if (!$valid_account_number) { // لو مفيش رقم حساب تم التحقق منه، نرجع نطلب رقم الحساب
        $_SESSION['chat_state'] = 'initial'; // إعادة تهيئة
        $response_data['message'] = "يبدو أنك لم تُدخل رقم حساب بعد. يرجى البدء من جديد وإدخال رقم حسابك.";
        $response_data['next_state'] = 'ask_account_number';
    } else {
        $service_choice_num = filter_var($user_message, FILTER_VALIDATE_INT);

        // تعديل أرقام الخدمات هنا لتتناسب مع الـ options_after_account_verified في JS (1-4 للحساب, 5: كلمة مرور, 6: فروع, 7: موظف)
        if (empty($service_choice_num) || !in_array($service_choice_num, [1, 2, 3, 4, 5, 6, 7])) { 
            $response_data['message'] = "اختيار غير صالح. يرجى إدخال رقم الخدمة من 1 إلى 7 للحساب المحدد أو للخدمات العامة.";
            $response_data['next_state'] = 'ask_service_choice_on_account'; // إعادة طلب الاختيار
        } else {
            $_SESSION['selected_service_id'] = $service_choice_num;
            $_SESSION['chat_state'] = 'handling_service'; // جاهز لمعالجة الخدمة

            // تمرير $valid_account_number إلى دالة المعالجة
            handle_service_request($service_choice_num, $valid_account_number, $conn, $response_data);
            
            // بعد معالجة الخدمة، نعود لانتظار اختيار خدمة جديدة على نفس الحساب
            $_SESSION['chat_state'] = 'awaiting_service_choice_on_account'; 
            $response_data['next_state'] = 'show_options_after_service'; // لإظهار الخيارات مرة أخرى
        }
    }
}
// 4. حالة معالجة الخدمة (هذه الحالة تُنفذ بواسطة handle_service_request)
// هذا الجزء من الكود لا يجب أن يتم الوصول إليه مباشرة من رسالة المستخدم، بل من المنطق أعلاه.
// إذا وصل هنا، فهذا يعني أن منطق الحالات في الجلسة قد يكون غير متسق.
else {
    // إعادة تعيين حالة الدردشة إذا حدث خطأ غير متوقع
    $_SESSION['chat_state'] = 'initial';
    $_SESSION['selected_service_id'] = null;
    $_SESSION['valid_account_number'] = null;
    $response_data['message'] = "عذراً، حدث خطأ في نظام الدردشة. سأعيد تشغيل المحادثة.";
    $response_data['next_state'] = 'ask_account_number'; // العودة لنقطة البداية (طلب رقم حساب)
}


// ----------------------------------------------------------------------
// دالة مساعدة لمعالجة طلبات الخدمة الفعلية (تُستدعى حسب الحالة)
// ----------------------------------------------------------------------
// هذه الدالة لا تتطلب user_id أو current_user_logged_in، تعتمد فقط على رقم الحساب (إذا كانت الخدمة تتطلبه).
function handle_service_request($service_id, $account_number, $conn, &$response_data) {
    switch ($service_id) {
        case 1: // استعلام عن الحسابات (الرصيد)
            $stmt = $conn->prepare("SELECT a.balance, a.currency, a.account_number FROM accounts a WHERE a.account_number = ? AND a.status = 'active'");
            $stmt->bind_param("s", $account_number);
            $stmt->execute();
            $result = $stmt->get_result();
            $account_info = $result->fetch_assoc();
            $stmt->close();

            if ($account_info) {
                $response_data['message'] = "رصيد حسابك رقم **{$account_number}** هو: " . format_currency($account_info['balance'], $account_info['currency']) . ".";
            } else {
                $response_data['message'] = "لم نتمكن من العثور على رصيد لحساب رقم {$account_number} أو أنه غير نشط.";
            }
            break;

        case 2: // خدمات القروض
            $stmt = $conn->prepare("SELECT loan_amount, status, monthly_payment, start_date FROM loans WHERE account_id IN (SELECT account_id FROM accounts WHERE account_number = ?) ORDER BY application_date DESC LIMIT 1");
            $stmt->bind_param("s", $account_number);
            $stmt->execute();
            $result = $stmt->get_result();
            $loan = $result->fetch_assoc();
            $stmt->close();

            if ($loan) {
                $status_arabic = get_arabic_loan_status($loan['status']);
                $response_data['message'] = "آخر قرض مرتبط بحساب رقم **{$account_number}**:\n- المبلغ: " . format_currency($loan['loan_amount'], 'LYD') . "\n- الحالة: {$status_arabic}\n- القسط الشهري: " . format_currency($loan['monthly_payment'], 'LYD') . "\n- تاريخ البدء: " . format_date($loan['start_date']);
            } else {
                $response_data['message'] = "لا توجد قروض مسجلة لحساب رقم {$account_number}.";
            }
            break;

        case 3: // خدمات البطاقات
            $stmt = $conn->prepare("SELECT card_type, status, expiry_date FROM cards WHERE account_id IN (SELECT account_id FROM accounts WHERE account_number = ?) ORDER BY issue_date DESC LIMIT 1");
            $stmt->bind_param("s", $account_number);
            $stmt->execute();
            $result = $stmt->get_result();
            $card = $result->fetch_assoc();
            $stmt->close();

            if ($card) {
                $type_arabic = get_arabic_card_type($card['card_type']);
                $status_arabic = get_arabic_card_status($card['status']);
                $response_data['message'] = "بيانات البطاقة المرتبطة بحساب رقم **{$account_number}**:\n- النوع: {$type_arabic}\n- الحالة: {$status_arabic}\n- تاريخ الانتهاء: " . format_date($card['expiry_date']);
            } else {
                $response_data['message'] = "لا توجد بطاقات مسجلة لحساب رقم {$account_number}.";
            }
            break;

        case 4: // آخر المعاملات (خدمة جديدة على الحساب)
            $stmt = $conn->prepare("SELECT t.transaction_type, t.amount, t.transaction_date FROM transactions t JOIN accounts a ON t.account_id = a.account_id WHERE a.account_number = ? ORDER BY t.transaction_date DESC LIMIT 3");
            $stmt->bind_param("s", $account_number);
            $stmt->execute();
            $result = $stmt->get_result();
            $transactions = $result->fetch_all(MYSQLI_ASSOC);
            $stmt->close();

            if (!empty($transactions)) {
                $msg = "آخر 3 معاملات لحسابك رقم **{$account_number}** هي:\n";
                foreach ($transactions as $trans) {
                    $type = get_arabic_transaction_type($trans['transaction_type']);
                    $amount_display = ($trans['transaction_type'] == 'deposit' || $trans['transaction_type'] == 'transfer_in' || $trans['transaction_type'] == 'interest_credit') ? '+' : '-';
                    $amount_display .= number_format($trans['amount'], 2) . ' LYD';
                    $msg .= "- {$type} بمبلغ {$amount_display} بتاريخ " . format_date_time($trans['transaction_date']) . "\n";
                }
                $response_data['message'] = $msg;
            } else {
                $response_data['message'] = "لا توجد معاملات حديثة لحساب رقم {$account_number}.";
            }
            break;

        case 5: // تغيير/إعادة تعيين كلمة المرور (إرشاد عام)
            $response_data['message'] = "لتغيير كلمة المرور، يرجى ملاحظة أن هذه الخدمة تتطلب تسجيل دخولك للموقع. يرجى الذهاب إلى **صفحة ملفك الشخصي** بعد تسجيل الدخول. إذا نسيت كلمة المرور، يرجى الضغط على **'هل نسيت كلمة المرور؟'** في صفحة تسجيل الدخول واتباع التعليمات.";
            break;

        case 6: // فروع البنك ومواعيد العمل (معلومات عامة)
            $response_data['message'] = "للاستعلام عن فروع البنك ومواعيد العمل:\n  - يمكنك زيارة **صفحة 'المواقع والفروع'** على موقعنا الإلكتروني.\n  - مواعيد العمل الرسمية من الأحد إلى الخميس، من الساعة 9:00 صباحاً إلى 3:00 مساءً.";
            break;

        case 7: // تحدث مع موظف (تحويل)
            $response_data['message'] = "جارٍ تحويلك إلى أحد ممثلي خدمة العملاء. الرجاء الانتظار قليلاً وسيقوم أحد الموظفين بالرد عليك قريباً.\n\nيمكنك أيضاً الاتصال بنا مباشرة على الرقم 16100.";
            break;

        default:
            $response_data['message'] = "خدمة غير معروفة. يرجى اختيار أحد الأرقام (1-7).";
            break;
    }
}

echo json_encode($response_data);
?>