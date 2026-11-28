<?php
// admin/user-form.php — THÊM / SỬA người dùng (đổi vai trò, đặt lại mật khẩu)
$activeNav = 'users';
require_once 'includes/bootstrap.php';
$m = new AdminUser($pdo);
$id = (int) ($_GET['id'] ?? 0);
$row = $id ? $m->find($id) : null;
if ($id && !$row) { flash('Người dùng không tồn tại.', 'err'); redirect('users.php'); }

$errors = [];
$data = $row ?: ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'customer'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost('users.php');
    [$errors, $d, $pw] = $m->validate($_POST, $id ?: null);
    // Không cho tự hạ quyền chính mình / hạ quyền admin cuối cùng
    if (!$errors && $id && $row['role'] === 'admin' && $d['role'] !== 'admin') {
        if ($id === (int) $_SESSION['user_id']) $errors[] = 'Bạn không thể tự hạ quyền tài khoản đang đăng nhập.';
        elseif ($m->adminCount() <= 1) $errors[] = 'Phải còn ít nhất một quản trị viên.';
    }
    $data = $d;
    if (!$errors) {
        if ($id) {
            $m->update($id, $d, $pw);
            if ($id === (int) $_SESSION['user_id']) { $_SESSION['full_name'] = $d['full_name']; $_SESSION['email'] = $d['email']; }
            flash('Đã cập nhật người dùng.');
        } else { $m->create($d, $pw); flash('Đã thêm người dùng mới.'); }
        redirect('users.php');
    }
}
$orders = $id ? $m->orders($id) : [];
$pageTitle = $id ? 'Sửa người dùng' : 'Thêm người dùng';
require_once 'includes/header.php';
?>
<?php if ($errors): ?><div class="alert err">Vui lòng kiểm tra lại:<ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div><?php endif; ?>
<form method="post" class="card form-card" novalidate>
    <?= csrfField() ?>
    <div class="grid2">
        <div class="fg"><label for="full_name">Họ tên *</label><input id="full_name" name="full_name" maxlength="100" value="<?= h($data['full_name']) ?>"></div>
        <div class="fg"><label for="phone">Số điện thoại</label><input id="phone" name="phone" maxlength="11" value="<?= h($data['phone'] ?? '') ?>" placeholder="0909123456"></div>
    </div>
    <div class="grid2">
        <div class="fg"><label for="email">Email *</label><input id="email" type="email" name="email" maxlength="100" value="<?= h($data['email']) ?>"></div>
        <div class="fg"><label for="role">Vai trò *</label><select id="role" name="role">
            <?php foreach (AdminUser::ROLES as $k => $v): ?><option value="<?= $k ?>" <?= $data['role'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="fg"><label for="password"><?= $id ? 'Mật khẩu mới' : 'Mật khẩu *' ?></label><input id="password" type="password" name="password" autocomplete="new-password">
        <div class="hint"><?= $id ? 'Để trống nếu không muốn đổi mật khẩu. ' : '' ?>Tối thiểu 6 ký tự.</div></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $id ? 'Lưu thay đổi' : 'Thêm mới' ?></button><a class="btn btn-outline" href="users.php">Huỷ</a></div>
</form>
<?php if ($id): ?>
<div class="card form-card" style="margin-top:18px">
    <h2>Lịch sử đặt vé (<?= count($orders) ?>)</h2>
    <?php if (!$orders): ?><div class="muted">Người dùng này chưa có đơn hàng.</div><?php else: ?>
    <ul class="list-plain"><?php foreach ($orders as $o): ?>
        <li><span><a href="order-detail.php?id=<?= $o['booking_id'] ?>"><b>#<?= $o['booking_id'] ?></b></a> · <?= h($o['flight_no']) ?> · <?= h($o['oc']) ?> → <?= h($o['dc']) ?></span><?= orderBadge($o['status']) ?></li>
    <?php endforeach; ?></ul><?php endif; ?>
</div>
<?php endif; ?>
<?php require_once 'includes/footer.php'; ?>
