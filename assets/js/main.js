// assets/js/main.js

// تأكيد الحذف
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.btn-delete').forEach(function (btn) {
        btn.addEventListener('click', function (e) {
            if (!confirm('هل أنت متأكد من الحذف؟ لا يمكن التراجع عن هذا الإجراء.')) {
                e.preventDefault();
            }
        });
    });

    // إخفاء التنبيهات تلقائياً بعد 4 ثوانٍ
    setTimeout(function () {
        document.querySelectorAll('.alert').forEach(function (alert) {
            alert.style.transition = 'opacity 0.5s';
            alert.style.opacity = '0';
            setTimeout(() => alert.remove(), 500);
        });
    }, 4000);
});

// دالة لتحديد لون الدرجة
function gradeClass(grade) {
    if (grade >= 90) return 'grade-a';
    if (grade >= 75) return 'grade-b';
    if (grade >= 60) return 'grade-c';
    return 'grade-d';
}
