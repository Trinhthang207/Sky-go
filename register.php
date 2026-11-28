<?php
// register.php — CHỨC NĂNG ĐĂNG KÝ (F02)
$pageTitle = 'Đăng ký — SkyGo';
require_once 'includes/header.php';

if (isLoggedIn()) { header('Location: index.php'); exit; }

$errors = [];
$old = ['full_name' => '', 'email' => '', 'phone' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $userModel = new User($pdo);
    $result = $userModel->register($_POST);            // gọi phương thức register() của class User
    if ($result['ok']) {
        $_SESSION['flash_success'] = 'Đăng ký thành công! Hãy đăng nhập.';
        header('Location: login.php'); exit;
    }
    $errors = $result['errors'];
    $old = array_merge($old, array_intersect_key($_POST, $old));
}
?>
<main class="auth-shell">
    <section class="auth-visual">
        <h2>Bay cùng SkyGo</h2>
        <p>Tạo tài khoản để đặt vé nhanh, lưu hành khách và theo dõi các chuyến bay của bạn.</p>
    </section>
    <section class="auth-form-wrap">
        <form class="auth-form" method="post" action="register.php" novalidate>
            <h1>Tạo tài khoản</h1>
            <p class="sub">Điền thông tin bên dưới để đăng ký.</p>
            <?php foreach ($errors as $e): ?><div class="flash flash-error"><?= h($e) ?></div><?php endforeach; ?>
            <div class="form-group"><label for="full_name">Họ và tên</label>
                <input id="full_name" name="full_name" value="<?= h($old['full_name']) ?>" required></div>
            <div class="form-group"><label for="email">Email</label>
                <input id="email" type="email" name="email" value="<?= h($old['email']) ?>" required></div>
            <div class="form-group"><label for="phone">Số điện thoại</label>
                <input id="phone" name="phone" value="<?= h($old['phone']) ?>"></div>
            <div class="form-row">
                <div class="form-group"><label for="password">Mật khẩu</label>
                    <input id="password" type="password" name="password" required></div>
                <div class="form-group"><label for="confirm_password">Nhập lại</label>
                    <input id="confirm_password" type="password" name="confirm_password" required></div>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Đăng ký</button>
            <div class="auth-switch">Đã có tài khoản? <a href="login.php">Đăng nhập</a></div>
        </form>
    </section>
</main>
<?php require_once 'includes/footer.php'; ?>
