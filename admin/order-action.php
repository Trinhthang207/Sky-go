<?php
// admin/order-action.php — xử lý POST cho đơn hàng: đổi trạng thái / thanh toán / xoá
require_once 'includes/bootstrap.php';
requirePost('orders.php');
$m = new AdminOrder($pdo);
$id = (int) ($_POST['id'] ?? 0);
$back = 'order-detail.php?id=' . $id;
switch ($_POST['do'] ?? '') {
    case 'status':  $err = $m->updateStatus($id, $_POST['status'] ?? ''); $ok = 'Đã cập nhật trạng thái đơn hàng.'; break;
    case 'payment': $err = $m->updatePayment($id, $_POST['pay'] ?? '');   $ok = 'Đã cập nhật trạng thái thanh toán.'; break;
    case 'delete':  $err = $m->delete($id); $ok = 'Đã xoá đơn hàng.'; $back = 'orders.php'; break;
    default:        $err = 'Thao tác không hợp lệ.'; $ok = ''; $back = 'orders.php';
}
$err ? flash($err, 'err') : flash($ok);
redirect($back);
