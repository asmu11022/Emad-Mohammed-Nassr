<?php
// =============================================
// إعدادات قاعدة البيانات
// =============================================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');         // غيّر هذا
define('DB_PASS', '');             // غيّر هذا
define('DB_NAME', 'school_db');
define('SITE_NAME', 'نظام إدارة المدرسة');

// الاتصال بقاعدة البيانات
function getDB() {
    static $conn = null;
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        $conn->set_charset('utf8mb4');
        if ($conn->connect_error) {
            die('<div class="alert alert-danger">خطأ في الاتصال بقاعدة البيانات: ' . $conn->connect_error . '</div>');
        }
    }
    return $conn;
}

// تنظيف المدخلات (منع SQL Injection)
function clean($data) {
    $db = getDB();
    return $db->real_escape_string(trim(htmlspecialchars($data)));
}

// تشغيل Session بأمان
session_start();

// التحقق من تسجيل الدخول
function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

// التحقق من الصلاحية
function hasRole($role) {
    return isset($_SESSION['role']) && $_SESSION['role'] === $role;
}

// التحقق ومنع الوصول غير المصرح
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: /login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!hasRole('admin')) {
        header('Location: /dashboard.php?error=unauthorized');
        exit();
    }
}

// رسالة Flash
function setFlash($type, $msg) {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}
