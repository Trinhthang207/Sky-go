<?php
// admin/user-delete.php — XOÁ người dùng (POST + CSRF)
require_once 'includes/bootstrap.php';
requirePost('users.php');
$err = (new AdminUser($pdo))->delete((int) ($_POST['id'] ?? 0), (int) $_SESSION['user_id']);
$err ? flash($err, 'err') : flash('Đã xoá người dùng.');
redirect('users.php');
