<?php
/**
 * class AdminFlight — QUẢN LÝ SẢN PHẨM (Chuyến bay = bảng flights)
 *   search()/count() -> Xem + Tìm kiếm + lọc theo loại (điểm đến), hãng
 *   find(), validate(), create(), update(), delete()
 */
class AdminFlight
{
    public const MAX_PRICE = 99999999;

    public function __construct(private PDO $db) {}

    private const FROM = ' FROM flights f
        JOIN airlines al ON al.airline_id = f.airline_id
        JOIN airports o ON o.airport_id = f.origin_id
        JOIN airports d ON d.airport_id = f.destination_id';

    private function where(array $fl, array &$p): string
    {
        $w = [];
        $kw = trim($fl['q'] ?? '');
        if ($kw !== '') {
            $w[] = '(f.flight_no LIKE :k1 OR o.city LIKE :k2 OR d.city LIKE :k3 OR al.name LIKE :k4)';
            $p[':k1'] = $p[':k2'] = $p[':k3'] = $p[':k4'] = '%' . $kw . '%';
        }
        if (!empty($fl['category'])) { $w[] = 'f.destination_id = :cat'; $p[':cat'] = (int) $fl['category']; }
        if (!empty($fl['airline']))  { $w[] = 'f.airline_id = :air';     $p[':air'] = (int) $fl['airline']; }
        return $w ? ' WHERE ' . implode(' AND ', $w) : '';
    }

    public function count(array $fl = []): int
    {
        $p = [];
        $st = $this->db->prepare('SELECT COUNT(*)' . self::FROM . $this->where($fl, $p));
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    public function search(array $fl, int $limit, int $offset): array
    {
        $p = [];
        $sql = 'SELECT f.*, al.name AS airline_name, o.code AS origin_code, o.city AS origin_city,
                       d.code AS dest_code, d.city AS dest_city' . self::FROM . $this->where($fl, $p)
             . ' ORDER BY f.depart_time DESC, f.flight_id DESC LIMIT :lim OFFSET :off';
        $st = $this->db->prepare($sql);
        foreach ($p as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM flights WHERE flight_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function airlines(): array
    {
        return $this->db->query('SELECT airline_id, name, code FROM airlines ORDER BY name')->fetchAll();
    }

    private static function dt(string $v): ?string
    {
        $v = str_replace('T', ' ', trim($v));
        $d = DateTime::createFromFormat('Y-m-d H:i', $v) ?: DateTime::createFromFormat('Y-m-d H:i:s', $v);
        return $d ? $d->format('Y-m-d H:i:s') : null;
    }

    public function validate(array $in): array
    {
        $d = [
            'flight_no'      => strtoupper(trim($in['flight_no'] ?? '')),
            'airline_id'     => (int) ($in['airline_id'] ?? 0),
            'origin_id'      => (int) ($in['origin_id'] ?? 0),
            'destination_id' => (int) ($in['destination_id'] ?? 0),
            'depart_time'    => self::dt($in['depart_time'] ?? ''),
            'arrive_time'    => self::dt($in['arrive_time'] ?? ''),
            'price'          => str_replace([',', '.', ' '], '', (string) ($in['price'] ?? '')),
            'seats_left'     => trim((string) ($in['seats_left'] ?? '')),
        ];
        $e = [];
        if (!preg_match('/^[A-Z0-9]{3,10}$/', $d['flight_no'])) $e[] = 'Số hiệu chuyến bay gồm 3–10 ký tự chữ/số (ví dụ: VN204).';
        $chk = fn(string $sql, int $id) => (function () use ($sql, $id) { $s = $this->db->prepare($sql); $s->execute([$id]); return (int) $s->fetchColumn() > 0; })();
        if (!$chk('SELECT COUNT(*) FROM airlines WHERE airline_id = ?', $d['airline_id'])) $e[] = 'Vui lòng chọn hãng bay hợp lệ.';
        if (!$chk('SELECT COUNT(*) FROM airports WHERE airport_id = ?', $d['origin_id'])) $e[] = 'Vui lòng chọn điểm đi hợp lệ.';
        if (!$chk('SELECT COUNT(*) FROM airports WHERE airport_id = ?', $d['destination_id'])) $e[] = 'Vui lòng chọn điểm đến (loại sản phẩm) hợp lệ.';
        if ($d['origin_id'] && $d['origin_id'] === $d['destination_id']) $e[] = 'Điểm đi và điểm đến không được trùng nhau.';
        if (!$d['depart_time']) $e[] = 'Giờ khởi hành không hợp lệ.';
        if (!$d['arrive_time']) $e[] = 'Giờ đến không hợp lệ.';
        if ($d['depart_time'] && $d['arrive_time'] && $d['arrive_time'] <= $d['depart_time']) $e[] = 'Giờ đến phải sau giờ khởi hành.';
        if (!ctype_digit($d['price']) || (int) $d['price'] <= 0 || (int) $d['price'] > self::MAX_PRICE) $e[] = 'Giá vé phải là số nguyên dương, tối đa ' . number_format(self::MAX_PRICE, 0, ',', '.') . '₫.';
        if (!ctype_digit($d['seats_left']) || (int) $d['seats_left'] > 1000) $e[] = 'Số chỗ còn lại phải là số nguyên từ 0 đến 1000.';
        return [$e, $d];
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO flights (flight_no, airline_id, origin_id, destination_id, depart_time, arrive_time, price, seats_left)
            VALUES (:flight_no, :airline_id, :origin_id, :destination_id, :depart_time, :arrive_time, :price, :seats_left)');
        $st->execute($d);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare('UPDATE flights SET flight_no=:flight_no, airline_id=:airline_id, origin_id=:origin_id,
            destination_id=:destination_id, depart_time=:depart_time, arrive_time=:arrive_time, price=:price, seats_left=:seats_left
            WHERE flight_id=:id');
        $st->execute($d + [':id' => $id]);
    }

    public function delete(int $id): ?string
    {
        if (!$this->find($id)) return 'Chuyến bay không tồn tại.';
        $st = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE flight_id = :id');
        $st->execute([':id' => $id]);
        $n = (int) $st->fetchColumn();
        if ($n > 0) return "Không thể xoá: chuyến bay này đã có $n đơn đặt vé. Hãy đặt số chỗ về 0 thay vì xoá.";
        $this->db->prepare('DELETE FROM flights WHERE flight_id = :id')->execute([':id' => $id]);
        return null;
    }
}
