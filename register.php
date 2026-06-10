<?php
require_once 'includes/config.php';

if (isLoggedIn()) { header('Location: /dashboard.php'); exit(); }

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $email    = clean($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm'] ?? '';
    $role     = clean($_POST['role'] ?? 'student');
    $fullname = clean($_POST['fullname'] ?? '');
    $phone    = clean($_POST['phone'] ?? '');
    $gender   = clean($_POST['gender'] ?? 'male');

    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($fullname)) {
        $error = 'الرجاء ملء جميع الحقول المطلوبة.';
    } elseif (strlen($username) < 3) {
        $error = 'اسم المستخدم يجب أن يكون 3 أحرف على الأقل.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'البريد الإلكتروني غير صحيح.';
    } elseif (strlen($password) < 6) {
        $error = 'كلمة المرور يجب أن تكون 6 أحرف على الأقل.';
    } elseif ($password !== $confirm) {
        $error = 'كلمتا المرور غير متطابقتان.';
    } elseif (!in_array($role, ['student', 'teacher'])) {
        $error = 'نوع المستخدم غير صحيح.';
    } else {
        $db = getDB();

        // التحقق من عدم تكرار اسم المستخدم
        $check = $db->prepare('SELECT id FROM users WHERE username = ? OR email = ?');
        $check->bind_param('ss', $username, $email);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $error = 'اسم المستخدم أو البريد الإلكتروني مستخدم مسبقاً.';
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);

            $db->begin_transaction();
            try {
                // إضافة المستخدم
                $stmt = $db->prepare('INSERT INTO users (username, password, email, role) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $username, $hashed, $email, $role);
                $stmt->execute();
                $userId = $db->insert_id;

                // إضافة البيانات حسب الدور
                if ($role === 'student') {
                    $stmt2 = $db->prepare('INSERT INTO students (user_id, full_name, phone, gender) VALUES (?, ?, ?, ?)');
                    $stmt2->bind_param('isss', $userId, $fullname, $phone, $gender);
                    $stmt2->execute();
                } elseif ($role === 'teacher') {
                    $spec = clean($_POST['specialization'] ?? '');
                    $stmt2 = $db->prepare('INSERT INTO teachers (user_id, full_name, phone, specialization) VALUES (?, ?, ?, ?)');
                    $stmt2->bind_param('isss', $userId, $fullname, $phone, $spec);
                    $stmt2->execute();
                }

                $db->commit();
                $success = 'تم إنشاء الحساب بنجاح! يمكنك الآن تسجيل الدخول.';
            } catch (Exception $e) {
                $db->rollback();
                $error = 'حدث خطأ أثناء إنشاء الحساب. حاول مجدداً.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>إنشاء حساب - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body style="background:#f4f6f9; padding:30px 0;">
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7">
            <div class="card">
                <div class="card-header text-center">
                    <h5 class="mb-0"><i class="bi bi-person-plus"></i> إنشاء حساب جديد</h5>
                </div>
                <div class="card-body p-4">
                    <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>
                    <?php if ($success): ?>
                    <div class="alert alert-success">
                        <?= $success ?>
                        <a href="/login.php" class="alert-link">اضغط هنا لتسجيل الدخول</a>
                    </div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">اسم المستخدم *</label>
                                <input type="text" name="username" class="form-control"
                                       value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">الاسم الكامل *</label>
                                <input type="text" name="fullname" class="form-control"
                                       value="<?= htmlspecialchars($_POST['fullname'] ?? '') ?>" required>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">البريد الإلكتروني *</label>
                            <input type="email" name="email" class="form-control"
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">كلمة المرور *</label>
                                <input type="password" name="password" class="form-control" required minlength="6">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">تأكيد كلمة المرور *</label>
                                <input type="password" name="confirm" class="form-control" required>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label">النوع *</label>
                                <select name="role" class="form-select" id="roleSelect" onchange="toggleFields(this.value)">
                                    <option value="student">طالب</option>
                                    <option value="teacher">معلم</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label">رقم الهاتف</label>
                                <input type="text" name="phone" class="form-control"
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>">
                            </div>
                        </div>

                        <div id="student-fields">
                            <div class="mb-3">
                                <label class="form-label">الجنس</label>
                                <select name="gender" class="form-select">
                                    <option value="male">ذكر</option>
                                    <option value="female">أنثى</option>
                                </select>
                            </div>
                        </div>

                        <div id="teacher-fields" style="display:none">
                            <div class="mb-3">
                                <label class="form-label">التخصص</label>
                                <input type="text" name="specialization" class="form-control"
                                       value="<?= htmlspecialchars($_POST['specialization'] ?? '') ?>">
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-person-check"></i> إنشاء الحساب
                        </button>

                        <div class="text-center mt-3">
                            <a href="/login.php">لديك حساب؟ سجّل دخولك</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
<script>
function toggleFields(role) {
    document.getElementById('student-fields').style.display = role === 'student' ? 'block' : 'none';
    document.getElementById('teacher-fields').style.display = role === 'teacher' ? 'block' : 'none';
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
