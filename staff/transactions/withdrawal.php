<?php
// staff/transactions/withdrawal.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff');

// المحتوى هنا سيكون هو نفسه تماماً الموجود في admin/transactions/withdrawal.php
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إجراء عملية سحب (للموظفين)</h1>

<?php
// نفس الملاحظة كما في ملف الإيداع
include_once __DIR__ . '/../../admin/transactions/withdrawal.php';
?>

<script>
// نفس سكربت JavaScript من admin/transactions/withdrawal.php هنا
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