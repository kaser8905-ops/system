<?php
// admin/users/delete.php
include_once __DIR__ . '/../../config/auth.php';
include_once __DIR__ . '/../../config/database.php';
require_role('admin');

$user_id = $_GET['id'] ?? null;

if ($user_id && filter_var($user_id, FILTER_VALIDATE_INT)) {
    // منع المسؤول من حذف نفسه
    if (isset($_SESSION['user_id']) && $_SESSION['user_id'] == $user_id) {
        $_SESSION['feedback_message'] = "لا يمكنك حذف حسابك الخاص.";
        $_SESSION['feedback_type'] = "error";
        redirect('list.php');
    }

    $stmt = $conn->prepare("DELETE FROM users WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);

    if ($stmt->execute()) {
        $_SESSION['feedback_message'] = "تم حذف المستخدم بنجاح.";
        $_SESSION['feedback_type'] = "success";
    } else {
        $_SESSION['feedback_message'] = "حدث خطأ أثناء حذف المستخدم: " . $stmt->error;
        $_SESSION['feedback_type'] = "error";
    }
    $stmt->close();
} else {
    $_SESSION['feedback_message'] = "معرف مستخدم غير صالح.";
    $_SESSION['feedback_type'] = "error";
}

redirect('list.php');
?>