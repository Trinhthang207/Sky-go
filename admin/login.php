<?php
// admin/login.php — đăng nhập trang quản trị (chỉ tài khoản role = admin)
require_once __DIR__ . '/../config.php';
if (isAdmin()) { header('Location: index.php'); exit; }

$error = '';
$email = trim($_POST['email'] ?? '');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $r = (new User($pdo))->login($email, $_POST['password'] ?? '');
    if (!$r['ok']) {
        $error = $r['error'];
    } elseif ($r['user']['role'] !== 'admin') {
        (new User($pdo))->logout();
        session_start();
        $error = 'Tài khoản này không có quyền truy cập trang quản trị.';
    } else {
        header('Location: index.php'); exit;
    }
}
?>
<!DOCTYPE html>
<html lang="vi"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Đăng nhập quản trị — SkyGo</title><link rel="stylesheet" href="assets/admin.css"></head>
<body class="login-shell">
<form class="login-box" method="post" novalidate>
    <div class="brand" style="color:var(--navy-950);padding:0 0 14px"><span>✈</span> SkyGo <small>Admin</small></div>
    <h1>Đăng nhập quản trị</h1>
    <p>Dành cho quản trị viên của hệ thống SkyGo.</p>
    <?php if ($error): ?><div class="alert err"><?= h($error) ?></div><?php endif; ?>
    <div class="fg"><label for="email">Email</label><input id="email" type="email" name="email" value="<?= h($email) ?>" required autofocus></div>
    <div class="fg"><label for="password">Mật khẩu</label><input id="password" type="password" name="password" required></div>
    <button class="btn btn-primary" style="width:100%;justify-content:center" type="submit">Đăng nhập</button>
</form>
</body></html>
