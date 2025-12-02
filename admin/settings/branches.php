<?php
// admin/settings/branches.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // Only admins can access this page

$branches = [];
$feedback_message = '';
$feedback_type = '';

// Check for feedback messages from other pages (e.g., delete operation)
if (isset($_SESSION['feedback_message'])) {
    $feedback_message = $_SESSION['feedback_message'];
    $feedback_type = $_SESSION['feedback_type'];
    unset($_SESSION['feedback_message']);
    unset($_SESSION['feedback_type']);
}

// Fetch branches from database
if (isset($conn)) {
    $sql = "SELECT * FROM branches ORDER BY branch_name ASC"; // Assuming a 'branches' table
    $result = $conn->query($sql);
    if ($result) {
        $branches = $result->fetch_all(MYSQLI_ASSOC);
    } else {
        $feedback_message = "خطأ في جلب بيانات الفروع: " . $conn->error;
        $feedback_type = "error";
    }
}

// Handle Add/Edit Branch (simplified for this example)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $branch_id = trim($_POST['branch_id'] ?? '');
    $branch_name = trim($_POST['branch_name'] ?? '');
    $location = trim($_POST['location'] ?? '');
    $phone = trim($_POST['phone'] ?? '');

    if (empty($branch_name) || empty($location)) {
        $feedback_message = 'الرجاء ملء اسم الفرع والموقع.';
        $feedback_type = 'error';
    } else {
        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO branches (branch_name, location, phone) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $branch_name, $location, $phone);
            if ($stmt->execute()) {
                $_SESSION['feedback_message'] = 'تمت إضافة الفرع بنجاح!';
                $_SESSION['feedback_type'] = 'success';
                redirect('branches.php');
            } else {
                $feedback_message = 'خطأ في إضافة الفرع: ' . $stmt->error;
                $feedback_type = 'error';
            }
            $stmt->close();
        } elseif ($action === 'edit') {
            if (!$branch_id || !filter_var($branch_id, FILTER_VALIDATE_INT)) {
                $feedback_message = 'معرف الفرع غير صالح للتعديل.';
                $feedback_type = 'error';
            } else {
                $stmt = $conn->prepare("UPDATE branches SET branch_name = ?, location = ?, phone = ? WHERE branch_id = ?");
                $stmt->bind_param("sssi", $branch_name, $location, $phone, $branch_id);
                if ($stmt->execute()) {
                    $_SESSION['feedback_message'] = 'تم تحديث الفرع بنجاح!';
                    $_SESSION['feedback_type'] = 'success';
                    redirect('branches.php');
                } else {
                    $feedback_message = 'خطأ في تحديث الفرع: ' . $stmt->error;
                    $feedback_type = 'error';
                }
                $stmt->close();
            }
        }
    }
}

// Handle Delete Branch
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $branch_id = trim($_GET['id']);
    if (!filter_var($branch_id, FILTER_VALIDATE_INT)) {
        $_SESSION['feedback_message'] = 'معرف الفرع غير صالح للحذف.';
        $_SESSION['feedback_type'] = 'error';
    } else {
        // Important: Handle foreign key constraints (e.g., set related accounts to NULL or reassign)
        // For simplicity, we'll directly delete here, but consider real-world implications.
        $stmt = $conn->prepare("DELETE FROM branches WHERE branch_id = ?");
        $stmt->bind_param("i", $branch_id);
        if ($stmt->execute()) {
            $_SESSION['feedback_message'] = 'تم حذف الفرع بنجاح!';
            $_SESSION['feedback_type'] = 'success';
        } else {
            $_SESSION['feedback_message'] = 'خطأ في حذف الفرع: ' . $stmt->error . ' (تأكد من عدم وجود بيانات مرتبطة).';
            $_SESSION['feedback_type'] = 'error';
        }
        $stmt->close();
    }
    redirect('branches.php');
}

