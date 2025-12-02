<?php


function format_date($date_string) {
    if (empty($date_string) || $date_string === '0000-00-00' || $date_string === '0000-00-00 00:00:00' || !strtotime($date_string)) {
        return 'غير محدد';
    }
    return (new DateTime($date_string))->format('Y/m/d');
}

function format_date_time($date_string) {
    if (empty($date_string) || $date_string === '0000-00-00' || $date_string === '0000-00-00 00:00:00' || !strtotime($date_string)) {
        return 'غير محدد';
    }
    return (new DateTime($date_string))->format('Y/m/d H:i');
}

function format_currency($amount, $currency = 'LYD', $decimals = 2) {
    if (!is_numeric($amount)) {
        return 'N/A';
    }
    if (extension_loaded('intl')) {
        $formatter = new NumberFormatter('ar-EG', NumberFormatter::CURRENCY);
        $formatter->setAttribute(NumberFormatter::MIN_FRACTION_DIGITS, $decimals);
        $formatter->setAttribute(NumberFormatter::MAX_FRACTION_DIGITS, $decimals);
        return $formatter->formatCurrency($amount, $currency);
    } else {
        return number_format($amount, $decimals) . ' ' . $currency;
    }
}

function set_feedback_message($message, $type = 'info') {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['feedback_message'] = $message;
    $_SESSION['feedback_type'] = $type;
}

function get_and_clear_feedback_message() {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (isset($_SESSION['feedback_message']) && isset($_SESSION['feedback_type'])) {
        $message = htmlspecialchars($_SESSION['feedback_message']);
        $type = htmlspecialchars($_SESSION['feedback_type']);
        unset($_SESSION['feedback_message']);
        unset($_SESSION['feedback_type']);

        $class = '';
        switch ($type) {
            case 'success':
                $class = 'bg-green-100 border-green-400 text-green-700';
                break;
            case 'error':
                $class = 'bg-red-100 border-red-400 text-red-700';
                break;
            case 'warning':
                $class = 'bg-yellow-100 border-yellow-400 text-yellow-700';
                break;
            case 'info':
            default:
                $class = 'bg-blue-100 border-blue-400 text-blue-700';
                break;
        }
        return "<div class='{$class} px-4 py-3 rounded relative mb-4' role='alert'>
                    <span class='block sm:inline'>{$message}</span>
                </div>";
    }
    return '';
}

