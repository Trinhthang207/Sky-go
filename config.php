<?php
/**
 * config.php
 * Kết nối cơ sở dữ liệu (PDO) và khởi tạo session dùng chung
 * cho toàn bộ site người dùng SkyGo.
 */

// ---- Cấu hình kết nối CSDL ------------------------------------------------
define('DB_HOST', 'localhost');
define('DB_NAME', 'skygo_db');
define('DB_USER', 'skygo_app');
define('DB_PASS', 'skygo_pass');
define('DB_CHARSET', 'utf8mb4');

// ---- Kết nối PDO (dùng cho hầu hết các trang) -----------------------------
try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    die('Không thể kết nối cơ sở dữ liệu: ' . htmlspecialchars($e->getMessage()));
}

// ---- Session dùng chung cho đăng nhập (F03) --------------------------------
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ---- Tự động nạp các class (mỗi chức năng = 1 phương thức trong class) ------
spl_autoload_register(function (string $class) {
    $file = __DIR__ . '/classes/' . $class . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

/** Trả về true nếu người dùng đã đăng nhập */
function isLoggedIn(): bool {
    return isset($_SESSION['user_id']);
}

/** Trả về true nếu người dùng đang đăng nhập có vai trò admin */
function isAdmin(): bool {
    return isLoggedIn() && ($_SESSION['role'] ?? '') === 'admin';
}

/** Lấy thông tin người dùng đang đăng nhập (mảng kết hợp) hoặc null */
function currentUser(): ?array {
    if (!isLoggedIn()) {
        return null;
    }
    return [
        'user_id'   => $_SESSION['user_id'],
        'full_name' => $_SESSION['full_name'],
        'email'     => $_SESSION['email'],
        'role'      => $_SESSION['role'],
    ];
}

/** Định dạng số tiền VNĐ */
function formatVnd($amount): string {
    return number_format((float) $amount, 0, ',', '.') . '₫';
}

/** Định dạng ngày giờ chuyến bay kiểu Việt Nam (mặc định: 06:00 · 20/11/2026) */
function formatDateTime(string $datetime, string $format = 'H:i · d/m/Y'): string {
    return (new DateTime($datetime))->format($format);
}

/** Đếm số lượng item trong giỏ hàng (session cart) */
function cartCount(): int {
    if (empty($_SESSION['cart'])) {
        return 0;
    }
    return array_sum(array_column($_SESSION['cart'], 'qty'));
}

/** Escape ngắn gọn cho HTML */
function h(?string $str): string {
    return htmlspecialchars($str ?? '', ENT_QUOTES, 'UTF-8');
}

// ---- CSRF token cho các form POST của trang quản trị ----------------------
function csrfToken(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string {
    return '<input type="hidden" name="csrf" value="' . csrfToken() . '">';
}

/** Trả về true nếu token gửi lên hợp lệ */
function csrfValid(): bool {
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}
