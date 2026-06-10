<?php
require_once '../includes/config.php';
requireLogin();

$db = getDB();
$pageTitle = 'الدرجات';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// حذف
if ($action === 'delete' && $id > 0 && hasRole('admin')) {
    $stmt = $db->prepare('DELETE FROM grades WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute() ? setFlash('success', 'تم حذف الدرجة.') : setFlash('error', 'خطأ.');
    header('Location: grades.php'); exit();
}

// إضافة / تعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $studentId = (int)($_POST['student_id'] ?? 0);
    $courseId  = (int)($_POST['course_id'] ?? 0);
    $grade     = (float)($_POST['grade'] ?? 0);
    $semester  = clean($_POST['semester'] ?? '');
    $editId    = (int)($_POST['edit_id'] ?? 0);

    if ($studentId === 0 || $courseId === 0 || empty($semester)) {
        setFlash('error', 'جميع الحقول مطلوبة.');
    } elseif ($grade < 0 || $grade > 100) {
        setFlash('error', 'الدرجة يجب أن تكون بين 0 و 100.');
    } elseif ($editId > 0) {
        $stmt = $db->prepare('UPDATE grades SET student_id=?,course_id=?,grade=?,semester=? WHERE id=?');
        $stmt->bind_param('iidsi', $studentId, $courseId, $grade, $semester, $editId);
        $stmt->execute() ? setFlash('success', 'تم تعديل الدرجة.') : setFlash('error', 'الدرجة موجودة مسبقاً لهذا الطالب في هذه المادة والفصل.');
    } else {
        $stmt = $db->prepare('INSERT INTO grades (student_id,course_id,grade,semester) VALUES (?,?,?,?)');
        $stmt->bind_param('iids', $studentId, $courseId, $grade, $semester);
        $stmt->execute() ? setFlash('success', 'تم إضافة الدرجة.') : setFlash('error', 'خطأ - ربما الدرجة موجودة مسبقاً.');
    }
    header('Location: grades.php'); exit();
}

$editGrade = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT * FROM grades WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editGrade = $stmt->get_result()->fetch_assoc();
}

// فلترة حسب الدور
$students = $db->query('SELECT id, full_name FROM students ORDER BY full_name');
$courses  = $db->query('SELECT id, course_name FROM courses ORDER BY course_name');

if (hasRole('student')) {
    // الطالب يرى درجاته فقط
    $stmt = $db->prepare('SELECT g.*,s.full_name as student_name,c.course_name
        FROM grades g JOIN students s ON g.student_id=s.id JOIN courses c ON g.course_id=c.id
        JOIN users u ON s.user_id=u.id WHERE u.id=? ORDER BY g.created_at DESC');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $grades = $stmt->get_result();
} elseif (hasRole('teacher')) {
    // المعلم يرى درجات موادّه فقط
    $stmt = $db->prepare('SELECT g.*,s.full_name as student_name,c.course_name
        FROM grades g JOIN students s ON g.student_id=s.id JOIN courses c ON g.course_id=c.id
        JOIN teachers t ON c.teacher_id=t.id JOIN users u ON t.user_id=u.id
        WHERE u.id=? ORDER BY g.created_at DESC');
    $stmt->bind_param('i', $_SESSION['user_id']);
    $stmt->execute();
    $grades = $stmt->get_result();
} else {
    // Admin يرى الكل
    $grades = $db->query('SELECT g.*,s.full_name as student_name,c.course_name
        FROM grades g JOIN students s ON g.student_id=s.id JOIN courses c ON g.course_id=c.id
        ORDER BY g.created_at DESC');
}

require_once '../includes/header.php';
?>

<div class="row">
    <?php require_once '../includes/sidebar.php'; ?>
    <div class="col-md-10 main-content">

        <div class="page-header">
            <h4><i class="bi bi-award"></i> الدرجات</h4>
            <?php if (hasRole('admin') || hasRole('teacher')): ?>
            <a href="grades.php?action=add" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة درجة
            </a>
            <?php endif; ?>
        </div>

        <?php if (($action === 'add' || $action === 'edit') && (hasRole('admin') || hasRole('teacher'))): ?>
        <div class="card mb-4">
            <div class="card-header"><?= $editGrade ? 'تعديل درجة' : 'إضافة درجة جديدة' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="edit_id" value="<?= $editGrade['id'] ?? 0 ?>">
                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">الطالب *</label>
                            <select name="student_id" class="form-select" required>
                                <option value="">-- اختر --</option>
                                <?php while ($s = $students->fetch_assoc()): ?>
                                <option value="<?= $s['id'] ?>"
                                    <?= ($editGrade['student_id'] ?? 0) == $s['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['full_name']) ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">المادة *</label>
                            <select name="course_id" class="form-select" required>
                                <option value="">-- اختر --</option>
                                <?php
                                $courses->data_seek(0);
                                while ($c = $courses->fetch_assoc()):
                                ?>
                                <option value="<?= $c['id'] ?>"
                                    <?= ($editGrade['course_id'] ?? 0) == $c['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($c['course_name']) ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">الدرجة (0-100) *</label>
                            <input type="number" name="grade" class="form-control"
                                   value="<?= $editGrade['grade'] ?? '' ?>"
                                   min="0" max="100" step="0.5" required>
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">الفصل الدراسي *</label>
                            <select name="semester" class="form-select" required>
                                <?php foreach (['الفصل الأول','الفصل الثاني','الفصل الصيفي'] as $sem): ?>
                                <option value="<?= $sem ?>"
                                    <?= ($editGrade['semester'] ?? '') === $sem ? 'selected' : '' ?>>
                                    <?= $sem ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> <?= $editGrade ? 'حفظ' : 'إضافة' ?>
                    </button>
                    <a href="grades.php" class="btn btn-secondary ms-2">إلغاء</a>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">سجل الدرجات (<?= $grades->num_rows ?>)</div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الطالب</th>
                                <th>المادة</th>
                                <th>الدرجة</th>
                                <th>التقدير</th>
                                <th>الفصل</th>
                                <th>التاريخ</th>
                                <?php if (hasRole('admin') || hasRole('teacher')): ?><th>إجراءات</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($g = $grades->fetch_assoc()):
                                $grade = $g['grade'];
                                if ($grade >= 90)      { $cls = 'grade-a'; $letter = 'ممتاز'; }
                                elseif ($grade >= 75)  { $cls = 'grade-b'; $letter = 'جيد جداً'; }
                                elseif ($grade >= 60)  { $cls = 'grade-c'; $letter = 'جيد'; }
                                else                    { $cls = 'grade-d'; $letter = 'راسب'; }
                            ?>
                            <tr>
                                <td><?= $g['id'] ?></td>
                                <td><?= htmlspecialchars($g['student_name']) ?></td>
                                <td><?= htmlspecialchars($g['course_name']) ?></td>
                                <td><strong><?= $grade ?></strong></td>
                                <td><span class="grade-badge <?= $cls ?>"><?= $letter ?></span></td>
                                <td><?= htmlspecialchars($g['semester']) ?></td>
                                <td><?= date('Y/m/d', strtotime($g['created_at'])) ?></td>
                                <?php if (hasRole('admin') || hasRole('teacher')): ?>
                                <td>
                                    <a href="grades.php?action=edit&id=<?= $g['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <?php if (hasRole('admin')): ?>
                                    <a href="grades.php?action=delete&id=<?= $g['id'] ?>"
                                       class="btn btn-sm btn-danger btn-delete">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                            <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
