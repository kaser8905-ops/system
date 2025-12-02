// assets/js/main.js

// Sidebar Toggle Functions
function setupSidebarToggle() {
    const sidebar = document.getElementById('sidebar');
    const mobileToggle = document.getElementById('sidebar-toggle');
    const desktopToggle = document.getElementById('desktop-sidebar-toggle');

    // Mobile Toggle
    if (mobileToggle) {
        mobileToggle.addEventListener('click', function() {
            sidebar.classList.toggle('open');
            const mobileMenu = document.getElementById('mobile-menu');
            if (mobileMenu) {
                mobileMenu.classList.add('hidden');
            }
            // Toggle body scroll lock
            if (sidebar.classList.contains('open')) {
                document.documentElement.style.overflow = 'hidden';
                document.body.style.overflow = 'hidden';
            } else {
                document.documentElement.style.overflow = '';
                document.body.style.overflow = '';
            }
        });
    }

    // Enhanced Desktop Toggle
    if (desktopToggle) {
        desktopToggle.addEventListener('click', function() {
            const isCollapsing = !sidebar.classList.contains('collapsed');
            sidebar.classList.toggle('collapsed');
            
            // Update button icon with animation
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
            // Save state only after transition completes
            setTimeout(() => {
                localStorage.setItem('sidebarCollapsed', sidebar.classList.contains('collapsed'));
            }, 300);
        });

        // Initialize icons and state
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

    // Initialize sidebar state from localStorage
    if (localStorage.getItem('sidebarCollapsed') === 'true') {
        sidebar.classList.add('collapsed');
    }
}

// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', function() {
    const mobileMenuButton = document.getElementById('mobile-menu-button');
    const mobileMenu = document.getElementById('mobile-menu');
    const sidebar = document.getElementById('sidebar');

    if (mobileMenuButton && mobileMenu) {
        mobileMenuButton.addEventListener('click', function() {
            mobileMenu.classList.toggle('hidden');
            
            // Close sidebar if open
            if (sidebar) {
                sidebar.classList.remove('open');
            }
        });
    }
});


// Enhanced Chat Functionality
const botMessages = {
    greeting: "مرحباً بك في خدمة الدردشة الآلية! كيف يمكنني مساعدتك اليوم؟",
    default: "للمزيد من المساعدة، يرجى الاتصال بمركز خدمة العملاء على الرقم 16100.",
    options: "يمكنك اختيار أحد الخيارات التالية:\n1. استعلام عن الحساب\n2. التحويلات المالية\n3. طلب قرض\n4. خدمات البطاقات\n5. التواصل مع خدمة العملاء",
    account: "للاستعلام عن رصيد حسابك:\n1. انتقل إلى قسم 'الحسابات' في القائمة الرئيسية\n2. اختر نوع الحساب\n3. ستظهر لك كافة التفاصيل مع الرصيد الحالي",
    transfer: "لإجراء تحويل مالي:\n1. انتقل إلى قسم 'التحويلات'\n2. اختر نوع التحويل\n3. أدخل تفاصيل المستفيد والمبلغ\n4. تأكد من المعلومات ثم اضغط 'إرسال'",
    loan: "لطلب قرض:\n1. انتقل إلى قسم 'القروض'\n2. اختر نوع القرض المطلوب\n3. املأ نموذج الطلب\n4. سيتواصل معك ممثلنا خلال 24 ساعة",
    card: "لخدمات البطاقات:\n1. بلغ عن ضياع أو سرقة البطاقة فوراً\n2. يمكنك طلب إصدار جديد من خلال قسم 'البطاقات'\n3. لمتابعة الطلب اختر 'تتبع طلبات البطاقات'",
    human: "جارٍ تحويلك إلى أحد ممثلي خدمة العملاء. الرجاء الانتظار...\nيمكنك التواصل معنا مباشرة على الرقم 16100"
};

function addMessage(sender, message) {
    const chatMessages = document.getElementById('chatMessages');
    if (!chatMessages) return;

    const newMessage = document.createElement('div');
    newMessage.className = `mb-4 ${sender === 'bot' ? '' : 'text-right'}`;
    newMessage.innerHTML = `
        <div class="${sender === 'bot' ? 'bg-green-100 rounded-lg rounded-tr-none' : 'bg-gray-100 rounded-lg rounded-tl-none'} text-gray-800 p-3 inline-block max-w-xs">
            ${message}
        </div>
        <p class="text-xs text-gray-500 mt-1 ${sender === 'bot' ? 'text-right' : ''}">
            ${new Date().toLocaleTimeString('ar-EG', {hour: '2-digit', minute:'2-digit'})}
        </p>
    `;
    chatMessages.appendChild(newMessage);
    chatMessages.scrollTop = chatMessages.scrollHeight;
}

function botResponse(userMessage) {
    setTimeout(() => {
        if (/1|الحساب|رصيد/i.test(userMessage)) {
            addMessage('bot', botMessages.account);
            addMessage('bot', botMessages.options);
        } 
        else if (/2|تحويل|تحويلات/i.test(userMessage)) {
            addMessage('bot', botMessages.transfer);
            addMessage('bot', botMessages.options);
        } 
        else if (/3|قرض|قروض/i.test(userMessage)) {
            addMessage('bot', botMessages.loan);
            addMessage('bot', botMessages.options);
        } 
        else if (/4|بطاقة|بطاقات/i.test(userMessage)) {
            addMessage('bot', botMessages.card);
            addMessage('bot', botMessages.options);
        } 
        else if (/5|إنسان|موظف|ممثل/i.test(userMessage)) {
            addMessage('bot', botMessages.human);
        }
        else {
            addMessage('bot', botMessages.default);
            addMessage('bot', botMessages.options);
        }
    }, 1000);
}

document.addEventListener('DOMContentLoaded', function() {
    setupSidebarToggle(); // Ensure sidebar toggle is set up on all pages

    const chatButton = document.getElementById('chatButton');
    const chatWindow = document.getElementById('chatWindow');
    const closeChat = document.getElementById('closeChat');
    const chatInput = document.querySelector('#chatWindow input[type="text"]');
    const sendButton = document.querySelector('#chatWindow button');

    if (chatButton && chatWindow && closeChat) {
        // Chat Toggle with better mobile experience
        chatButton.addEventListener('click', function() {
            if (window.innerWidth <= 768) {
                chatWindow.style.width = '90vw';
                chatWindow.style.bottom = '80px';
                chatWindow.style.right = '10px';
            }
            
            chatWindow.classList.toggle('hidden');
            
            // Scroll to bottom when chat opens
            if (!chatWindow.classList.contains('hidden')) {
                setTimeout(() => {
                    const chatMessages = document.getElementById('chatMessages');
                    if (chatMessages) {
                        chatMessages.scrollTop = chatMessages.scrollHeight;
                    }
                }, 100);
            }
        });

        closeChat.addEventListener('click', function() {
            chatWindow.classList.add('hidden');
        });

        // Initialize chat with greeting
        setTimeout(() => addMessage('bot', botMessages.greeting), 500);
        setTimeout(() => addMessage('bot', botMessages.options), 1500);

        // Handle user input
        function handleUserInput() {
            const userMessage = chatInput.value.trim();
            if (userMessage) {
                addMessage('user', userMessage);
                chatInput.value = '';
                botResponse(userMessage);
            }
        }

        if (chatInput) {
            chatInput.addEventListener('keypress', function(e) {
                if (e.key === 'Enter') handleUserInput();
            });
        }
        if (sendButton) {
            sendButton.addEventListener('click', handleUserInput);
        }
    }
});