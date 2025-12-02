<?php
// admin/loans/calculator.php
include_once __DIR__ . '/../../includes/header.php';
require_role('admin'); // يمكن أن تكون متاحة للموظفين أيضاً إذا لزم الأمر

// لا يوجد منطق PHP لمعالجة البيانات في هذه الصفحة، فالحساب يتم بالـ JavaScript فقط.
// ولكن يمكن إضافة هنا منطق لتقديم طلب قرض بناءً على الحاسبة
// إذا كان هناك جدول "loan_applications" منفصل.
?>

<h1 class="text-3xl font-bold text-gray-800 mb-6">حاسبة القروض</h1>

<div class="bg-white p-6 rounded-xl shadow-sm card max-w-lg mx-auto">
    <h2 class="text-xl font-bold text-gray-800 mb-6">احسب قسط قرضك</h2>
    
    <div class="space-y-4">
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">مبلغ القرض:</label>
            <div class="relative">
                <input type="range" class="w-full h-2 bg-green-200 rounded-lg appearance-none cursor-pointer" min="1000" max="100000" step="1000" value="30000" id="loanAmount">
                <div class="flex justify-between text-xs text-gray-500 mt-1">
                    <span>1,000</span>
                    <span>100,000</span>
                </div>
                <div class="mt-2">
                    <input type="text" class="w-full p-2 border border-gray-300 rounded-lg text-center font-bold" id="loanAmountValue" value="30,000 LYD" readonly>
                </div>
            </div>
        </div>
        
        <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">فترة السداد (شهور):</label>
            <div class="relative">
                <input type="range" class="w-full h-2 bg-green-200 rounded-lg appearance-none cursor-pointer" min="6" max="60" step="1" value="24" id="loanTerm">
                <div class="flex justify-between text-xs text-gray-500 mt-1">
                    <span>6</span>
                    <span>60</span>
                </div>
                <div class="mt-2">
                    <input type="text" class="w-full p-2 border border-gray-300 rounded-lg text-center font-bold" id="loanTermValue" value="24 شهر" readonly>
                </div>
            </div>
        </div>
        
        <div class="p-4 bg-gray-50 rounded-lg mt-4">
            <div class="flex justify-between mb-2">
                <span class="text-gray-600">القسط الشهري:</span>
                <span class="font-bold text-green-600" id="calculatedMonthlyPayment">1,450 LYD</span>
            </div>
            <div class="flex justify-between mb-2">
                <span class="text-gray-600">إجمالي المبلغ:</span>
                <span class="font-bold" id="calculatedTotalAmount">34,800 LYD</span>
            </div>
            <div class="flex justify-between">
                <span class="text-gray-600">إجمالي الفائدة:</span>
                <span class="font-bold" id="calculatedTotalInterest">4,800 LYD</span>
            </div>
        </div>
        
        <button class="w-full bg-green-600 text-white py-2 rounded-lg font-medium mt-4 hover:bg-green-700 transition duration-300">
            قدم طلب القرض الآن
        </button>
    </div>
</div>

<script>
// هذا السكربت موجود أيضاً في assets/js/forms.js ويتم تضمينه عالمياً
// ولكن يمكن أن يكون هنا كجزء من منطق الصفحة إذا كانت لا تستخدم assets/js/forms.js
document.addEventListener('DOMContentLoaded', function() {
    const loanAmount = document.getElementById('loanAmount');
    const loanAmountValue = document.getElementById('loanAmountValue');
    const loanTerm = document.getElementById('loanTerm');
    const loanTermValue = document.getElementById('loanTermValue');
    const calculatedMonthlyPayment = document.getElementById('calculatedMonthlyPayment');
    const calculatedTotalAmount = document.getElementById('calculatedTotalAmount');
    const calculatedTotalInterest = document.getElementById('calculatedTotalInterest');

    function calculateLoan() {
        if (!loanAmount || !loanTerm) return;

        const amount = parseFloat(loanAmount.value);
        const term = parseInt(loanTerm.value);
        const annualInterestRate = 0.05; // 5%

        const monthlyInterestRate = annualInterestRate / 12;

        let monthlyPayment;
        let totalAmount;
        let totalInterest;

        if (monthlyInterestRate === 0) {
            monthlyPayment = amount / term;
            totalAmount = amount;
            totalInterest = 0;
        } else {
            monthlyPayment = amount * (monthlyInterestRate * Math.pow(1 + monthlyInterestRate, term)) / (Math.pow(1 + monthlyInterestRate, term) - 1);
            totalAmount = monthlyPayment * term;
            totalInterest = totalAmount - amount;
        }

        loanAmountValue.value = new Intl.NumberFormat().format(amount) + ' LYD';
        loanTermValue.value = term + ' شهر';
        
        calculatedMonthlyPayment.textContent = new Intl.NumberFormat().format(monthlyPayment.toFixed(2)) + ' LYD';
        calculatedTotalAmount.textContent = new Intl.NumberFormat().format(totalAmount.toFixed(2)) + ' LYD';
        calculatedTotalInterest.textContent = new Intl.NumberFormat().format(totalInterest.toFixed(2)) + ' LYD';
    }

    if (loanAmount && loanTerm) {
        loanAmount.addEventListener('input', calculateLoan);
        loanTerm.addEventListener('input', calculateLoan);
        calculateLoan(); // Initial calculation on load
    }
});
</script>

<?php
include_once __DIR__ . '/../../includes/footer.php';
?>