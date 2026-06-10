<?php
require_once 'includes/config.php';

// حذف كل بيانات الجلسة
$_SESSION = [];
session_destroy();

// حذف الكوكيز
if (isset($_COOKIE['remember_user'])) {
    setcookie('remember_user', '', time() - 3600, '/');
}

header('Location: /login.php');
exit();