// Form pre-fill for editing
$edit_branch = null;
if (isset($_GET['action']) && $_GET['action'] === 'show_edit' && isset($_GET['id'])) {
    $edit_branch_id = trim($_GET['id']);
    if (filter_var($edit_branch_id, FILTER_VALIDATE_INT)) {
        $stmt = $conn->prepare("SELECT * FROM branches WHERE branch_id = ?");
        $stmt->bind_param("i", $edit_branch_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $edit_branch = $result->fetch_assoc();
        $stmt->close();
    }
}

?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إدارة الفروع</h1>

<div class="bg-white p-6 rounded-xl shadow-sm mb-6 card">
    <h2 class="text-xl font-bold text-gray-800 mb-4"><?= $edit_branch ? 'تعديل الفرع' : 'إضافة فرع جديد' ?></h2>
    
    <?php if ($feedback_message): ?>
        <div class="bg-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-100 border border-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-400 text-<?= $feedback_type === 'success' ? 'green' : 'red' ?>-700 px-4 py-3 rounded relative mb-4" role="alert">
            <span class="block sm:inline"><?= htmlspecialchars($feedback_message) ?></span>
        </div>
    <?php endif; ?>

    <form action="branches.php" method="POST" class="space-y-4">
        <input type="hidden" name="action" value="<?= $edit_branch ? 'edit' : 'add' ?>">
        <?php if ($edit_branch): ?>
            <input type="hidden" name="branch_id" value="<?= htmlspecialchars($edit_branch['branch_id']) ?>">
        <?php endif; ?>

        <div>
            <label for="branch_name" class="block text-gray-700 text-sm font-bold mb-2">اسم الفرع:</label>
            <input type="text" id="branch_name" name="branch_name" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($edit_branch['branch_name'] ?? '') ?>" required>
        </div>
        <div>
            <label for="location" class="block text-gray-700 text-sm font-bold mb-2">الموقع:</label>
            <input type="text" id="location" name="location" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($edit_branch['location'] ?? '') ?>" required>
        </div>
        <div>
            <label for="phone" class="block text-gray-700 text-sm font-bold mb-2">رقم الهاتف (اختياري):</label>
            <input type="text" id="phone" name="phone" class="shadow appearance-none border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:ring-2 focus:ring-green-500" value="<?= htmlspecialchars($edit_branch['phone'] ?? '') ?>">
        </div>
        
        <div class="flex justify-end space-x-4 space-x-reverse mt-6">
            <button type="submit" class="bg-green-600 text-white px-6 py-2 rounded-lg font-medium hover:bg-green-700 transition duration-300">
                <?= $edit_branch ? 'تحديث الفرع' : 'إضافة الفرع' ?>
            </button>
            <?php if ($edit_branch): ?>
                <a href="branches.php" class="bg-gray-300 text-gray-800 px-6 py-2 rounded-lg font-medium hover:bg-gray-400 transition duration-300">
                    إلغاء التعديل
                </a>
            <?php endif; ?>
        </div>
    </form>
</div>

<div class="bg-white p-6 rounded-xl shadow-sm card">
    <h2 class="text-xl font-bold text-gray-800 mb-4">قائمة الفروع الحالية</h2>
    <div class="overflow-x-auto">
        <?php if (!empty($branches)): ?>
            <table class="w-full table-auto text-right">
                <thead>
                    <tr class="text-gray-600 border-b">
                        <th class="py-3 px-4">معرف الفرع</th>
                        <th class="py-3 px-4">اسم الفرع</th>
                        <th class="py-3 px-4">الموقع</th>
                        <th class="py-3 px-4">رقم الهاتف</th>
                        <th class="py-3 px-4">إجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    <?php foreach ($branches as $branch): ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($branch['branch_id']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($branch['branch_name']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($branch['location']) ?></td>
                            <td class="py-4 px-4 text-gray-700"><?= htmlspecialchars($branch['phone']) ?></td>
                            <td class="py-4 px-4 space-x-2 space-x-reverse">
                                <a href="branches.php?action=show_edit&id=<?= $branch['branch_id'] ?>" class="text-blue-600 hover:text-blue-800" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="branches.php?action=delete&id=<?= $branch['branch_id'] ?>" class="text-red-600 hover:text-red-800" title="حذف" onclick="return confirm('هل أنت متأكد من حذف هذا الفرع؟ قد يؤثر على البيانات المرتبطة.');">
                                    <i class="fas fa-trash"></i>
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="text-center text-gray-500">لا توجد فروع مسجلة لعرضها.</p>
        <?php endif; ?>
    </div>
</div>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>