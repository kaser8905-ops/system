<?php
// admin/customers/delete.php
include_once __DIR__ . '/../../config/auth.php';
include_once __DIR__ . '/../../config/database.php';
require_role('admin');

$customer_id = $_GET['id'] ?? null;

if ($customer_id && filter_var($customer_id, FILTER_VALIDATE_INT)) {
    // يجب التعامل مع حذف العميل بعناية فائقة.
    // يفضل عدم الحذف المادي للبيانات المرتبطة (الحسابات، المعاملات، القروض، البطاقات).
    // بدلاً من ذلك، قم بتغيير حالة العميل إلى 'inactive' أو 'deleted' (soft delete).
    // إذا كان لا بد من الحذف المادي، فيجب حذف البيانات المرتبطة أولاً (أو استخدام ON DELETE CASCADE في قاعدة البيانات).
    // لغرض هذا المثال، سأفترض "حذفًا آمنًا" عن طريق تحديث الحالة.
    // إذا كنت تريد الحذف المادي، فستحتاج إلى حذف جميع السجلات المرتبطة بالترتيب الصحيح (البطاقات، القروض، المعاملات، الحسابات، ثم العميل).

    $conn->begin_transaction(); // بدء المعاملة لضمان سلامة البيانات

    try {
        // تحديث حالة العميل إلى 'inactive' بدلاً من الحذف المادي
        $stmt = $conn->prepare("UPDATE customers SET status = 'inactive' WHERE customer_id = ?");
        $stmt->bind_param("i", $customer_id);

        if ($stmt->execute()) {
            $_SESSION['feedback_message'] = "تم تعطيل حساب العميل بنجاح (حذف آمن).";
            $_SESSION['feedback_type'] = "success";
            $conn->commit(); // تأكيد التغييرات
        } else {
            throw new Exception("حدث خطأ أثناء تعطيل العميل: " . $stmt->error);
        }
        $stmt->close();

    } catch (Exception $e) {
        $conn->rollback(); // التراجع عن التغييرات في حالة حدوث خطأ
        $_SESSION['feedback_message'] = "حدث خطأ: " . $e->getMessage();
        $_SESSION['feedback_type'] = "error";
    }

} else {
    $_SESSION['feedback_message'] = "معرف عميل غير صالح.";
    $_SESSION['feedback_type'] = "error";
}

redirect('list.php');
?>