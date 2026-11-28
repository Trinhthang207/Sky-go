<?php
/**
 * class AdminCategory — QUẢN LÝ LOẠI SẢN PHẨM (Danh mục = Điểm đến = bảng airports)
 *   search() / count() -> Xem + Tìm kiếm (có phân trang)
 *   find()             -> Lấy 1 bản ghi để sửa
 *   validate()         -> Kiểm tra dữ liệu (mã sân bay, tên, thành phố, trùng mã)
 *   create()/update()  -> Thêm / Sửa
 *   delete()           -> Xoá (chặn nếu còn chuyến bay tham chiếu)
 */
class AdminCategory
{
    public function __construct(private PDO $db) {}

    private function where(string $kw, array &$p): string
    {
        if ($kw === '') return '';
        $p[':k1'] = $p[':k2'] = $p[':k3'] = '%' . $kw . '%';
        return ' WHERE a.code LIKE :k1 OR a.name LIKE :k2 OR a.city LIKE :k3';
    }

    public function count(string $kw = ''): int
    {
        $p = [];
        $st = $this->db->prepare('SELECT COUNT(*) FROM airports a' . $this->where($kw, $p));
        $st->execute($p);
        return (int) $st->fetchColumn();
    }

    public function search(string $kw, int $limit, int $offset): array
    {
        $p = [];
        $sql = 'SELECT a.airport_id, a.code, a.name, a.city,
                  (SELECT COUNT(*) FROM flights f WHERE f.destination_id = a.airport_id) AS to_flights,
                  (SELECT COUNT(*) FROM flights f WHERE f.origin_id = a.airport_id) AS from_flights
                FROM airports a' . $this->where($kw, $p) . ' ORDER BY a.airport_id DESC LIMIT :lim OFFSET :off';
        $st = $this->db->prepare($sql);
        foreach ($p as $k => $v) $st->bindValue($k, $v);
        $st->bindValue(':lim', $limit, PDO::PARAM_INT);
        $st->bindValue(':off', $offset, PDO::PARAM_INT);
        $st->execute();
        return $st->fetchAll();
    }

    public function find(int $id): ?array
    {
        $st = $this->db->prepare('SELECT * FROM airports WHERE airport_id = :id');
        $st->execute([':id' => $id]);
        return $st->fetch() ?: null;
    }

    public function all(): array
    {
        return $this->db->query('SELECT airport_id, code, name, city FROM airports ORDER BY city')->fetchAll();
    }

    /** @return array [errors[], cleanData[]] */
    public function validate(array $in, ?int $id = null): array
    {
        $d = [
            'code' => strtoupper(trim($in['code'] ?? '')),
            'name' => trim($in['name'] ?? ''),
            'city' => trim($in['city'] ?? ''),
        ];
        $e = [];
        if (!preg_match('/^[A-Z0-9]{2,5}$/', $d['code'])) $e[] = 'Mã sân bay gồm 2–5 ký tự chữ/số (ví dụ: SGN).';
        if (mb_strlen($d['name']) < 3 || mb_strlen($d['name']) > 100) $e[] = 'Tên sân bay phải từ 3 đến 100 ký tự.';
        if (mb_strlen($d['city']) < 2 || mb_strlen($d['city']) > 50) $e[] = 'Thành phố phải từ 2 đến 50 ký tự.';
        if (!$e) {
            $st = $this->db->prepare('SELECT COUNT(*) FROM airports WHERE code = :c AND airport_id <> :id');
            $st->execute([':c' => $d['code'], ':id' => (int) $id]);
            if ($st->fetchColumn() > 0) $e[] = 'Mã sân bay "' . $d['code'] . '" đã tồn tại.';
        }
        return [$e, $d];
    }

    public function create(array $d): int
    {
        $st = $this->db->prepare('INSERT INTO airports (code, name, city) VALUES (:code, :name, :city)');
        $st->execute($d);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $d): void
    {
        $st = $this->db->prepare('UPDATE airports SET code = :code, name = :name, city = :city WHERE airport_id = :id');
        $st->execute($d + ['id' => $id]);
    }

    /** @return string|null thông báo lỗi nếu không xoá được */
    public function delete(int $id): ?string
    {
        if (!$this->find($id)) return 'Loại sản phẩm không tồn tại.';
        $st = $this->db->prepare('SELECT COUNT(*) FROM flights WHERE origin_id = :id OR destination_id = :id2');
        $st->execute([':id' => $id, ':id2' => $id]);
        $n = (int) $st->fetchColumn();
        if ($n > 0) return "Không thể xoá: còn $n chuyến bay đang dùng sân bay này. Hãy xoá/chuyển các chuyến bay trước.";
        $this->db->prepare('DELETE FROM airports WHERE airport_id = :id')->execute([':id' => $id]);
        return null;
    }
}
