<?php
// staff/transactions/transfer.php
include_once __DIR__ . '/../../includes/header.php';
require_role('staff');

// المحتوى هنا سيكون هو نفسه تماماً الموجود في admin/transactions/transfer.php
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">إجراء عملية تحويل مالي (للموظفين)</h1>

<?php
// نفس الملاحظة كما في الملفات السابقة
include_once __DIR__ . '/../../admin/transactions/transfer.php';
?>

<script>
// نفس سكربت JavaScript من admin/transactions/transfer.php هنا
document.addEventListener('DOMContentLoaded', function() {
    const fromAccountSelect = document.getElementById('from_account_id');
    const fromAccountInfoDiv = document.getElementById('fromAccountInfo');
    const fromCustomerName = document.getElementById('fromCustomerName');
    const fromAccountNumber = document.getElementById('fromAccountNumber');
    const fromAccountType = document.getElementById('fromAccountType');
    const fromCurrentBalance = document.getElementById('fromCurrentBalance');

    const toAccountSelect = document.getElementById('to_account_id');
    const toAccountInfoDiv = document.getElementById('toAccountInfo');
    const toCustomerName = document.getElementById('toCustomerName');
    const toAccountNumber = document.getElementById('toAccountNumber');
    const toAccountType = document.getElementById('toAccountType');

    function updateAccountInfo(selectElement, infoDiv, customerNameSpan, accountNumberSpan, accountTypeSpan, currentBalanceSpan = null) {
        const selectedOption = selectElement.options[selectElement.selectedIndex];
        if (selectedOption.value) {
            infoDiv.classList.remove('hidden');
            customerNameSpan.textContent = selectedOption.dataset.customer;
            accountNumberSpan.textContent = selectedOption.dataset.accountNumber;
            accountTypeSpan.textContent = selectedOption.dataset.accountType;
            if (currentBalanceSpan) {
                currentBalanceSpan.textContent = `${parseFloat(selectedOption.dataset.balance).toLocaleString()} ${selectedOption.dataset.currency}`;
            }
        } else {
            infoDiv.classList.add('hidden');
        }
    }

    fromAccountSelect.addEventListener('change', function() {
        updateAccountInfo(this, fromAccountInfoDiv, fromCustomerName, fromAccountNumber, fromAccountType, fromCurrentBalance);
    });

    toAccountSelect.addEventListener('change', function() {
        updateAccountInfo(this, toAccountInfoDiv, toCustomerName, toAccountNumber, toAccountType);
    });

    if (fromAccountSelect.value) {
        fromAccountSelect.dispatchEvent(new Event('change'));
    }
    if (toAccountSelect.value) {
        toAccountSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>