function generate_unique_account_number($conn) {
    $tries = 0;
    $count = 0;
    do {
        $number = str_pad(mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("SELECT COUNT(*) FROM accounts WHERE account_number = ?");
        if ($stmt === false) {
            throw new Exception("Failed to prepare statement for unique account number generation: " . $conn->error);
        }
        $stmt->bind_param("s", $number);
        $stmt->execute();
        $stmt->bind_result($count);
        $stmt->fetch();
        $stmt->close();
        
        $tries++;
        if ($tries > 100) {
            throw new Exception("فشل توليد رقم حساب فريد بعد عدة محاولات.");
        }
    } while ($count > 0);
    return $number;
}

function get_account_types($conn) {
    $types = [];
    $sql = "SELECT type_id, type_name, interest_rate, min_balance FROM account_types ORDER BY type_name ASC";
    $result = $conn->query($sql);
    if ($result) {
        $types = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        error_log("Error fetching account types: " . $conn->error);
    }
    return $types;
}

function get_active_customers($conn) {
    $customers = [];
    $sql = "SELECT customer_id, first_name, last_name, email FROM customers WHERE status = 'active' ORDER BY first_name ASC";
    $result = $conn->query($sql);
    if ($result) {
        $customers = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        error_log("Error fetching active customers: " . $conn->error);
    }
    return $customers;
}

function get_active_accounts($conn) {
    $accounts = [];
    $sql = "SELECT a.account_id, a.account_number, a.balance, a.currency, c.first_name, c.last_name, at.type_name 
             FROM accounts a 
             JOIN customers c ON a.customer_id = c.customer_id 
             JOIN account_types at ON a.account_type_id = at.type_id
             WHERE a.status = 'active' ORDER BY c.first_name, a.account_number ASC";
    $result = $conn->query($sql);
    if ($result) {
        $accounts = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        error_log("Error fetching active accounts: " . $conn->error);
    }
    return $accounts;
}

function get_customer_status_arabic($status_en) {
    switch ($status_en) {
        case 'active': return 'نشط';
        case 'inactive': return 'غير نشط';
        case 'pending': return 'قيد المراجعة';
        case 'blocked': return 'محظور';
        default: return 'غير معروف';
    }
}

function get_arabic_transaction_type($type_en) {
    switch ($type_en) {
        case 'deposit': return 'إيداع';
        case 'withdrawal': return 'سحب';
        case 'transfer_in': return 'تحويل وارد';
        case 'transfer_out': return 'تحويل صادر';
        case 'loan_payment': return 'دفع قرض';
        case 'card_payment': return 'دفع بطاقة';
        case 'fee': return 'رسوم';
        case 'interest_credit': return 'فائدة دائنة';
        case 'interest_debit': return 'فائدة مدينة';
        default: return 'غير معروف';
    }
}

function get_arabic_account_status($status_en) {
    switch ($status_en) {
        case 'active': return 'نشط';
        case 'closed': return 'مغلق';
        case 'frozen': return 'مجمد';
        default: return 'غير معروف';
    }
}

function get_arabic_loan_status($status_en) {
    switch ($status_en) {
        case 'pending': return 'معلق';
        case 'approved': return 'موافق عليه';
        case 'rejected': return 'مرفوض';
        case 'completed': return 'مكتمل';
        case 'defaulted': return 'متعثر';
        default: return 'غير معروف';
    }
}

function get_arabic_card_type($type_en) {
    switch ($type_en) {
        case 'debit': return 'بطاقة خصم';
        case 'credit': return 'بطاقة ائتمانية';
        case 'prepaid': return 'بطاقة مسبقة الدفع';
        case 'virtual': return 'افتراضية';
        default: return 'غير معروف';
    }
}

function get_arabic_card_status($status_en) {
    switch ($status_en) {
        case 'active': return 'نشط';
        case 'inactive': return 'غير نشط';
        case 'pending_issue': return 'قيد الإصدار';
        case 'blocked': return 'محظورة';
        case 'lost': return 'مفقودة';
        case 'stolen': return 'مسروقة';
        case 'rejected': return 'مرفوضة';
        default: return 'غير معروف';
    }
}

function get_arabic_card_transaction_type($type_en) {
    switch ($type_en) {
        case 'purchase': return 'شراء';
        case 'atm_withdrawal': return 'سحب صراف آلي';
        case 'online_purchase': return 'شراء عبر الإنترنت';
        case 'refund': return 'استرداد';
        default: return 'غير معروف';
    }
}

function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

function is_valid_id($id) {
    return filter_var($id, FILTER_VALIDATE_INT) !== false && $id > 0;
}

function is_valid_email($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

function is_positive_numeric($amount) {
    return is_numeric($amount) && (float)$amount > 0;
}

function is_non_negative_numeric($value) {
    return is_numeric($value) && (float)$value >= 0;
}

function log_audit_action($conn, $action, $module, $record_id = null, $user_id = null, $ip_address = null) {
    if ($ip_address === null) {
        $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
    }
    if ($user_id === null && isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }

    $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
    if ($stmt === false) {
        error_log("Failed to prepare audit log statement: " . $conn->error);
        return false;
    }

    $param_types = "issis";
    $params = [&$user_id, &$action, &$module, &$record_id, &$ip_address];

    call_user_func_array([$stmt, 'bind_param'], array_merge([$param_types], $params));

    $result = $stmt->execute();
    $stmt->close();
    
    if (!$result) {
        error_log("Failed to execute audit log: " . $stmt->error);
    }
    return $result;
}

function is_https() {
    if (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443) {
        return true;
    }
    if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
        return true;
    }
    return false;
}

function is_post_request_and_csrf_valid($token_name = 'csrf_token') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (!isset($_POST[$token_name]) || !isset($_SESSION[$token_name]) || $_POST[$token_name] !== $_SESSION[$token_name]) {
            set_feedback_message('خطأ أمني: طلب غير صالح (CSRF). الرجاء المحاولة مرة أخرى.', 'error');
            return false;
        }
        return true;
    }
    return false;
}

