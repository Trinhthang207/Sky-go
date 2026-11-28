<?php
/**
 * class User — xử lý nghiệp vụ tài khoản người dùng (bảng users).
 * Mỗi chức năng là một phương thức; mọi truy vấn đều dùng prepared statement
 * và có bước kiểm tra dữ liệu / kiểm tra tồn tại trước khi thao tác.
 *
 *   register()    -> F02 Đăng ký   (Actor: Khách vãng lai)  - INSERT users
 *   login()       -> F03 Đăng nhập (Actor: Khách hàng/Admin) - SELECT users
 *   logout()      -> F03 Đăng xuất
 *   emailExists() -> kiểm tra trùng email (dùng cho register)
 *   findById()    -> lấy thông tin 1 user
 */
class User
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Kiểm tra email đã tồn tại trong bảng users chưa */
    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
        $stmt->execute([':email' => $email]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Lấy 1 người dùng theo id (null nếu không tồn tại) */
    public function findById(int $id): ?array
    {
        if ($id <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, phone, role, created_at FROM users WHERE user_id = :id'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * ĐĂNG KÝ: kiểm tra dữ liệu -> kiểm tra trùng email -> hash mật khẩu -> INSERT.
     * @return array ['ok'=>bool, 'errors'=>string[], 'user_id'=>?int]
     */
    public function register(array $data): array
    {
        $name     = trim($data['full_name'] ?? '');
        $email    = strtolower(trim($data['email'] ?? ''));
        $phone    = trim($data['phone'] ?? '');
        $password = $data['password'] ?? '';
        $confirm  = $data['confirm_password'] ?? '';
        $errors   = [];

        // 1) Kiểm tra dữ liệu đầu vào
        if (mb_strlen($name) < 2 || mb_strlen($name) > 100) {
            $errors[] = 'Họ tên phải từ 2 đến 100 ký tự.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
            $errors[] = 'Email không hợp lệ.';
        }
        if ($phone !== '' && !preg_match('/^0\d{9,10}$/', $phone)) {
            $errors[] = 'Số điện thoại phải gồm 10–11 chữ số và bắt đầu bằng 0.';
        }
        if (strlen($password) < 6) {
            $errors[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        }
        if ($password !== $confirm) {
            $errors[] = 'Mật khẩu nhập lại không khớp.';
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors, 'user_id' => null];
        }

        // 2) Kiểm tra email đã tồn tại chưa
        if ($this->emailExists($email)) {
            return ['ok' => false, 'errors' => ['Email này đã được đăng ký.'], 'user_id' => null];
        }

        // 3) Thêm vào CSDL (mật khẩu được băm bằng bcrypt)
        $stmt = $this->db->prepare(
            'INSERT INTO users (full_name, email, phone, password_hash, role)
             VALUES (:name, :email, :phone, :hash, \'customer\')'
        );
        $stmt->execute([
            ':name'  => $name,
            ':email' => $email,
            ':phone' => $phone !== '' ? $phone : null,
            ':hash'  => password_hash($password, PASSWORD_DEFAULT),
        ]);

        return ['ok' => true, 'errors' => [], 'user_id' => (int) $this->db->lastInsertId()];
    }

    /**
     * ĐĂNG NHẬP: kiểm tra dữ liệu -> tìm user theo email -> password_verify -> ghi session.
     * @return array ['ok'=>bool, 'error'=>?string, 'user'=>?array]
     */
    public function login(string $email, string $password): array
    {
        $email = strtolower(trim($email));

        if ($email === '' || $password === '') {
            return ['ok' => false, 'error' => 'Vui lòng nhập email và mật khẩu.', 'user' => null];
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['ok' => false, 'error' => 'Email không hợp lệ.', 'user' => null];
        }

        $stmt = $this->db->prepare(
            'SELECT user_id, full_name, email, role, password_hash FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // Thông báo chung để không lộ email nào đã tồn tại
        if (!$user || !password_verify($password, $user['password_hash'])) {
            return ['ok' => false, 'error' => 'Email hoặc mật khẩu không đúng.', 'user' => null];
        }

        session_regenerate_id(true);
        $_SESSION['user_id']   = (int) $user['user_id'];
        $_SESSION['full_name'] = $user['full_name'];
        $_SESSION['email']     = $user['email'];
        $_SESSION['role']      = $user['role'];

        unset($user['password_hash']);
        return ['ok' => true, 'error' => null, 'user' => $user];
    }

    /** ĐĂNG XUẤT: xoá toàn bộ session */
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
