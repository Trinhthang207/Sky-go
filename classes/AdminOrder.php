<?php
/**
 * class AdminOrder — QUẢN LÝ ĐƠN HÀNG (bookings + payments + passengers)
 *   search()/count()   -> danh sách + tìm kiếm + lọc trạng thái
 *   find()/passengers()-> chi tiết đơn
 *   updateStatus()     -> cập nhật trạng thái đơn (confirmed|pending|cancelled)
 *   updatePayment()    -> cập nhật thanh toán (paid|unpaid)
 *   delete()           -> xoá đơn (passengers, payments xoá theo ON DELETE CASCADE)
 */
class AdminOrder
{
    public const STATUS = ['pending' => 'Chờ xác nhận', 'confirmed' => 'Đã xác nhận', 'cancelled' => 'Đã huỷ'];

    public function __construct(private PDO $db) {}

    private const SELECT = 'SELECT b.booking_id, b.status, b.created_at, b.user_id, b.flight_id,
            u.full_name, u.email, u.phone,
            f.flight_no, f.depart_time, f.arrive_time, f.price AS unit_price,
            o.code AS origin_code, o.city AS origin_city, d.code AS dest_code, d.city AS dest_city,
            al.name AS airline_name,
            p.payment_id, p.method, p.amount, p.paid_at, p.status AS pay_status,
            (SELECT COUNT(*) FROM passengers ps WHERE ps.booking_id = b.booking_id) AS pax
        FROM bookings b
        JOIN users u ON u.user_id = b.user_id
        JOIN flights f ON f.flight_id = b.flight_id
        JOIN airports o ON o.airport_id = f.origin_id
        JOIN airports d ON d.airport_id = f.destination_id
        JOIN airlines al ON al.airline_id = f.airline_id
        LEFT JOIN payments p ON p.booking_id = b.booking_id';

    private function where(array $fl, array &$p): string
    {
        $w = [];
        $kw = trim($fl['q'] ?? '');
        if ($kw !== '') {
            $w[] = '(u.full_name LIKE :k1 OR u.email LIKE :k2 OR f.flight_no LIKE :k3 OR b.booking_id = :kid)';
            $p[':k1'] = $p[':k2'] = $p[':k3'] = '%' . $kw . '%';
            $p[':kid'] = (int) ltrim(strtoupper($kw), 'SG#');
        }
        if (isset(self::STATUS[$fl['status'] ?? ''])) { $w[] = 'b.status = :st'; $p[':st'] = $fl['status']; }
        if (in_array($fl['pay'] ?? '', ['paid', 'unpaid'], true)) {
            $w[] = $fl['pay'] === 'paid' ? "p.status = 'paid'" : "(p.status = 'unpaid' OR p.status IS NULL)";
        }
        return $w ? ' WHERE ' . implode(' AND ', $w) : '';
    }

    public function count(array $fl = []): int
    {
        $p = [];
        $sql = 'SELECT COUNT(*) FROM bookings b JOIN users u ON u.user_id=b.user_id JOIN flights f ON f.flight_id=b.flight_id
                LEFT JOIN payments p ON p.booking_id=b.booking_id' . $this->where($fl, $p);
        $st = $this->db->prepare($sql);
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    public function search(array $fl, int $limit, int $offset): array
    {
        $p = [];
        $st = $this->db->prepare(self::SELECT . $this->where($fl, $p) . ' ORDER BY b.created_at DESC, b.booking_id DESC LIMIT :lim OFFSET :off');
        foreach ($p as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare(self::SELECT . ' WHERE b.booking_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function passengers(int $id): array
    {
        $st = $this->db->prepare('SELECT * FROM passengers WHERE booking_id = :id ORDER BY passenger_id');
        $st->execute([':id' => $id]);
        return $st->fetchAll();
    }

    public function updateStatus(int $id, string $status): ?string
    {
        if (!isset(self::STATUS[$status])) return 'Trạng thái không hợp lệ.';
        if (!$this->find($id)) return 'Đơn hàng không tồn tại.';
        $this->db->prepare('UPDATE bookings SET status = :s WHERE booking_id = :id')->execute([':s' => $status, ':id' => $id]);
        return null;
    }

    public function updatePayment(int $id, string $status): ?string
    {
        if (!in_array($status, ['paid', 'unpaid'], true)) return 'Trạng thái thanh toán không hợp lệ.';
        $o = $this->find($id);
        if (!$o) return 'Đơn hàng không tồn tại.';
        if (!$o['payment_id']) return 'Đơn hàng này chưa có bản ghi thanh toán.';
        $this->db->prepare('UPDATE payments SET status = :s, paid_at = ' . ($status === 'paid' ? 'COALESCE(paid_at, NOW())' : 'NULL') . ' WHERE booking_id = :id')
                 ->execute([':s' => $status, ':id' => $id]);
        return null;
    }

    public function delete(int $id): ?string
    {
        if (!$this->find($id)) return 'Đơn hàng không tồn tại.';
        $this->db->prepare('DELETE FROM bookings WHERE booking_id = :id')->execute([':id' => $id]);
        return null;
    }
}
