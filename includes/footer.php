<?php
// includes/footer.php
?>
    </div>
    
    <div class="fixed bottom-6 right-6 z-50">
        <div class="relative">
            <button id="chatButton" class="bg-green-600 text-white p-4 rounded-full shadow-lg hover:bg-green-700 transition duration-300 chat-bubble">
                <i class="fas fa-comment-alt text-xl"></i>
            </button>
            
            <div id="chatWindow" class="hidden absolute bottom-16 right-0 w-80 bg-white rounded-t-lg rounded-l-lg shadow-xl overflow-hidden">
                <div class="bg-green-600 text-white p-3 flex justify-between items-center">
                    <h3 class="font-medium">الدردشة التلقائية</h3>
                    <button id="closeChat" class="text-white hover:text-gray-200">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div class="h-64 p-4 overflow-y-auto" id="chatMessages">
                    <div class="mb-4">
                        <div class="bg-green-100 text-gray-800 p-3 rounded-lg rounded-tr-none inline-block max-w-xs">
                            مرحباً! كيف يمكنني مساعدتك اليوم؟
                        </div>
                        <p class="text-xs text-gray-500 mt-1 text-right">10:45 ص</p>
                    </div>
                </div>
                
             <div class="border-t p-3 bg-gray-50">
    <div class="flex">
        <input id="messageInput" type="text" 
               class="flex-1 border border-gray-300 rounded-l-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-transparent" 
               placeholder="اكتب رسالتك...">
    </div>
</div>

<script>
  const input = document.getElementById("messageInput");
  const button = document.getElementById("sendBtn");

  // إرسال عند الضغط على الزر
  button.addEventListener("click", sendMessage);

  // إرسال عند الضغط على Enter داخل input
  input.addEventListener("keydown", function (e) {
    if (e.key === "Enter") {
    }
  });
</script>

            </div>
        </div>
    </div>
    
    <footer class="bg-gray-900 text-white py-10">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div>
                    <img src="https://wahda.ly/img/brand-logo.672f5ad3.png" alt="Wahda Bank Logo" class="h-12 mb-4">
                    <p class="text-gray-400 text-sm">بنك الوحدة المصرفي، المؤسسة المصرفية الرائدة في ليبيا التي تقدم حلولاً مصرفية مبتكرة لعملائها.</p>
                </div>
                
                <div>
                    <h4 class="font-bold text-lg mb-4">روابط سريعة</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">الرئيسية</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">حول البنك</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">الخدمات المصرفية</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">الأسعار والرسوم</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">الوظائف</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold text-lg mb-4">خدمات العملاء</h4>
                    <ul class="space-y-2">
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">تواصل معنا</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">الشكاوى والمقترحات</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">الأسئلة الشائعة</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">المواقع والشعب</a></li>
                        <li><a href="#" class="text-gray-400 hover:text-white transition duration-300">سياسة الخصوصية</a></li>
                    </ul>
                </div>
                
                <div>
                    <h4 class="font-bold text-lg mb-4">تواصل معنا</h4>
                    <div class="space-y-3 text-gray-400">
                        <div class="flex items-start space-x-2 space-x-reverse">
                            <i class="fas fa-map-marker-alt mt-1"></i>
                            <span>طرابلس - ليبيا</span>
                        </div>
                        <div class="flex items-center space-x-2 space-x-reverse">
                            <i class="fas fa-phone"></i>
                            <span>+218 21 363 0386</span>
                        </div>
                        <div class="flex items-center space-x-2 space-x-reverse">
                            <i class="fas fa-envelope"></i>
                            <span>info@wahda.ly</span>
                        </div>
                        
                        <div class="flex space-x-4 space-x-reverse mt-4">
                            <a href="#" class="text-gray-400 hover:text-white">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="#" class="text-gray-400 hover:text-white">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="#" class="text-gray-400 hover:text-white">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="#" class="text-gray-400 hover:text-white">
                                <i class="fab fa-instagram"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="border-t border-gray-800 mt-8 pt-8 text-center text-gray-500 text-sm">
                <p>© 2023 بنك الوحدة المصرفي. جميع الحقوق محفوظة.</p>
            </div>
        </div>
    </footer>
    
    </footer>
    
    <script src="../assets/js/charts.js"></script>
    <script src="../assets/js/forms.js"></script>
    <script src="../assets/js/transitions.js"></script>

    <script>// assets/js/main.js
