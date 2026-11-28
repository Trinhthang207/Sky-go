<?php
/**
 * class Category — "Danh mục" của site SkyGo = ĐIỂM ĐẾN (bảng airports).
 * Mỗi chuyến bay (flights.destination_id) thuộc về một danh mục điểm đến.
 *
 *   getAll()      -> Trang danh mục: mọi điểm đến + số chuyến + giá thấp nhất
 *   getFeatured() -> Trang chủ: vài điểm đến nổi bật
 *   findById()    -> lấy 1 danh mục (kiểm tra tồn tại)
 *   exists()      -> kiểm tra danh mục tồn tại
 */
class Category
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /** Kiểm tra danh mục (sân bay) có tồn tại không */
    public function exists(int $id): bool
    {
        if ($id <= 0) {
            return false;
        }
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM airports WHERE airport_id = :id');
        $stmt->execute([':id' => $id]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Lấy 1 danh mục theo id, null nếu không có */
    public function findById(int $id): ?array
    {
        if (!$this->exists($id)) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT a.airport_id, a.code, a.name, a.city,
                    COUNT(f.flight_id) AS total_flights,
                    MIN(f.price)       AS min_price
             FROM airports a
             LEFT JOIN flights f ON f.destination_id = a.airport_id
             WHERE a.airport_id = :id
             GROUP BY a.airport_id, a.code, a.name, a.city'
        );
        $stmt->execute([':id' => $id]);
        return $stmt->fetch() ?: null;
    }

    /** Danh sách mọi danh mục (có thể tìm theo từ khoá) */
    public function getAll(string $keyword = ''): array
    {
        $keyword = trim($keyword);
        $sql = 'SELECT a.airport_id, a.code, a.name, a.city,
                       COUNT(f.flight_id) AS total_flights,
                       MIN(f.price)       AS min_price
                FROM airports a
                LEFT JOIN flights f ON f.destination_id = a.airport_id';
        $params = [];
        if ($keyword !== '') {
            $sql .= ' WHERE a.city LIKE :k1 OR a.name LIKE :k2 OR a.code LIKE :k3';
            $params[':k1'] = $params[':k2'] = $params[':k3'] = '%' . $keyword . '%';
        }
        $sql .= ' GROUP BY a.airport_id, a.code, a.name, a.city ORDER BY total_flights DESC, a.city ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /** Các điểm đến nổi bật (nhiều chuyến nhất, chỉ lấy điểm đến có chuyến) */
    public function getFeatured(int $limit = 6): array
    {
        $limit = max(1, min($limit, 20));
        $stmt = $this->db->prepare(
            'SELECT a.airport_id, a.code, a.name, a.city,
                    COUNT(f.flight_id) AS total_flights,
                    MIN(f.price)       AS min_price
             FROM airports a
             INNER JOIN flights f ON f.destination_id = a.airport_id
             GROUP BY a.airport_id, a.code, a.name, a.city
             ORDER BY total_flights DESC, min_price ASC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
