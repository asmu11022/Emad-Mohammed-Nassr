<?php
require_once '../includes/config.php';
requireLogin();

$db = getDB();
$pageTitle = 'المواد الدراسية';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// حذف
if ($action === 'delete' && $id > 0 && hasRole('admin')) {
    $stmt = $db->prepare('DELETE FROM courses WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute() ? setFlash('success', 'تم حذف المادة.') : setFlash('error', 'خطأ.');
    header('Location: courses.php'); exit();
}

// إضافة / تعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name      = clean($_POST['course_name'] ?? '');
    $desc      = clean($_POST['description'] ?? '');
    $maxSt     = (int)($_POST['max_students'] ?? 30);
    $teacherId = (int)($_POST['teacher_id'] ?? 0);
    $editId    = (int)($_POST['edit_id'] ?? 0);

    if (empty($name) || $teacherId === 0) {
        setFlash('error', 'اسم المادة والمعلم مطلوبان.');
    } elseif ($editId > 0) {
        $stmt = $db->prepare('UPDATE courses SET course_name=?,description=?,max_students=?,teacher_id=? WHERE id=?');
        $stmt->bind_param('ssiii', $name, $desc, $maxSt, $teacherId, $editId);
        $stmt->execute() ? setFlash('success', 'تم التعديل.') : setFlash('error', 'خطأ.');
    } else {
        $stmt = $db->prepare('INSERT INTO courses (teacher_id,course_name,description,max_students) VALUES (?,?,?,?)');
        $stmt->bind_param('issi', $teacherId, $name, $desc, $maxSt);
        $stmt->execute() ? setFlash('success', 'تم إضافة المادة.') : setFlash('error', 'خطأ.');
    }
    header('Location: courses.php'); exit();
}

$editCourse = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT * FROM courses WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editCourse = $stmt->get_result()->fetch_assoc();
}

$teachers = $db->query('SELECT id, full_name FROM teachers ORDER BY full_name');
$courses = $db->query('SELECT c.*,t.full_name as teacher_name,
    (SELECT COUNT(*) FROM grades g WHERE g.course_id = c.id) as student_count
    FROM courses c JOIN teachers t ON c.teacher_id=t.id ORDER BY c.id DESC');

require_once '../includes/header.php';
?>

<div class="row">
    <?php require_once '../includes/sidebar.php'; ?>
    <div class="col-md-10 main-content">

        <div class="page-header">
            <h4><i class="bi bi-book"></i> المواد الدراسية</h4>
            <a href="courses.php?action=add" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة مادة
            </a>
        </div>

        <?php if ($action === 'add' || $action === 'edit'): ?>
        <div class="card mb-4">
            <div class="card-header"><?= $editCourse ? 'تعديل مادة' : 'إضافة مادة جديدة' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="edit_id" value="<?= $editCourse['id'] ?? 0 ?>">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">اسم المادة *</label>
                            <input type="text" name="course_name" class="form-control"
                                   value="<?= htmlspecialchars($editCourse['course_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">المعلم المسؤول *</label>
                            <select name="teacher_id" class="form-select" required>
                                <option value="">-- اختر المعلم --</option>
                                <?php
                                $teachers->data_seek(0);
                                while ($t = $teachers->fetch_assoc()):
                                ?>
                                <option value="<?= $t['id'] ?>"
                                    <?= ($editCourse['teacher_id'] ?? 0) == $t['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($t['full_name']) ?>
                                </option>
                                <?php endwhile; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">الحد الأقصى للطلاب</label>
                            <input type="number" name="max_students" class="form-control"
                                   value="<?= $editCourse['max_students'] ?? 30 ?>" min="1" max="200">
                        </div>
                        <div class="col-12 mb-3">
                            <label class="form-label">الوصف</label>
                            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($editCourse['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> <?= $editCourse ? 'حفظ' : 'إضافة' ?>
                    </button>
                    <a href="courses.php" class="btn btn-secondary ms-2">إلغاء</a>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="row">
            <?php while ($c = $courses->fetch_assoc()): ?>
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <h6 class="fw-bold mb-1"><?= htmlspecialchars($c['course_name']) ?></h6>
                            <?php if (hasRole('admin')): ?>
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light" data-bs-toggle="dropdown">
                                    <i class="bi bi-three-dots-vertical"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="courses.php?action=edit&id=<?= $c['id'] ?>">
                                        <i class="bi bi-pencil"></i> تعديل</a></li>
                                    <li><a class="dropdown-item text-danger btn-delete"
                                           href="courses.php?action=delete&id=<?= $c['id'] ?>">
                                        <i class="bi bi-trash"></i> حذف</a></li>
                                </ul>
                            </div>
                            <?php endif; ?>
                        </div>
                        <p class="text-muted small mb-2"><?= htmlspecialchars($c['description'] ?: 'لا يوجد وصف') ?></p>
                        <div class="d-flex justify-content-between text-sm">
                            <span><i class="bi bi-person-badge text-primary"></i> <?= htmlspecialchars($c['teacher_name']) ?></span>
                            <span class="badge bg-light text-dark">
                                <?= $c['student_count'] ?>/<?= $c['max_students'] ?> طالب
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <?php endwhile; ?>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