// assets/js/main.js
// هذا الملف يحتوي على جميع وظائف JavaScript الأساسية للمشروع.

// --------------------------------------------------------------------------------------
// 1. تعريفات الدردشة التلقائية (المتغيرات والدوال)
// --------------------------------------------------------------------------------------

const botMessages = {
    greeting: "مرحباً بك في خدمة الدردشة الآلية لبنك الوحدة المصرفي! كيف يمكنني مساعدتك اليوم؟",
    default: "لم أفهم طلبك. يرجى اختيار أحد الخيارات المتاحة أو إعادة صياغة سؤالك. للمساعدة المباشرة، يمكنك اختيار 'تحدث مع موظف'.",
    options_list: "يمكنك اختيار أحد الخيارات التالية أو كتابة استفسارك:\n\n" + 
                 "1.  **استعلام عن الرصيد**\n" +
                 "2.  **آخر المعاملات**\n" +
                 "3.  **حالة القروض**\n" +
                 "4.  **تغيير كلمة المرور**\n" +
                 "5.  **فروع البنك ومواعيد العمل**\n" +
                 "6.  **تحدث مع موظف**",
    ask_account_number: "الرجاء إدخال **رقم الحساب** الذي ترغب بالاستعلام عنه.",
    typing_indicator: "البوت يكتب...",
    error_message: "عذراً، حدث خطأ أثناء معالجة طلبك. يرجى المحاولة لاحقاً أو الاتصال بالدعم الفني.",
    start_new_chat_prompt: "يمكنك كتابة 'بدء جديد' أو 'menu' للعودة إلى القائمة الرئيسية.",
};

function addMessage(sender, message) {
    const chatMessages = document.getElementById('chatMessages');
    if (!chatMessages) return;

    const newMessage = document.createElement('div');
    newMessage.className = `mb-4 ${sender === 'bot' ? '' : 'text-right'}`;

    let messageContent = message;
    messageContent = messageContent.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
    messageContent = messageContent.replace(/\n/g, '<br>');

    newMessage.innerHTML = `
        <div class="${sender === 'bot' ? 'bg-green-100 rounded-lg rounded-tr-none' : 'bg-gray-100 rounded-lg rounded-tl-none'} text-gray-800 p-3 inline-block max-w-xs leading-relaxed">
            ${messageContent}
        </div>
        <p class="text-xs text-gray-500 mt-1 ${sender === 'bot' ? 'text-right' : ''}">
            ${new Date().toLocaleTimeString('ar-EG', {hour: '2-digit', minute:'2-digit'})}
        </p>
    `;
    chatMessages.appendChild(newMessage);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

async function botResponse(userMessage) {
    addMessage('bot', botMessages.typing_indicator);

    try {
        const apiPath = '/bank-system/public/api/chat_api.php'; 

        const response = await fetch(apiPath, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ message: userMessage }),
        });

        const data = await response.json();

        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages && chatMessages.lastChild && chatMessages.lastChild.textContent.includes(botMessages.typing_indicator)) {
            chatMessages.removeChild(chatMessages.lastChild);
        }

        if (data.status === 'success') {
            addMessage('bot', data.message);
        } else {
            addMessage('bot', `حدث خطأ: ${data.message || botMessages.error_message}`);
        }
        
        // توجيه المحادثة بناءً على 'next_state' من الـ API
        if (data.next_state === 'ask_service_choice') {
            setTimeout(() => addMessage('bot', botMessages.options_list), 500);
            setTimeout(() => addMessage('bot', botMessages.start_new_chat_prompt), 1000);
        } else if (data.next_state === 'ask_account_number') {
            setTimeout(() => addMessage('bot', botMessages.ask_account_number), 500);
            setTimeout(() => addMessage('bot', botMessages.start_new_chat_prompt), 1000);
        } else if (data.next_state === 'show_options_after_service') {
            setTimeout(() => addMessage('bot', botMessages.options_list), 500);
            setTimeout(() => addMessage('bot', botMessages.start_new_chat_prompt), 1000);
        } else if (data.next_state === 'ask_initial_options') {
            setTimeout(() => addMessage('bot', botMessages.options_list), 500);
        } else {
            setTimeout(() => addMessage('bot', botMessages.options_list), 500);
            setTimeout(() => addMessage('bot', botMessages.start_new_chat_prompt), 1000);
        }

    } catch (error) {
        console.error('Error communicating with chat API:', error);
        const chatMessages = document.getElementById('chatMessages');
        if (chatMessages && chatMessages.lastChild && chatMessages.lastChild.textContent.includes(botMessages.typing_indicator)) {
            chatMessages.removeChild(chatMessages.lastChild);
        }
        addMessage('bot', botMessages.error_message);
        setTimeout(() => addMessage('bot', botMessages.options_list), 500);
        setTimeout(() => addMessage('bot', botMessages.start_new_chat_prompt), 1000);
    }
}


