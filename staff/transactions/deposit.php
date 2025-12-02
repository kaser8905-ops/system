<?php
// staff/transactions/deposit.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff'); // يمكن للموظف إجراء عمليات الإيداع

// المحتوى هنا سيكون هو نفسه تماماً الموجود في admin/transactions/deposit.php
// وذلك لأن وظيفة الإيداع هي نفسها سواء قام بها مسؤول أو موظف
// فقط مسار الروابط النسبية في الـ include سيكون مختلفاً
// (وقد يكون هناك اختلافات في الأذونات المعقدة إذا كان هناك فروع أو صلاحيات دقيقة)
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إجراء عملية إيداع (للموظفين)</h1>

<?php
// هنا نضمن نفس الكود الخاص بالنموذج ومنطق PHP الذي كان في admin/transactions/deposit.php
// لتقليل التكرار، يمكنك نقل هذا الجزء إلى ملف PHP منفصل وتضمينه هنا.
// لكن لغرض التوضيح، سنشير إلى أنه سيكون نفس المحتوى مع تعديل بسيط في الروابط.

// للحصول على نفس الوظائف، يمكنك ببساطة نسخ ولصق محتوى
// admin/transactions/deposit.php هنا، وتعديل أي مسارات '..' إذا لزم الأمر
// لضمان عملها بشكل صحيح من مجلد 'staff'.

// مثال مبسط جداً:
include_once __DIR__ . '/../../admin/transactions/deposit.php'; 
// ملاحظة: هذا أسلوب تضمين مباشر. الأفضل هو إعادة استخدام المنطق في functions.php أو classes.
?>

<script>
// نفس سكربت JavaScript من admin/transactions/deposit.php هنا
document.addEventListener('DOMContentLoaded', function() {
    const accountSelect = document.getElementById('account_id');
    const selectedAccountInfoDiv = document.getElementById('selectedAccountInfo');
    const infoCustomerName = document.getElementById('infoCustomerName');
    const infoAccountNumber = document.getElementById('infoAccountNumber');
    const infoAccountType = document.getElementById('infoAccountType');
    const infoCurrentBalance = document.getElementById('infoCurrentBalance');

    accountSelect.addEventListener('change', function() {
        const selectedOption = this.options[this.selectedIndex];
        if (selectedOption.value) {
            const customerName = selectedOption.textContent.split(' - ')[0];
            const accountNumber = selectedOption.textContent.split(' - ')[1].split(' ')[0];
            const accountType = selectedOption.textContent.split(' - ')[2].split(')')[0];
            const currentBalance = selectedOption.dataset.balance;
            const currency = selectedOption.dataset.currency;

            infoCustomerName.textContent = customerName;
            infoAccountNumber.textContent = accountNumber;
            infoAccountType.textContent = accountType;
            infoCurrentBalance.textContent = `${parseFloat(currentBalance).toLocaleString()} ${currency}`;
            selectedAccountInfoDiv.classList.remove('hidden');
        } else {
            selectedAccountInfoDiv.classList.add('hidden');
        }
    });

    if (accountSelect.value) {
        accountSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>