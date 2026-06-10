<?php
require_once 'includes/config.php';
requireLogin();

$db = getDB();
$pageTitle = 'لوحة التحكم';

// إحصائيات
$stats = [];
$stats['students'] = $db->query('SELECT COUNT(*) as c FROM students')->fetch_assoc()['c'];
$stats['teachers'] = $db->query('SELECT COUNT(*) as c FROM teachers')->fetch_assoc()['c'];
$stats['courses']  = $db->query('SELECT COUNT(*) as c FROM courses')->fetch_assoc()['c'];
$stats['grades']   = $db->query('SELECT COUNT(*) as c FROM grades')->fetch_assoc()['c'];

// آخر 5 طلاب
$recentStudents = $db->query('SELECT s.full_name, u.email, u.role, s.created_at
    FROM students s JOIN users u ON s.user_id = u.id
    ORDER BY s.created_at DESC LIMIT 5');

// أعلى الدرجات
$topGrades = $db->query('SELECT s.full_name, c.course_name, g.grade, g.semester
    FROM grades g
    JOIN students s ON g.student_id = s.id
    JOIN courses c ON g.course_id = c.id
    ORDER BY g.grade DESC LIMIT 5');

require_once 'includes/header.php';
?>

<div class="row">
    <?php require_once 'includes/sidebar.php'; ?>

    <div class="col-md-10 main-content">
        <div class="page-header">
            <h4><i class="bi bi-speedometer2"></i> لوحة التحكم</h4>
            <span class="text-muted small">مرحباً، <?= htmlspecialchars($_SESSION['username']) ?></span>
        </div>

        <!-- إحصائيات -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="stat-card bg-primary">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="number"><?= $stats['students'] ?></div>
                            <div>الطلاب</div>
                        </div>
                        <div class="icon"><i class="bi bi-people"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-success">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="number"><?= $stats['teachers'] ?></div>
                            <div>المعلمون</div>
                        </div>
                        <div class="icon"><i class="bi bi-person-badge"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-warning">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="number"><?= $stats['courses'] ?></div>
                            <div>المواد</div>
                        </div>
                        <div class="icon"><i class="bi bi-book"></i></div>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="stat-card bg-info">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="number"><?= $stats['grades'] ?></div>
                            <div>الدرجات</div>
                        </div>
                        <div class="icon"><i class="bi bi-award"></i></div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <!-- آخر الطلاب -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-people"></i> آخر الطلاب المسجلين
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>الاسم</th>
                                    <th>البريد</th>
                                    <th>التاريخ</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $recentStudents->fetch_assoc()): ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td><small><?= htmlspecialchars($row['email']) ?></small></td>
                                    <td><small class="text-muted"><?= date('Y/m/d', strtotime($row['created_at'])) ?></small></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- أعلى الدرجات -->
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header">
                        <i class="bi bi-trophy"></i> أعلى الدرجات
                    </div>
                    <div class="card-body p-0">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>الطالب</th>
                                    <th>المادة</th>
                                    <th>الدرجة</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($row = $topGrades->fetch_assoc()):
                                    $g = $row['grade'];
                                    $cls = $g >= 90 ? 'grade-a' : ($g >= 75 ? 'grade-b' : ($g >= 60 ? 'grade-c' : 'grade-d'));
                                ?>
                                <tr>
                                    <td><?= htmlspecialchars($row['full_name']) ?></td>
                                    <td><small><?= htmlspecialchars($row['course_name']) ?></small></td>
                                    <td><span class="grade-badge <?= $cls ?>"><?= $g ?></span></td>
                                </tr>
                                <?php endwhile; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <?php if (hasRole('admin')): ?>
        <!-- روابط سريعة -->
        <div class="card">
            <div class="card-header"><i class="bi bi-lightning"></i> إجراءات سريعة</div>
            <div class="card-body">
                <a href="/admin/students.php?action=add" class="btn btn-primary me-2">
                    <i class="bi bi-person-plus"></i> إضافة طالب
                </a>
                <a href="/admin/teachers.php?action=add" class="btn btn-success me-2">
                    <i class="bi bi-person-badge"></i> إضافة معلم
                </a>
                <a href="/admin/courses.php?action=add" class="btn btn-warning me-2">
                    <i class="bi bi-book-half"></i> إضافة مادة
                </a>
                <a href="/admin/grades.php?action=add" class="btn btn-info">
                    <i class="bi bi-plus-circle"></i> إضافة درجة
                </a>
            </div>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
