<?php
// admin/category-delete.php — XOÁ loại sản phẩm (POST + CSRF)
require_once 'includes/bootstrap.php';
requirePost('categories.php');
$err = (new AdminCategory($pdo))->delete((int) ($_POST['id'] ?? 0));
$err ? flash($err, 'err') : flash('Đã xoá loại sản phẩm.');
redirect('categories.php');
