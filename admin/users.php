<?php
require_once '../includes/config.php';
requireAdmin();

$db = getDB();
$pageTitle = 'إدارة المستخدمين';
$action = $_GET['action'] ?? 'list';
$id = (int)($_GET['id'] ?? 0);

// حذف (لا يمكن حذف نفسك)
if ($action === 'delete' && $id > 0 && $id !== (int)$_SESSION['user_id']) {
    $stmt = $db->prepare('DELETE FROM users WHERE id=?');
    $stmt->bind_param('i', $id);
    $stmt->execute() ? setFlash('success', 'تم حذف المستخدم.') : setFlash('error', 'خطأ.');
    header('Location: users.php'); exit();
}

// تغيير الدور
if ($action === 'changerole' && $id > 0) {
    $role = clean($_GET['role'] ?? '');
    if (in_array($role, ['admin','teacher','student'])) {
        $stmt = $db->prepare('UPDATE users SET role=? WHERE id=?');
        $stmt->bind_param('si', $role, $id);
        $stmt->execute() ? setFlash('success', 'تم تغيير الدور.') : setFlash('error', 'خطأ.');
    }
    header('Location: users.php'); exit();
}

$users = $db->query('SELECT u.*, 
    COALESCE(s.full_name, t.full_name) as full_name
    FROM users u
    LEFT JOIN students s ON s.user_id=u.id
    LEFT JOIN teachers t ON t.user_id=u.id
    ORDER BY u.id DESC');

require_once '../includes/header.php';
?>

<div class="row">
    <?php require_once '../includes/sidebar.php'; ?>
    <div class="col-md-10 main-content">

        <div class="page-header">
            <h4><i class="bi bi-shield-lock"></i> إدارة المستخدمين</h4>
        </div>

        <div class="card">
            <div class="card-header">جميع المستخدمين (<?= $users->num_rows ?>)</div>
            <div class="card-body p-0">
                <table class="table table-hover mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>المستخدم</th>
                            <th>الاسم</th>
                            <th>البريد</th>
                            <th>الدور</th>
                            <th>تاريخ التسجيل</th>
                            <th>إجراءات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while ($u = $users->fetch_assoc()):
                            $roleBadge = match($u['role']) {
                                'admin'   => '<span class="badge bg-danger">مسؤول</span>',
                                'teacher' => '<span class="badge bg-success">معلم</span>',
                                default   => '<span class="badge bg-primary">طالب</span>',
                            };
                        ?>
                        <tr>
                            <td><?= $u['id'] ?></td>
                            <td><strong><?= htmlspecialchars($u['username']) ?></strong></td>
                            <td><?= htmlspecialchars($u['full_name'] ?? '-') ?></td>
                            <td><?= htmlspecialchars($u['email']) ?></td>
                            <td><?= $roleBadge ?></td>
                            <td><?= date('Y/m/d', strtotime($u['created_at'])) ?></td>
                            <td>
                                <?php if ($u['id'] !== (int)$_SESSION['user_id']): ?>
                                <div class="dropdown d-inline">
                                    <button class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown">
                                        تغيير الدور
                                    </button>
                                    <ul class="dropdown-menu">
                                        <li><a class="dropdown-item" href="users.php?action=changerole&id=<?= $u['id'] ?>&role=admin">مسؤول</a></li>
                                        <li><a class="dropdown-item" href="users.php?action=changerole&id=<?= $u['id'] ?>&role=teacher">معلم</a></li>
                                        <li><a class="dropdown-item" href="users.php?action=changerole&id=<?= $u['id'] ?>&role=student">طالب</a></li>
                                    </ul>
                                </div>
                                <a href="users.php?action=delete&id=<?= $u['id'] ?>"
                                   class="btn btn-sm btn-danger btn-delete">
                                    <i class="bi bi-trash"></i>
                                </a>
                                <?php else: ?>
                                <span class="text-muted small">(أنت)</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php require_once '../includes/footer.php'; ?>
