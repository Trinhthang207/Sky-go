<?php
// admin/product-delete.php — XOÁ sản phẩm (POST + CSRF)
require_once 'includes/bootstrap.php';
requirePost('products.php');
$err = (new AdminFlight($pdo))->delete((int) ($_POST['id'] ?? 0));
$err ? flash($err, 'err') : flash('Đã xoá chuyến bay.');
redirect('products.php');
