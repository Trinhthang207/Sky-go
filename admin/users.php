<?php
// admin/users.php — QUẢN LÝ NGƯỜI DÙNG: danh sách + tìm kiếm + lọc vai trò
$pageTitle = 'Quản lý người dùng'; $activeNav = 'users';
require_once 'includes/header.php';

$m = new AdminUser($pdo);
$fl = ['q' => trim($_GET['q'] ?? ''), 'role' => $_GET['role'] ?? ''];
$page = pageNum();
$total = $m->count($fl);
$rows = $m->search($fl, PER_PAGE, ($page - 1) * PER_PAGE);
?>
<div class="page-head">
    <div class="sub">Tổng: <b><?= $total ?></b> tài khoản</div>
    <a class="btn btn-primary" href="user-form.php">+ Thêm người dùng</a>
</div>
<form class="toolbar" method="get">
    <input type="search" name="q" value="<?= h($fl['q']) ?>" placeholder="Tìm theo họ tên, email, số điện thoại…">
    <select name="role"><option value="">Mọi vai trò</option>
        <?php foreach (AdminUser::ROLES as $k => $v): ?><option value="<?= $k ?>" <?= $fl['role'] === $k ? 'selected' : '' ?>><?= h($v) ?></option><?php endforeach; ?></select>
    <button class="btn btn-dark" type="submit">Tìm kiếm</button>
    <?php if ($fl['q'] !== '' || $fl['role'] !== ''): ?><a class="btn btn-outline" href="users.php">Xoá lọc</a><?php endif; ?>
</form>
<div class="table-wrap">
<?php if (!$rows): ?><div class="empty">Không tìm thấy người dùng nào.</div><?php else: ?>
<table>
    <tr><th>ID</th><th>Họ tên</th><th>Email</th><th>Điện thoại</th><th>Vai trò</th><th class="num">Đơn</th><th>Ngày tạo</th><th></th></tr>
    <?php foreach ($rows as $u): $self = (int) $u['user_id'] === (int) $me['user_id']; ?>
    <tr>
        <td class="muted"><?= $u['user_id'] ?></td>
        <td><b><?= h($u['full_name']) ?></b><?= $self ? ' <span class="muted small">(bạn)</span>' : '' ?></td>
        <td><?= h($u['email']) ?></td>
        <td><?= h($u['phone'] ?: '—') ?></td>
        <td><?= badge(AdminUser::ROLES[$u['role']], $u['role'] === 'admin' ? 'blue' : 'gray') ?></td>
        <td class="num"><?= $u['orders'] ?></td>
        <td class="small"><?= h(formatDateTime($u['created_at'], 'd/m/Y')) ?></td>
        <td class="actions">
            <a class="btn btn-outline btn-sm" href="user-form.php?id=<?= $u['user_id'] ?>">Sửa</a>
            <?php if (!$self) echo deleteForm('user-delete.php', (int) $u['user_id'], 'Xoá người dùng "' . $u['full_name'] . '"?'); ?>
        </td>
    </tr>
    <?php endforeach; ?>
</table>
<?php endif; ?>
</div>
<?php renderPager($total, $page, 'users.php'); ?>
<?php require_once 'includes/footer.php'; ?>
