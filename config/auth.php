<?php
function redirect($url) {
    header("Location: $url");
    exit;
}

// config/auth.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in() {
    return isset($_SESSION['user_id']);
}

function app_get_current_user() {
 if (!is_logged_in()) {
        return null;
    }

    global $conn; // تأكد أن الاتصال $conn متاح عالميا
    if (!$conn) {
        error_log("Database connection not available in get_current_user function.");
        return null;
    }

    $stmt = $conn->prepare("SELECT user_id, username, full_name, email, role, is_active FROM users WHERE user_id = ?");
    if ($stmt === false) {
        error_log("Failed to prepare statement in get_current_user: " . $conn->error);
        return null;
    }

    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $user_data = $result->fetch_assoc();
    $stmt->close();

    if ($user_data && !$user_data['is_active']) {
        logout();
        return null;
    }

    return $user_data;
}

function has_permission($required_role) {
    if (!is_logged_in()) {
        return false;
    }

    $user_role = $_SESSION['role'] ?? '';

    if ($required_role === 'admin' && $user_role === 'admin') {
        return true;
    } elseif ($required_role === 'staff' && ($user_role === 'staff' || $user_role === 'admin')) {
        return true;
    }
    return false;
}

function require_role($required_role) {
    if (!has_permission($required_role)) {
        // يمكن تخصيص صفحة الخطأ 403
        die("ليس لديك الصلاحيات الكافية للوصول إلى هذه الصفحة.");
        exit();
    }
}

function logout() {
    session_unset();
    session_destroy();
    redirect('login.php');
}
?>