// --------------------------------------------------------------------------------------
// 2. وظائف الشريط الجانبي (Sidebar Toggle Functions)
// --------------------------------------------------------------------------------------

function setupSidebarToggle() {
    const sidebar = document.getElementById('sidebar');
    const mobileToggle = document.getElementById('sidebar-toggle');
    const desktopToggle = document.getElementById('desktop-sidebar-toggle');

    // MOBILE SIDEBAR TOGGLE
    if (mobileToggle && sidebar) {
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('hidden');
            sidebar.classList.toggle('-translate-x-full');
            sidebar.classList.toggle('translate-x-0');

            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu) {
                mobileMenu.classList.add('hidden');
            }
            if (!sidebar.classList.contains('hidden')) {
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            } else {
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
        });
    }

    // DESKTOP SIDEBAR TOGGLE (Collapsible behavior)
    if (desktopToggle && sidebar) {
        desktopToggle.addEventListener('click', function() {
            const isCollapsing = !sidebar.classList.contains('collapsed');
            sidebar.classList.toggle('collapsed');
            
            const icon = desktopToggle.querySelector('i');
            icon.style.transition = 'transform 0.3s ease';
            if (isCollapsing) {
                icon.style.transform = 'rotate(90deg)';
                setTimeout(() => {
                    icon.classList.replace('fa-bars', 'fa-indent');
                    icon.style.transform = 'rotate(0deg)';
                }, 150);
            } else {
                icon.style.transform = 'rotate(90deg)';
                setTimeout(() => {
                    icon.classList.replace('fa-indent', 'fa-bars');
                    icon.style.transform = 'rotate(0deg)';
                }, 150);
            }
            setTimeout(() => {
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }, 300);
        });

        const icon = desktopToggle.querySelector('i');
        if (icon) {
            if (sidebar.classList.contains('collapsed')) {
                icon.classList.add('fa-indent');
                icon.classList.remove('fa-bars');
            } else {
                icon.classList.add('fa-bars');
                icon.classList.remove('fa-indent');
            }
        }
    }

    if (window.innerWidth >= 768 && localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
    
    // Mobile Menu Toggle (قائمة الموبايل العلوية، منفصلة عن الشريط الجانبي)
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');

    if (mobileMenuButton && mobileMenu) {
        mobileMenuButton.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
            
            if (sidebar && !sidebar.classList.contains('hidden') && sidebar.classList.contains('translate-x-0')) {
                sidebar.classList.add('hidden');
                sidebar.classList.add('-translate-x-full');
                sidebar.classList.remove('translate-x-0');
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
        });
    }
} // نهاية setupSidebarToggle function


