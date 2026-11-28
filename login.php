<?php
// login.php — CHỨC NĂNG ĐĂNG NHẬP (F03)
$pageTitle = 'Đăng nhập — SkyGo';
require_once 'includes/header.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$error = '';
$email = '';
$success = $_SESSION['flash_success'] ?? '';
unset($_SESSION['flash_success']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $userModel = new User($pdo);
    $result = $userModel->login($email, $_POST['password'] ?? '');   // phương thức login()
    if ($result['ok']) {
        $back = $_GET['redirect'] ?? 'index.php';
        if (!preg_match('/^[a-z\-]+\.php(\?[\w=&]*)?$/i', $back)) { $back = 'index.php'; }
        header('Location: ' . $back); exit;
    }
    $error = $result['error'];
}
?>
<main class="auth-shell">
    <section class="auth-visual">
        <h2>Chào mừng trở lại</h2>
        <p>Đăng nhập để tiếp tục đặt vé và quản lý chuyến bay của bạn.</p>
    </section>
    <section class="auth-form-wrap">
        <form class="auth-form" method="post" novalidate>
            <h1>Đăng nhập</h1>
            <p class="sub">Nhập email và mật khẩu của bạn.</p>
            <?php if ($success): ?><div class="flash flash-success"><?= h($success) ?></div><?php endif; ?>
            <?php if ($error): ?><div class="flash flash-error"><?= h($error) ?></div><?php endif; ?>
            <div class="form-group"><label for="email">Email</label>
                <input id="email" type="email" name="email" value="<?= h($email) ?>" required></div>
            <div class="form-group"><label for="password">Mật khẩu</label>
                <input id="password" type="password" name="password" required></div>
            <button class="btn btn-primary btn-block" type="submit">Đăng nhập</button>
            <div class="auth-switch">Chưa có tài khoản? <a href="register.php">Đăng ký</a></div>
        </form>
    </section>
</main>
<?php require_once 'includes/footer.php'; ?>
