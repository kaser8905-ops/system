<?php
// admin/cards/requests.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin');

$card_requests = [];
$feedback_message = '';
$feedback_type = '';

// هذا الجزء سيتعامل مع جلب طلبات البطاقات المعلقة.
// في نظام حقيقي، قد يكون لديك جدول مخصص لـ `card_requests`
// حيث يتم حفظ الطلبات قبل الموافقة عليها.
// لغرض هذا المثال، سنفترض أننا ننشئ الطلبات مباشرة من هنا.
// إذا كان لديك جدول طلبات، قم بتعديل الاستعلام.

// مثال على جلب طلبات البطاقات (يمكن أن تكون من جدول خاص بالطلبات)
if (isset($conn)) {
    // هنا سنفترض أن الطلبات "المعلقة" هي ببساطة حالات بطاقات "غير نشطة" تحتاج لإصدار فعلي.
    // في الواقع، قد يكون لديك جدول `card_applications` منفصل.
    $sql = "SELECT ca.*, c.first_name, c.last_name, a.account_number 
            FROM cards ca 
            JOIN customers c ON ca.customer_id = c.customer_id 
            JOIN accounts a ON ca.account_id = a.account_id 
            WHERE ca.status = 'inactive' OR ca.status = 'pending_issue'
            ORDER BY ca.issue_date ASC"; // عرض الأقدم أولاً
    $result = $conn->query($sql);
    if ($result) {
        $card_requests = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب طلبات البطاقات: " . $conn->error;
        $feedback_type = "error";
    }
}

// معالجة إصدار/رفض الطلب
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && isset($_POST['card_id'])) {
    $card_id = trim($_POST['card_id']);
    $action = $_POST['action']; // 'issue' or 'reject'
    $processed_by = $_SESSION['user_id'];

    if (!filter_var($card_id, FILTER_VALIDATE_INT)) {
        $feedback_message = "معرف البطاقة غير صالح.";
        $feedback_type = "error";
    } else {
        $conn->begin_transaction();
        try {
            // جلب حالة البطاقة الحالية
            $stmt_check = $conn->prepare("SELECT status, customer_id, account_id FROM cards WHERE card_id = ? FOR UPDATE");
            $stmt_check->bind_param("i", $card_id);
            $stmt_check->execute();
            $card_info = $stmt_check->get_result()->fetch_assoc();
            $stmt_check->close();

            if (!$card_info || ($card_info['status'] !== 'inactive' && $card_info['status'] !== 'pending_issue')) {
                throw new Exception("حالة البطاقة لا تسمح بالمعالجة حالياً.");
            }

            if ($action === 'issue') {
                $new_status = 'active'; // عند الإصدار، تصبح البطاقة نشطة
                // يمكن هنا توليد رقم CVV أو تأكيد بيانات البطاقة
                // (للتوضيح، لن نغير رقم البطاقة أو CVV هنا، بل نفترض أنها جاهزة)
                
                $stmt_update_card = $conn->prepare("UPDATE cards SET status = ? WHERE card_id = ?");
                $stmt_update_card->bind_param("si", $new_status, $card_id);
                if (!$stmt_update_card->execute()) {
                    throw new Exception("فشل تحديث حالة البطاقة إلى نشطة: " . $stmt_update_card->error);
                }
                $stmt_update_card->close();

                // تسجيل إجراء في سجل التدقيق
                $stmt_audit = $conn->prepare("INSERT INTO audit_logs (user_id, action, module, record_id, ip_address) VALUES (?, ?, ?, ?, ?)");
                $action_desc = "إصدار وتفعيل بطاقة";
                $module = "Cards";
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'N/A';
                $stmt_audit->bind_param("issis", $processed_by, $action_desc, $module, $card_id, $ip_address);
                $stmt_audit->execute();
                $stmt_audit->close();


            } elseif ($action === 'reject') {
                // عند الرفض، يمكن حذف البطاقة أو تغيير حالتها إلى "مرفوضة"
                // لغرض المثال، سنغير الحالة إلى "مرفوضة" (يمكنك حذفها إذا كانت مجرد طلب)
                $new_status = 'rejected';
                $stmt_update_card = $conn->prepare("UPDATE cards SET status = ? WHERE card_id = ?");
                $stmt_update_card->bind_param("si", $new_status, $card_id);
                if (!$stmt_update_card->execute()) {
                    throw new Exception("فشل تحديث حالة البطاقة إلى مرفوضة: " . $stmt_update_card->error);
                }
                $stmt_update_card->close();
            } else {
                throw new Exception("إجراء غير صالح.");
            }

            $conn->commit();
            $feedback_message = "تم " . ($action === 'issue' ? "إصدار وتفعيل" : "رفض") . " طلب البطاقة بنجاح.";
            $feedback_type = "success";
            redirect('requests.php'); // إعادة توجيه لتحديث القائمة وتجنب إعادة إرسال النموذج
        } catch (Exception $e) {
            $conn->rollback();
            $feedback_message = "خطأ في معالجة طلب البطاقة: " . $e->getMessage();
            $feedback_type = "error";
        }
    }
}
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">طلبات إصدار البطاقات</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <div class="flex justify-between items-center mb-6">
        <h2 class="text-xl font-bold text-gray-800">الطلبات المعلقة/الجديدة</h2>
        <a href="list.php" class="bg-gray-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-gray-700 transition duration-300">
            <i class="fas fa-credit-card ml-2"></i> عرض كل البطاقات
        </a>
    </div>

    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <?php if (!empty($card_requests)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">رقم الطلب</th>
                        <th class="py-3 px-4">العميل</th>
                        <th class="py-3 px-4">رقم الحساب</th>
                        <th class="py-3 px-4">نوع البطاقة</th>
                        <th class="py-3 px-4">تاريخ الطلب</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($card_requests as $request): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($request['card_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($request['first_name'] . ' ' . $request['last_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($request['account_number']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= get_arabic_card_type($request['card_type']) ?></td>
                            <td class="py-4 px-4 text-sm text-gray-500"><?= format_date_time($request['issue_date']) ?></td>
                            <td class="py-4 px-4">
                                <span class="px-2 py-1 text-xs rounded-full bg-yellow-100 text-yellow-800">
                                    <?= get_arabic_card_status($request['status']) ?>
                                </span>
                            </td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <form action="requests.php" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من إصدار وتفعيل هذه البطاقة؟');">
                                    <input type="hidden" name="card_id" value="<?= $request['card_id'] ?>">
                                    <input type="hidden" name="action" value="issue">
                                    <button type="submit" class="text-green-600 hover:text-green-800" title="إصدار وتفعيل">
                                        <i class="fas fa-check-circle"></i>
                                    </button>
                                </form>
                                <form action="requests.php" method="POST" class="inline-block" onsubmit="return confirm('هل أنت متأكد من رفض طلب هذه البطاقة؟');">
                                    <input type="hidden" name="card_id" value="<?= $request['card_id'] ?>">
                                    <input type="hidden" name="action" value="reject">
                                    <button type="submit" class="text-red-600 hover:text-red-800" title="رفض">
                                        <i class="fas fa-times-circle"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد طلبات بطاقات معلقة حالياً.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>