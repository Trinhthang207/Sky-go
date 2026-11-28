<?php
require_once 'config.php';
(new User($pdo))->logout();
header('Location: index.php');
exit;
