// assets/js/charts.js
// هذا الملف يمكن أن يحتوي على منطق تهيئة وتحديث الرسوم البيانية.
// ستحتاج إلى تضمين مكتبة Chart.js في ملف header.php الخاص بك:
// <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

document.addEventListener('DOMContentLoaded', function() {
    // مثال على رسم بياني بسيط (يمكنك استخدامه في admin/index.php أو staff/index.php)
    const ctx = document.getElementById('myChart'); // تأكد من وجود <canvas id="myChart"></canvas> في صفحتك

    if (ctx) {
        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو'],
                datasets: [{
                    label: 'التحويلات الشهرية',
                    data: [1200, 1900, 3000, 5000, 2000, 3000],
                    backgroundColor: 'rgba(57, 209, 57, 0.6)', // var(--primary) with opacity
                    borderColor: 'rgba(57, 209, 57, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });
    }
});