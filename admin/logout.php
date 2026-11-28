<?php
require_once __DIR__ . '/../config.php';
(new User($pdo))->logout();
header('Location: login.php');
exit;