function generate_csrf_token($token_name = 'csrf_token') {
    if (session_status() == PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION[$token_name])) {
        $_SESSION[$token_name] = bin2hex(random_bytes(32));
    }
    return $_SESSION[$token_name];
}

function close_db_connection($conn) {
    if ($conn && $conn->ping()) {
        $conn->close();
    }
}

function get_all_branches($conn) {
    $branches = [];
    $sql = "SELECT branch_id, branch_name, location, phone FROM branches ORDER BY branch_name ASC";
    $result = $conn->query($sql);
    if ($result) {
        $branches = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        error_log("Error fetching branches: " . $conn->error);
    }
    return $branches;
}

function calculate_monthly_payment($principal, $annual_interest_rate, $loan_term_months) {
    if ($loan_term_months <= 0) {
        return 0;
    }
    if ($annual_interest_rate == 0) {
        return $principal / $loan_term_months;
    }
    $monthly_interest_rate = $annual_interest_rate / 12;
    $monthly_payment = $principal * ($monthly_interest_rate * pow(1 + $monthly_interest_rate, $loan_term_months)) / (pow(1 + $monthly_interest_rate, $loan_term_months) - 1);
    return $monthly_payment;
}

function calculate_end_date($start_date_string, $term_months) {
    try {
        $start_date = new DateTime($start_date_string);
        $start_date->modify('+' . $term_months . ' months');
        return $start_date->format('Y-m-d');
    } catch (Exception $e) {
        error_log("Error calculating end date: " . $e->getMessage());
        return 'غير صالح';
    }
}
?>
<?php
// config/functions.php - Corrected generate_unique_account_number function

// ... (other functions) ...

/**
 * وظيفة لتوليد رقم حساب فريد.
 * هذه نسخة مبسطة، قد تحتاج لمنطق أكثر تعقيداً في نظام حقيقي لضمان التفرد والتسلسل في بيئة متعددة المستخدمين.
 *
 * @param mysqli $conn كائن اتصال قاعدة البيانات.
 * @return string رقم حساب فريد مكون من 10 أرقام.
 */
function generate_unique_account_number1($conn) {
    $tries = 0;
    $count = 0; // Initialize $count to 0 here to ensure it's always defined

    do {
        // توليد رقم 10 خانات عشوائي
        $number = str_pad(mt_rand(1, 9999999999), 10, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("SELECT COUNT(*) FROM accounts WHERE account_number = ?");
        if ($stmt === false) {
            // Log the error but don't rethrow here, as this function needs to return a number
            // or an error message that can be handled by the calling code.
            // For now, we'll re-throw to make the error visible.
            throw new Exception("Failed to prepare statement for unique account number generation: " . $conn->error);
        }
        $stmt->bind_param("s", $number);
        $stmt->execute();
        
        // Ensure result is available and fetched correctly
        $result = $stmt->get_result();
        if ($result && $row = $result->fetch_row()) {
            $count = $row[0]; // Assign the fetched count
        } else {
            $count = 0; // Default to 0 if fetch fails, to prevent infinite loop
        }
        $stmt->close();
        
        $tries++;
        if ($tries > 100) { // حد أقصى للمحاولات لتجنب حلقة لا نهائية
            throw new Exception("فشل توليد رقم حساب فريد بعد عدة محاولات.");
        }
    } while ($count > 0);
    return $number;
}

// ... (rest of the functions) ...

?>