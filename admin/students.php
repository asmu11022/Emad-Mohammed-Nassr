<?php
require_once '../includes/config.php';
requireLogin();

$db = getDB();
$pageTitle = 'إدارة الطلاب';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// ===================== حذف =====================
if ($action === 'delete' && $id > 0 && hasRole('admin')) {
    $stmt = $db->prepare('DELETE FROM students WHERE id = ?');
    $stmt->bind_param('i', $id);
    if ($stmt->execute()) {
        setFlash('success', 'تم حذف الطالب بنجاح.');
    } else {
        setFlash('error', 'حدث خطأ أثناء الحذف.');
    }
    header('Location: students.php');
    exit();
}

// ===================== إضافة / تعديل =====================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasRole('admin')) {
    $fullname  = clean($_POST['full_name'] ?? '');
    $phone     = clean($_POST['phone'] ?? '');
    $birthdate = clean($_POST['birth_date'] ?? '');
    $gender    = clean($_POST['gender'] ?? 'male');
    $editId    = (int)($_POST['edit_id'] ?? 0);

    if (empty($fullname)) {
        setFlash('error', 'الاسم الكامل مطلوب.');
    } elseif ($editId > 0) {
        // تعديل
        $stmt = $db->prepare('UPDATE students SET full_name=?, phone=?, birth_date=?, gender=? WHERE id=?');
        $stmt->bind_param('ssssi', $fullname, $phone, $birthdate, $gender, $editId);
        if ($stmt->execute()) setFlash('success', 'تم تعديل بيانات الطالب.');
        else setFlash('error', 'حدث خطأ أثناء التعديل.');
    } else {
        // إضافة مستخدم جديد أولاً
        $username = clean($_POST['username'] ?? '');
        $email    = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($email) || empty($password)) {
            setFlash('error', 'جميع حقول تسجيل الدخول مطلوبة.');
            header('Location: students.php?action=add');
            exit();
        }

        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $db->begin_transaction();
        try {
            $s1 = $db->prepare('INSERT INTO users (username,password,email,role) VALUES (?,?,?,?)');
            $r  = 'student';
            $s1->bind_param('ssss', $username, $hashed, $email, $r);
            $s1->execute();
            $userId = $db->insert_id;

            $s2 = $db->prepare('INSERT INTO students (user_id,full_name,phone,birth_date,gender) VALUES (?,?,?,?,?)');
            $s2->bind_param('issss', $userId, $fullname, $phone, $birthdate, $gender);
            $s2->execute();

            $db->commit();
            setFlash('success', 'تم إضافة الطالب بنجاح.');
        } catch (Exception $e) {
            $db->rollback();
            setFlash('error', 'حدث خطأ: ' . $e->getMessage());
        }
    }
    header('Location: students.php');
    exit();
}

// ===================== جلب بيانات للتعديل =====================
$editStudent = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT s.*, u.email, u.username FROM students s JOIN users u ON s.user_id=u.id WHERE s.id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editStudent = $stmt->get_result()->fetch_assoc();
}

// ===================== قائمة الطلاب =====================
$search = clean($_GET['q'] ?? '');
if ($search) {
    $stmt = $db->prepare('SELECT s.*, u.email, u.username FROM students s JOIN users u ON s.user_id=u.id WHERE s.full_name LIKE ? OR u.email LIKE ? ORDER BY s.id DESC');
    $like = "%$search%";
    $stmt->bind_param('ss', $like, $like);
    $stmt->execute();
    $students = $stmt->get_result();
} else {
    $students = $db->query('SELECT s.*, u.email, u.username FROM students s JOIN users u ON s.user_id=u.id ORDER BY s.id DESC');
}

require_once '../includes/header.php';
?>

<div class="row">
    <?php require_once '../includes/sidebar.php'; ?>
    <div class="col-md-10 main-content">

        <div class="page-header">
            <h4><i class="bi bi-people"></i> إدارة الطلاب</h4>
            <?php if (hasRole('admin')): ?>
            <a href="students.php?action=add" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة طالب
            </a>
            <?php endif; ?>
        </div>

        <!-- نموذج الإضافة / التعديل -->
        <?php if (($action === 'add' || $action === 'edit') && hasRole('admin')): ?>
        <div class="card mb-4">
            <div class="card-header">
                <?= $editStudent ? 'تعديل بيانات الطالب' : 'إضافة طالب جديد' ?>
            </div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="edit_id" value="<?= $editStudent['id'] ?? 0 ?>">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الاسم الكامل *</label>
                            <input type="text" name="full_name" class="form-control"
                                   value="<?= htmlspecialchars($editStudent['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">رقم الهاتف</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?= htmlspecialchars($editStudent['phone'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">تاريخ الميلاد</label>
                            <input type="date" name="birth_date" class="form-control"
                                   value="<?= $editStudent['birth_date'] ?? '' ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">الجنس</label>
                            <select name="gender" class="form-select">
                                <option value="male" <?= ($editStudent['gender'] ?? '') === 'male' ? 'selected' : '' ?>>ذكر</option>
                                <option value="female" <?= ($editStudent['gender'] ?? '') === 'female' ? 'selected' : '' ?>>أنثى</option>
                            </select>
                        </div>
                    </div>

                    <?php if (!$editStudent): ?>
                    <hr><p class="text-muted small mb-3">بيانات تسجيل الدخول للطالب</p>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">اسم المستخدم *</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">البريد الإلكتروني *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">كلمة المرور *</label>
                            <input type="password" name="password" class="form-control" required minlength="6">
                        </div>
                    </div>
                    <?php endif; ?>

                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> <?= $editStudent ? 'حفظ التعديلات' : 'إضافة الطالب' ?>
                    </button>
                    <a href="students.php" class="btn btn-secondary ms-2">إلغاء</a>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <!-- بحث -->
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span>قائمة الطلاب (<?= $students->num_rows ?>)</span>
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="q" class="form-control form-control-sm"
                           placeholder="بحث..." value="<?= htmlspecialchars($search) ?>" style="width:200px">
                    <button class="btn btn-sm btn-outline-primary"><i class="bi bi-search"></i></button>
                    <?php if ($search): ?>
                    <a href="students.php" class="btn btn-sm btn-outline-secondary">عرض الكل</a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>الاسم</th>
                                <th>المستخدم</th>
                                <th>البريد</th>
                                <th>الهاتف</th>
                                <th>الجنس</th>
                                <th>تاريخ التسجيل</th>
                                <?php if (hasRole('admin')): ?><th>إجراءات</th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while ($s = $students->fetch_assoc()): ?>
                            <tr>
                                <td><?= $s['id'] ?></td>
                                <td><strong><?= htmlspecialchars($s['full_name']) ?></strong></td>
                                <td><?= htmlspecialchars($s['username']) ?></td>
                                <td><?= htmlspecialchars($s['email']) ?></td>
                                <td><?= htmlspecialchars($s['phone'] ?: '-') ?></td>
                                <td><?= $s['gender'] === 'male' ? 'ذكر' : 'أنثى' ?></td>
                                <td><?= date('Y/m/d', strtotime($s['created_at'])) ?></td>
                                <?php if (hasRole('admin')): ?>
                                <td>
                                    <a href="students.php?action=edit&id=<?= $s['id'] ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i>
                                    </a>
                                    <a href="students.php?action=delete&id=<?= $s['id'] ?>"
                                       class="btn btn-sm btn-danger btn-delete">
                                        <i class="bi bi-trash"></i>
                                    </a>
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
