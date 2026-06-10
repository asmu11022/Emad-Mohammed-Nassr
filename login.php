<?php
require_once 'includes/config.php';

// إذا كان مسجل دخول أصلاً → روّح على Dashboard
if (isLoggedIn()) {
    header('Location: /dashboard.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = clean($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    // Validation
    if (empty($username) || empty($password)) {
        $error = 'الرجاء إدخال اسم المستخدم وكلمة المرور.';
    } else {
        $db = getDB();
        $stmt = $db->prepare('SELECT id, username, password, role FROM users WHERE username = ?');
        $stmt->bind_param('s', $username);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            // حفظ Session
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role']     = $user['role'];

            // Cookie "تذكرني" (7 أيام)
            if (isset($_POST['remember'])) {
                setcookie('remember_user', $user['username'], time() + (7 * 24 * 3600), '/');
            }

            setFlash('success', 'مرحباً ' . $user['username'] . '! تم تسجيل الدخول بنجاح.');
            header('Location: /dashboard.php');
            exit();
        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
        }
    }
}

// تذكر اسم المستخدم من الكوكيز
$remembered = isset($_COOKIE['remember_user']) ? htmlspecialchars($_COOKIE['remember_user']) : '';
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تسجيل الدخول - <?= SITE_NAME ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.rtl.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="/assets/css/style.css">
</head>
<body>
<div class="login-wrapper">
    <div class="login-card bg-white">
        <div class="text-center mb-4">
            <div class="logo"><i class="bi bi-mortarboard-fill"></i></div>
            <h4 class="fw-bold mt-2"><?= SITE_NAME ?></h4>
            <p class="text-muted">سجّل دخولك للمتابعة</p>
        </div>

        <?php if ($error): ?>
        <div class="alert alert-danger"><i class="bi bi-exclamation-triangle"></i> <?= $error ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-semibold">اسم المستخدم</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control"
                           value="<?= $remembered ?>"
                           placeholder="أدخل اسم المستخدم" required>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">كلمة المرور</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="أدخل كلمة المرور" required>
                    <button type="button" class="btn btn-outline-secondary"
                            onclick="togglePass()">
                        <i class="bi bi-eye" id="eye-icon"></i>
                    </button>
                </div>
            </div>

            <div class="mb-4 form-check">
                <input type="checkbox" class="form-check-input" name="remember" id="remember">
                <label class="form-check-label" for="remember">تذكرني</label>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-bold">
                <i class="bi bi-box-arrow-in-right"></i> تسجيل الدخول
            </button>
        </form>

        <hr class="my-4">
        <div class="text-center">
            <small class="text-muted">ليس لديك حساب؟</small>
            <a href="/register.php" class="ms-1 small">إنشاء حساب جديد</a>
        </div>

        <!-- بيانات تجريبية للتوضيح -->
        <div class="mt-3 p-3 bg-light rounded small text-muted">
            <strong>بيانات تجريبية:</strong><br>
            Admin: <code>admin</code> / <code>password</code><br>
            Teacher: <code>teacher1</code> / <code>password</code><br>
            Student: <code>student1</code> / <code>password</code>
        </div>
    </div>
</div>
<script>
function togglePass() {
    const p = document.getElementById('password');
    const i = document.getElementById('eye-icon');
    if (p.type === 'password') {
        p.type = 'text';
        i.className = 'bi bi-eye-slash';
    } else {
        p.type = 'password';
        i.className = 'bi bi-eye';
    }
}
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
