<?php
// admin/product-form.php — THÊM / SỬA sản phẩm (chuyến bay)
$activeNav = 'products';
require_once 'includes/bootstrap.php';
$m = new AdminFlight($pdo);
$id = (int) ($_GET['id'] ?? 0);
$row = $id ? $m->find($id) : null;
if ($id && !$row) { flash('Chuyến bay không tồn tại.', 'err'); redirect('products.php'); }

$errors = [];
$data = $row ?: ['flight_no' => '', 'airline_id' => '', 'origin_id' => '', 'destination_id' => '', 'depart_time' => '', 'arrive_time' => '', 'price' => '', 'seats_left' => '100'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    requirePost('products.php');
    [$errors, $data] = $m->validate($_POST);
    if (!$errors) {
        if ($id) { $m->update($id, $data); flash('Đã cập nhật chuyến bay.'); }
        else     { $m->create($data);      flash('Đã thêm chuyến bay mới.'); }
        redirect('products.php');
    }
    // giữ lại giá trị người dùng đã nhập khi có lỗi
    $data = array_merge($_POST, ['depart_time' => $_POST['depart_time'] ?? '', 'arrive_time' => $_POST['arrive_time'] ?? '']);
}
$toInput = fn($v) => $v ? str_replace(' ', 'T', substr((string) $v, 0, 16)) : '';
$price = isset($data['price']) && $data['price'] !== '' ? (string) (int) $data['price'] : '';
$airlines = $m->airlines();
$cats = (new AdminCategory($pdo))->all();
$pageTitle = $id ? 'Sửa chuyến bay' : 'Thêm chuyến bay';
require_once 'includes/header.php';
$sel = fn($a, $b) => (string) $a === (string) $b ? 'selected' : '';
?>
<?php if ($errors): ?><div class="alert err">Vui lòng kiểm tra lại:<ul><?php foreach ($errors as $e) echo '<li>' . h($e) . '</li>'; ?></ul></div><?php endif; ?>
<form method="post" class="card form-card" novalidate>
    <?= csrfField() ?>
    <div class="grid2">
        <div class="fg"><label for="flight_no">Số hiệu chuyến bay *</label><input id="flight_no" name="flight_no" maxlength="10" value="<?= h($data['flight_no']) ?>" placeholder="VD: VN204" style="text-transform:uppercase"></div>
        <div class="fg"><label for="airline_id">Hãng bay *</label>
            <select id="airline_id" name="airline_id"><option value="">— Chọn hãng —</option>
            <?php foreach ($airlines as $a): ?><option value="<?= $a['airline_id'] ?>" <?= $sel($data['airline_id'], $a['airline_id']) ?>><?= h($a['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="grid2">
        <div class="fg"><label for="origin_id">Điểm đi *</label>
            <select id="origin_id" name="origin_id"><option value="">— Chọn điểm đi —</option>
            <?php foreach ($cats as $c): ?><option value="<?= $c['airport_id'] ?>" <?= $sel($data['origin_id'], $c['airport_id']) ?>><?= h($c['city']) ?> (<?= h($c['code']) ?>)</option><?php endforeach; ?></select></div>
        <div class="fg"><label for="destination_id">Điểm đến (loại sản phẩm) *</label>
            <select id="destination_id" name="destination_id"><option value="">— Chọn điểm đến —</option>
            <?php foreach ($cats as $c): ?><option value="<?= $c['airport_id'] ?>" <?= $sel($data['destination_id'], $c['airport_id']) ?>><?= h($c['city']) ?> (<?= h($c['code']) ?>)</option><?php endforeach; ?></select></div>
    </div>
    <div class="grid2">
        <div class="fg"><label for="depart_time">Giờ khởi hành *</label><input id="depart_time" type="datetime-local" name="depart_time" value="<?= h($toInput($data['depart_time'])) ?>"></div>
        <div class="fg"><label for="arrive_time">Giờ đến *</label><input id="arrive_time" type="datetime-local" name="arrive_time" value="<?= h($toInput($data['arrive_time'])) ?>"></div>
    </div>
    <div class="grid2">
        <div class="fg"><label for="price">Giá vé (₫) *</label><input id="price" name="price" inputmode="numeric" value="<?= h($price) ?>" placeholder="VD: 1890000"><div class="hint">Nhập số nguyên, không cần dấu phân cách.</div></div>
        <div class="fg"><label for="seats_left">Số chỗ còn lại *</label><input id="seats_left" type="number" min="0" max="1000" name="seats_left" value="<?= h((string) $data['seats_left']) ?>"></div>
    </div>
    <div class="form-actions"><button class="btn btn-primary" type="submit"><?= $id ? 'Lưu thay đổi' : 'Thêm mới' ?></button><a class="btn btn-outline" href="products.php">Huỷ</a></div>
</form>
<?php require_once 'includes/footer.php'; ?>
