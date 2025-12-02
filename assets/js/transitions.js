// assets/js/transitions.js

document.addEventListener('DOMContentLoaded', function() {
    // Animate elements on scroll
    const animateOnScroll = function() {
        const elements = document.querySelectorAll('.card'); // تطبيق على جميع البطاقات

        elements.forEach(element => {
            const elementPosition = element.getBoundingClientRect().top;
            const windowHeight = window.innerHeight;
            
            if (elementPosition < windowHeight - 100) { // عندما يصبح العنصر 100 بكسل فوق الجزء المرئي
                element.classList.add('slide-in');
            }
        });
    };
    
    // Run animation initially
    animateOnScroll();
    
    // Run animation on scroll
    window.addEventListener('scroll', animateOnScroll);

    // يمكنك إضافة المزيد من منطق الانتقالات هنا
    // مثال: تأثير تلاشي للعناصر عند تحميل الصفحة
    const fadeElements = document.querySelectorAll('.fade-in');
    fadeElements.forEach((el, index) => {
        el.style.opacity = 0;
        setTimeout(() => {
            el.style.transition = 'opacity 0.8s ease-out';
            el.style.opacity = 1;
        }, 100 * index); // تأخير بسيط لكل عنصر
    });
});