<?php
/**
 * class Flight — "Sản phẩm" của site SkyGo = CHUYẾN BAY (bảng flights).
 *
 *   getByCategory() -> Sản phẩm theo loại (danh mục): chuyến bay đến 1 điểm đến, có lọc/sắp xếp
 *   getById()       -> Chi tiết sản phẩm
 *   getFeatured()   -> Trang chủ: chuyến bay giá tốt
 *   getRelated()    -> Chuyến bay liên quan ở trang chi tiết
 *   getAirlines()   -> danh sách hãng (cho bộ lọc)
 *   exists()        -> kiểm tra chuyến bay tồn tại
 */
class Flight
{
    private PDO $db;

    /** Câu SELECT chuẩn có JOIN 3 bảng airlines, airports (đi), airports (đến) */
    private const BASE_SELECT =
        'SELECT f.flight_id, f.flight_no, f.depart_time, f.arrive_time, f.price, f.seats_left,
                f.destination_id,
                al.airline_id, al.name AS airline_name, al.code AS airline_code,
                o.airport_id AS origin_id, o.code AS origin_code, o.city AS origin_city, o.name AS origin_name,
                d.code AS dest_code, d.city AS dest_city, d.name AS dest_name,
                TIMESTAMPDIFF(MINUTE, f.depart_time, f.arrive_time) AS duration_min
         FROM flights f
         JOIN airlines al ON al.airline_id = f.airline_id
         JOIN airports o  ON o.airport_id  = f.origin_id
         JOIN airports d  ON d.airport_id  = f.destination_id';

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function exists(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM flights WHERE flight_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Chi tiết 1 chuyến bay; null nếu không tồn tại */
    public function getById(int $id): ?array
    {
        if (!$this->exists($id)) {
            return null;
        }
        $stmt = $this->db->prepare(self::BASE_SELECT . ' WHERE f.flight_id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Danh sách chuyến bay theo danh mục (điểm đến).
     * $filters: airline_id (int), only_available (bool), sort (price_asc|price_desc|time_asc)
     */
    public function getByCategory(int $categoryId, array $filters = []): array
    {
        if ($categoryId <= 0) {
            return [];
        }
        $sql    = self::BASE_SELECT . ' WHERE f.destination_id = :cat';
        $params = [':cat' => $categoryId];

        $airlineId = (int) ($filters['airline_id'] ?? 0);
        if ($airlineId > 0) {
            $sql .= ' AND f.airline_id = :airline';
            $params[':airline'] = $airlineId;
        }
        if (!empty($filters['only_available'])) {
            $sql .= ' AND f.seats_left > 0';
        }

        $orderBy = [
            'price_asc'  => 'f.price ASC',
            'price_desc' => 'f.price DESC',
            'time_asc'   => 'f.depart_time ASC',
        ];
        $sort = $filters['sort'] ?? 'price_asc';
        $sql .= ' ORDER BY ' . ($orderBy[$sort] ?? $orderBy['price_asc']); // whitelist chống SQL injection

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Chuyến bay giá tốt nhất còn chỗ — hiển thị trang chủ */
    public function getFeatured(int $limit = 6): array
    {
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            self::BASE_SELECT . ' WHERE f.seats_left > 0 ORDER BY f.price ASC LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Chuyến bay cùng điểm đến, khác chuyến đang xem */
    public function getRelated(int $categoryId, int $excludeId, int $limit = 3): array
    {
        $limit = max(1, min($limit, 10));
        $stmt = $this->db->prepare(
            self::BASE_SELECT . ' WHERE f.destination_id = :cat AND f.flight_id <> :ex AND f.seats_left > 0
             ORDER BY f.price ASC LIMIT :lim'
        );
        $stmt->bindValue(':cat', $categoryId, PDO::PARAM_INT);
        $stmt->bindValue(':ex', $excludeId, PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    /** Danh sách hãng bay (bảng airlines) */
    public function getAirlines(): array
    {
        return $this->db->query('SELECT airline_id, name, code FROM airlines ORDER BY name')->fetchAll();
    }
}
