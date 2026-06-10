<?php
require_once '../includes/config.php';
requireLogin();

$db = getDB();
$pageTitle = 'إدارة المعلمين';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// حذف
if ($action === 'delete' && $id > 0 && hasRole('admin')) {
    $stmt = $db->prepare('DELETE FROM teachers WHERE id = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute() ? setFlash('success', 'تم حذف المعلم.') : setFlash('error', 'خطأ في الحذف.');
    header('Location: teachers.php'); exit();
}

// إضافة / تعديل
if ($_SERVER['REQUEST_METHOD'] === 'POST' && hasRole('admin')) {
    $fullname = clean($_POST['full_name'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $spec     = clean($_POST['specialization'] ?? '');
    $editId   = (int)($_POST['edit_id'] ?? 0);

    if (empty($fullname)) { setFlash('error', 'الاسم مطلوب.'); }
    elseif ($editId > 0) {
        $stmt = $db->prepare('UPDATE teachers SET full_name=?,phone=?,specialization=? WHERE id=?');
        $stmt->bind_param('sssi', $fullname, $phone, $spec, $editId);
        $stmt->execute() ? setFlash('success', 'تم التعديل.') : setFlash('error', 'خطأ.');
    } else {
        $username = clean($_POST['username'] ?? '');
        $email    = clean($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        if (empty($username) || empty($email) || empty($password)) {
            setFlash('error', 'بيانات الدخول مطلوبة.');
            header('Location: teachers.php?action=add'); exit();
        }
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $db->begin_transaction();
        try {
            $r = 'teacher';
            $s1 = $db->prepare('INSERT INTO users (username,password,email,role) VALUES (?,?,?,?)');
            $s1->bind_param('ssss', $username, $hashed, $email, $r);
            $s1->execute();
            $uid = $db->insert_id;
            $s2 = $db->prepare('INSERT INTO teachers (user_id,full_name,phone,specialization) VALUES (?,?,?,?)');
            $s2->bind_param('isss', $uid, $fullname, $phone, $spec);
            $s2->execute();
            $db->commit();
            setFlash('success', 'تم إضافة المعلم.');
        } catch (Exception $e) {
            $db->rollback();
            setFlash('error', 'خطأ: ' . $e->getMessage());
        }
    }
    header('Location: teachers.php'); exit();
}

$editTeacher = null;
if ($action === 'edit' && $id > 0) {
    $stmt = $db->prepare('SELECT t.*,u.email,u.username FROM teachers t JOIN users u ON t.user_id=u.id WHERE t.id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $editTeacher = $stmt->get_result()->fetch_assoc();
}

$teachers = $db->query('SELECT t.*,u.email,u.username FROM teachers t JOIN users u ON t.user_id=u.id ORDER BY t.id DESC');
require_once '../includes/header.php';
?>

<div class="row">
    <?php require_once '../includes/sidebar.php'; ?>
    <div class="col-md-10 main-content">

        <div class="page-header">
            <h4><i class="bi bi-person-badge"></i> إدارة المعلمين</h4>
            <?php if (hasRole('admin')): ?>
            <a href="teachers.php?action=add" class="btn btn-primary btn-sm">
                <i class="bi bi-plus-circle"></i> إضافة معلم
            </a>
            <?php endif; ?>
        </div>

        <?php if (($action === 'add' || $action === 'edit') && hasRole('admin')): ?>
        <div class="card mb-4">
            <div class="card-header"><?= $editTeacher ? 'تعديل معلم' : 'إضافة معلم جديد' ?></div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="edit_id" value="<?= $editTeacher['id'] ?? 0 ?>">
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">الاسم الكامل *</label>
                            <input type="text" name="full_name" class="form-control"
                                   value="<?= htmlspecialchars($editTeacher['full_name'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">التخصص</label>
                            <input type="text" name="specialization" class="form-control"
                                   value="<?= htmlspecialchars($editTeacher['specialization'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">الهاتف</label>
                            <input type="text" name="phone" class="form-control"
                                   value="<?= htmlspecialchars($editTeacher['phone'] ?? '') ?>">
                        </div>
                    </div>
                    <?php if (!$editTeacher): ?>
                    <hr>
                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label class="form-label">اسم المستخدم *</label>
                            <input type="text" name="username" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">البريد *</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">كلمة المرور *</label>
                            <input type="password" name="password" class="form-control" required>
                        </div>
                    </div>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-success">
                        <i class="bi bi-check-circle"></i> <?= $editTeacher ? 'حفظ' : 'إضافة' ?>
                    </button>
                    <a href="teachers.php" class="btn btn-secondary ms-2">إلغاء</a>
                </form>
            </div>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-header">قائمة المعلمين (<?= $teachers->num_rows ?>)</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th><th>الاسم</th><th>التخصص</th><th>الهاتف</th><th>البريد</th>
                            <?php if (hasRole('admin')): ?><th>إجراءات</th><?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($t = $teachers->fetch_assoc()): ?>
                        <tr>
                            <td><?= $t['id'] ?></td>
                            <td><strong><?= htmlspecialchars($t['full_name']) ?></strong></td>
                            <td><?= htmlspecialchars($t['specialization'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($t['phone'] ?: '-') ?></td>
                            <td><?= htmlspecialchars($t['email']) ?></td>
                            <?php if (hasRole('admin')): ?>
                            <td>
                                <a href="teachers.php?action=edit&id=<?= $t['id'] ?>" class="btn btn-sm btn-warning">
                                    <i class="bi bi-pencil"></i>
                                </a>
                                <a href="teachers.php?action=delete&id=<?= $t['id'] ?>"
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

<?php require_once '../includes/footer.php'; ?>