// --------------------------------------------------------------------------------------
// 3. وظائف حاسبة القروض (Loan Calculator Functions)
// --------------------------------------------------------------------------------------

function setupLoanCalculator() {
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
        
        if (calculatedMonthlyPayment) {
            calculatedMonthlyPayment.textContent = new Intl.NumberFormat().format(monthlyPayment.toFixed(2)) + ' LYD';
        }
        if (calculatedTotalAmount) {
            calculatedTotalAmount.textContent = new Intl.NumberFormat().format(totalAmount.toFixed(2)) + ' LYD';
        }
        if (calculatedTotalInterest) {
            calculatedTotalInterest.textContent = new Intl.NumberFormat().format(totalInterest.toFixed(2)) + ' LYD';
        }
    }

    if (loanAmount && loanTerm) {
        loanAmount.addEventListener('input', calculateLoan);
        loanTerm.addEventListener('input', calculateLoan);
        calculateLoan();
    }
}


// --------------------------------------------------------------------------------------
// 4. وظائف الرسوم المتحركة (Animation Functions)
// --------------------------------------------------------------------------------------

function setupAnimations() {
    const animateOnScroll = function() {
        const elements = document.querySelectorAll('.card');
        
        elements.forEach(element => {
            const elementPosition = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if (elementPosition < windowHeight - 100) {
                element.classList.add('slide-in');
            }
        });
    };
    
    animateOnScroll();
    window.addEventListener('scroll', animateOnScroll);
}


// --------------------------------------------------------------------------------------
// 5. عند تحميل DOM (DOM Ready) - تشغيل جميع وظائف التهيئة
// --------------------------------------------------------------------------------------
document.addEventListener('DOMContentLoaded', function() {
    // تهيئة الشريط الجانبي (Sidebar)
    setupSidebarToggle(); 

    // تهيئة حاسبة القروض (إذا كانت موجودة في الصفحة)
    setupLoanCalculator(); 

    // تهيئة الرسوم المتحركة عند التمرير (إذا كانت موجودة في الصفحة)
    setupAnimations(); 

    // تهيئة الدردشة التلقائية
    const chatButton = document.getElementById('chatButton');
    const chatWindow = document.getElementById('chatWindow');
    const closeChat = document.getElementById('closeChat');
    const chatInput = document.querySelector('#chatWindow input[type="text"]');
    const sendButton = document.querySelector('#chatWindow button');

    if (chatButton && chatWindow && closeChat && chatInput && sendButton) {
        chatButton.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                chatWindow.style.width = '90vw';
                chatWindow.style.bottom = '80px';
                chatWindow.style.right = '10px';
            }
            
            chatWindow.classList.toggle('hidden');
            
            if (!chatWindow.classList.contains('hidden')) {
                // عند فتح الدردشة، امسح الرسائل القديمة (اختياري) واعرض رسالة الترحيب والخيارات
                const chatMessages = document.getElementById('chatMessages');
                if (chatMessages) {
                    chatMessages.innerHTML = ''; // امسح الرسائل السابقة
                }

                setTimeout(() => {
                    if (chatMessages) {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                }, 100);
                addMessage('bot', botMessages.greeting);
                // *** التعديل هنا: عرض الخيارات الأساسية عند فتح الدردشة ***
                setTimeout(() => addMessage('bot', botMessages.options_list), 1000); 
                chatInput.focus(); 
            }
        });

        closeChat.addEventListener('click', function() {
            chatWindow.classList.add('hidden');
        });

        function handleUserInput() {
            const userMessage = chatInput.value.trim();
            if (userMessage) {
                addMessage('user', userMessage);
                chatInput.value = '';
                botResponse(userMessage);
            }
        }

        sendButton.addEventListener('click', handleUserInput);

        chatInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault(); 
                handleUserInput();
            }
        });
    }
});
    </script>
</body>
</html>