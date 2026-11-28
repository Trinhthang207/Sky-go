<?php
/**
 * class AdminUser — QUẢN LÝ NGƯỜI DÙNG (bảng users)
 *   search()/count(), find(), validate(), create(), update(), delete()
 */
class AdminUser
{
    public const ROLES = ['customer' => 'Khách hàng', 'admin' => 'Quản trị viên'];

    public function __construct(private PDO $db) {}

    private function where(array $fl, array &$p): string
    {
        $w = [];
        $kw = trim($fl['q'] ?? '');
        if ($kw !== '') {
            $w[] = '(u.full_name LIKE :k1 OR u.email LIKE :k2 OR u.phone LIKE :k3)';
            $p[':k1'] = $p[':k2'] = $p[':k3'] = '%' . $kw . '%';
        }
        if (isset(self::ROLES[$fl['role'] ?? ''])) { $w[] = 'u.role = :r'; $p[':r'] = $fl['role']; }
        return $w ? ' WHERE ' . implode(' AND ', $w) : '';
    }

    public function count(array $fl = []): int
    {
        $p = [];
        $st = $this->db->prepare('SELECT COUNT(*) FROM users u' . $this->where($fl, $p));
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    public function search(array $fl, int $limit, int $offset): array
    {
        $p = [];
        $st = $this->db->prepare('SELECT u.user_id, u.full_name, u.email, u.phone, u.role, u.created_at,
                (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.user_id) AS orders
            FROM users u' . $this->where($fl, $p) . ' ORDER BY u.user_id DESC LIMIT :lim OFFSET :off');
        foreach ($p as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT user_id, full_name, email, phone, role, created_at FROM users WHERE user_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function orders(int $id): array
    {
        $st = $this->db->prepare('SELECT b.booking_id, b.status, b.created_at, f.flight_no, o.city AS oc, d.city AS dc
            FROM bookings b JOIN flights f ON f.flight_id=b.flight_id
            JOIN airports o ON o.airport_id=f.origin_id JOIN airports d ON d.airport_id=f.destination_id
            WHERE b.user_id = :id ORDER BY b.created_at DESC');
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }

    /** @param bool $isNew khi thêm mới bắt buộc có mật khẩu; khi sửa để trống = giữ nguyên */
    public function validate(array $in, ?int $id = null): array
    {
        $d = [
            'full_name' => trim($in['full_name'] ?? ''),
            'email'     => strtolower(trim($in['email'] ?? '')),
            'phone'     => trim($in['phone'] ?? ''),
            'role'      => $in['role'] ?? 'customer',
        ];
        $pw = $in['password'] ?? '';
        $e = [];
        if (mb_strlen($d['full_name']) < 2 || mb_strlen($d['full_name']) > 100) $e[] = 'Họ tên phải từ 2 đến 100 ký tự.';
        if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL) || strlen($d['email']) > 100) $e[] = 'Email không hợp lệ.';
        if ($d['phone'] !== '' && !preg_match('/^0\d{9,10}$/', $d['phone'])) $e[] = 'Số điện thoại phải gồm 10–11 chữ số và bắt đầu bằng 0.';
        if (!isset(self::ROLES[$d['role']])) $e[] = 'Vai trò không hợp lệ.';
        if ($id === null && $pw === '') $e[] = 'Vui lòng nhập mật khẩu cho tài khoản mới.';
        if ($pw !== '' && strlen($pw) < 6) $e[] = 'Mật khẩu phải có ít nhất 6 ký tự.';
        if (!$e) {
            $st = $this->db->prepare('SELECT COUNT(*) FROM users WHERE email = :e AND user_id <> :id');
            $st->execute([':e' => $d['email'], ':id' => (int) $id]);
            if ($st->fetchColumn() > 0) $e[] = 'Email này đã được sử dụng bởi tài khoản khác.';
        }
        $d['phone'] = $d['phone'] !== '' ? $d['phone'] : null;
        return [$e, $d, $pw];
    }

    public function create(array $d, string $pw): int
    {
        $st = $this->db->prepare('INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (:full_name, :email, :phone, :h, :role)');
        $st->execute($d + ['h' => password_hash($pw, PASSWORD_DEFAULT)]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d, string $pw = ''): void
    {
        $sql = 'UPDATE users SET full_name=:full_name, email=:email, phone=:phone, role=:role' . ($pw !== '' ? ', password_hash=:h' : '') . ' WHERE user_id=:id';
        $p = $d + ['id' => $id];
        if ($pw !== '') $p['h'] = password_hash($pw, PASSWORD_DEFAULT);
        $this->db->prepare($sql)->execute($p);
    }

    public function adminCount(): int
    {
        return (int) $this->db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
    }

    public function delete(int $id, int $currentAdminId): ?string
    {
        $u = $this->find($id);
        if (!$u) return 'Người dùng không tồn tại.';
        if ($id === $currentAdminId) return 'Bạn không thể xoá chính tài khoản đang đăng nhập.';
        if ($u['role'] === 'admin' && $this->adminCount() <= 1) return 'Không thể xoá quản trị viên cuối cùng.';
        $st = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE user_id = :id');
        $st->execute([':id' => $id]);
        $n = (int) $st->fetchColumn();
        if ($n > 0) return "Không thể xoá: người dùng này có $n đơn đặt vé. Hãy xoá các đơn đó trước.";
        $this->db->prepare('DELETE FROM users WHERE user_id = :id')->execute([':id' => $id]);
        return null;
    }
}
