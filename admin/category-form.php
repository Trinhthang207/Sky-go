<?php
// admin/category-form.php — THÊM / SỬA loại sản phẩm
$activeNav = 'categories';
require_once 'includes/bootstrap.php';
$m = new AdminCategory($pdo);
$id = (int) ($_GET['id'] ?? 0);
$row = $id ? $m->find($id) : null;
if ($id && !$row) { flash('Loại sản phẩm không tồn tại.', 'err'); redirect('categories.php'); }

$errors = [];
$data = $row ?: ['code' => '', 'name' => '', 'city' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost('categories.php');
    [$errors, $data] = $m->validate($_POST, $id ?: null);
    if (!$errors) {
        if ($id) { $m->update($id, $data); flash('Đã cập nhật loại sản phẩm.'); }
        else     { $m->create($data);      flash('Đã thêm loại sản phẩm mới.'); }
        redirect('categories.php');
    }
}
$pageTitle = $id ? 'Sửa loại sản phẩm' : 'Thêm loại sản phẩm';
require_once 'includes/header.php';
?>
<?php if ($errors): ?><div class="alert err">Vui lòng kiểm tra lại:<ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div><?php endif; ?>
<form method="post" class="card form-card" novalidate>
    <?= csrfField() ?>
    <div class="grid2">
        <div class="fg"><label for="code">Mã sân bay *</label><input id="code" name="code" maxlength="5" value="<?= h($data['code']) ?>" placeholder="VD: SGN" style="text-transform:uppercase"></div>
        <div class="fg"><label for="city">Thành phố *</label><input id="city" name="city" maxlength="50" value="<?= h($data['city']) ?>" placeholder="VD: TP. Hồ Chí Minh"></div>
    </div>
    <div class="fg"><label for="name">Tên sân bay *</label><input id="name" name="name" maxlength="100" value="<?= h($data['name']) ?>" placeholder="VD: Sân bay Tân Sơn Nhất"></div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $id ? 'Lưu thay đổi' : 'Thêm mới' ?></button><a class="btn btn-outline" href="categories.php">Huỷ</a></div>
</form>
<?php require_once 'includes/footer.php'; ?>
