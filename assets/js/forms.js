// assets/js/forms.js

document.addEventListener('DOMContentLoaded', function() {
    // Loan Calculator Logic
    const loanAmountInput = document.getElementById('loanAmount');
    const loanAmountValueDisplay = document.getElementById('loanAmountValue');
    const loanTermInput = document.getElementById('loanTerm');
    const loanTermValueDisplay = document.getElementById('loanTermValue');
    const calculatedMonthlyPaymentDisplay = document.getElementById('calculatedMonthlyPayment');
    const calculatedTotalAmountDisplay = document.getElementById('calculatedTotalAmount');
    const calculatedTotalInterestDisplay = document.getElementById('calculatedTotalInterest');

    function calculateLoan() {
        if (!loanAmountInput || !loanTermInput) return;

        const loanAmount = parseFloat(loanAmountInput.value);
        const loanTerm = parseInt(loanTermInput.value);
        const annualInterestRate = 0.05; // 5% annual interest rate, you can make this dynamic

        // Simple interest calculation (for demonstration)
        const monthlyInterestRate = annualInterestRate / 12;

        if (monthlyInterestRate === 0) {
            // Avoid division by zero for zero interest rate
            const monthlyPayment = loanAmount / loanTerm;
            const totalAmount = loanAmount;
            const totalInterest = 0;

            calculatedMonthlyPaymentDisplay.textContent = new Intl.NumberFormat().format(monthlyPayment.toFixed(2)) + ' LYD';
            calculatedTotalAmountDisplay.textContent = new Intl.NumberFormat().format(totalAmount.toFixed(2)) + ' LYD';
            calculatedTotalInterestDisplay.textContent = new Intl.NumberFormat().format(totalInterest.toFixed(2)) + ' LYD';
        } else {
            // Formula for fixed monthly payment (annuity formula)
            // M = P [ i(1 + i)^n ] / [ (1 + i)^n – 1]
            // Where M = Monthly payment, P = Principal loan amount, i = Monthly interest rate, n = Number of months
            const monthlyPayment = loanAmount * (monthlyInterestRate * Math.pow(1 + monthlyInterestRate, loanTerm)) / (Math.pow(1 + monthlyInterestRate, loanTerm) - 1);
            const totalAmount = monthlyPayment * loanTerm;
            const totalInterest = totalAmount - loanAmount;

            calculatedMonthlyPaymentDisplay.textContent = new Intl.NumberFormat().format(monthlyPayment.toFixed(2)) + ' LYD';
            calculatedTotalAmountDisplay.textContent = new Intl.NumberFormat().format(totalAmount.toFixed(2)) + ' LYD';
            calculatedTotalInterestDisplay.textContent = new Intl.NumberFormat().format(totalInterest.toFixed(2)) + ' LYD';
        }
    }

    if (loanAmountInput && loanTermInput) {
        loanAmountInput.addEventListener('input', function() {
            loanAmountValueDisplay.value = new Intl.NumberFormat().format(this.value) + ' LYD';
            calculateLoan();
        });
        
        loanTermInput.addEventListener('input', function() {
            loanTermValueDisplay.value = this.value + ' شهر';
            calculateLoan();
        });

        // Initial calculation on page load
        calculateLoan();
    }

    // Add more form validation or dynamic form behaviors here
    // Example: Client registration form validation
    const registrationForm = document.getElementById('customerRegistrationForm'); // ID لنموذج تسجيل العميل

    if (registrationForm) {
        registrationForm.addEventListener('submit', function(event) {
            // Perform client-side validation
            const nationalId = document.getElementById('national_id').value;
            if (nationalId.length !== 10 && nationalId.length !== 12) { // مثال على طول الرقم الوطني
                alert('الرجاء إدخال رقم وطني صحيح (10 أو 12 رقم).');
                event.preventDefault(); // Stop form submission
            }
            // Add more validation rules as needed
        });
    }
});