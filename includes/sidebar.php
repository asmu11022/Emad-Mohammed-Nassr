<?php // includes/sidebar.php ?>
<div class="col-md-2 sidebar">
    <div class="list-group list-group-flush">
        <div class="sidebar-header">القائمة الرئيسية</div>

        <a href="/dashboard.php"
           class="list-group-item list-group-item-action <?= basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : '' ?>">
            <i class="bi bi-speedometer2"></i> لوحة التحكم
        </a>

        <?php if (hasRole('admin')): ?>
        <div class="sidebar-header mt-2">إدارة المستخدمين</div>
        <a href="/admin/students.php"
           class="list-group-item list-group-item-action <?= basename($_SERVER['PHP_SELF']) == 'students.php' ? 'active' : '' ?>">
            <i class="bi bi-people"></i> الطلاب
        </a>
        <a href="/admin/teachers.php"
           class="list-group-item list-group-item-action <?= basename($_SERVER['PHP_SELF']) == 'teachers.php' ? 'active' : '' ?>">
            <i class="bi bi-person-badge"></i> المعلمون
        </a>

        <div class="sidebar-header mt-2">المواد والدرجات</div>
        <a href="/admin/courses.php"
           class="list-group-item list-group-item-action <?= basename($_SERVER['PHP_SELF']) == 'courses.php' ? 'active' : '' ?>">
            <i class="bi bi-book"></i> المواد الدراسية
        </a>
        <a href="/admin/grades.php"
           class="list-group-item list-group-item-action <?= basename($_SERVER['PHP_SELF']) == 'grades.php' ? 'active' : '' ?>">
            <i class="bi bi-award"></i> الدرجات
        </a>

        <div class="sidebar-header mt-2">النظام</div>
        <a href="/admin/users.php"
           class="list-group-item list-group-item-action <?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
            <i class="bi bi-shield-lock"></i> المستخدمون
        </a>

        <?php elseif (hasRole('teacher')): ?>
        <div class="sidebar-header mt-2">الصفحات</div>
        <a href="/admin/courses.php" class="list-group-item list-group-item-action">
            <i class="bi bi-book"></i> موادي
        </a>
        <a href="/admin/grades.php" class="list-group-item list-group-item-action">
            <i class="bi bi-award"></i> الدرجات
        </a>

        <?php elseif (hasRole('student')): ?>
        <div class="sidebar-header mt-2">الصفحات</div>
        <a href="/admin/grades.php" class="list-group-item list-group-item-action">
            <i class="bi bi-award"></i> درجاتي
        </a>
        <?php endif; ?>
    </div>
</div>
