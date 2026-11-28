<?php
/**
 * class Cart — Giỏ hàng (giỏ vé) lưu trong $_SESSION['cart'].
 * Cấu trúc: $_SESSION['cart'][flight_id] = ['flight_id'=>int, 'qty'=>int]
 * Giá và thông tin chuyến luôn được đọc lại từ CSDL (bảng flights) để tránh sửa giá phía client.
 *
 *   add()      -> thêm vé (kiểm tra chuyến tồn tại + còn chỗ)
 *   update()   -> đổi số lượng
 *   remove()   -> xoá 1 chuyến khỏi giỏ
 *   clear()    -> xoá toàn bộ giỏ
 *   getItems() -> danh sách chi tiết (JOIN flights/airlines/airports)
 *   getTotal() -> tổng tiền
 */
class Cart
{
    public const MAX_QTY = 9;

    private PDO $db;
    private Flight $flights;

    public function __construct(PDO $db)
    {
        $this->db      = $db;
        $this->flights = new Flight($db);
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    /** @return array ['ok'=>bool,'message'=>string] */
    public function add(int $flightId, int $qty = 1): array
    {
        $flight = $this->flights->getById($flightId);
        if (!$flight) {
            return ['ok' => false, 'message' => 'Chuyến bay không tồn tại.'];
        }
        if ((int) $flight['seats_left'] <= 0) {
            return ['ok' => false, 'message' => 'Chuyến bay ' . $flight['flight_no'] . ' đã hết chỗ.'];
        }
        if ($qty < 1) {
            return ['ok' => false, 'message' => 'Số lượng vé không hợp lệ.'];
        }

        $current = $_SESSION['cart'][$flightId]['qty'] ?? 0;
        $newQty  = $current + $qty;
        $limit   = min(self::MAX_QTY, (int) $flight['seats_left']);
        if ($newQty > $limit) {
            return ['ok' => false, 'message' => "Chỉ có thể đặt tối đa $limit vé cho chuyến này."];
        }

        $_SESSION['cart'][$flightId] = ['flight_id' => $flightId, 'qty' => $newQty];
        return ['ok' => true, 'message' => 'Đã thêm chuyến ' . $flight['flight_no'] . ' vào giỏ hàng.'];
    }

    public function update(int $flightId, int $qty): array
    {
        if (!isset($_SESSION['cart'][$flightId])) {
            return ['ok' => false, 'message' => 'Chuyến bay không có trong giỏ hàng.'];
        }
        if ($qty <= 0) {
            return $this->remove($flightId);
        }
        $flight = $this->flights->getById($flightId);
        if (!$flight) {
            unset($_SESSION['cart'][$flightId]);
            return ['ok' => false, 'message' => 'Chuyến bay không còn tồn tại, đã xoá khỏi giỏ.'];
        }
        $limit = min(self::MAX_QTY, (int) $flight['seats_left']);
        if ($qty > $limit) {
            return ['ok' => false, 'message' => "Chỉ có thể đặt tối đa $limit vé cho chuyến này."];
        }
        $_SESSION['cart'][$flightId]['qty'] = $qty;
        return ['ok' => true, 'message' => 'Đã cập nhật số lượng vé.'];
    }

    public function remove(int $flightId): array
    {
        if (!isset($_SESSION['cart'][$flightId])) {
            return ['ok' => false, 'message' => 'Chuyến bay không có trong giỏ hàng.'];
        }
        unset($_SESSION['cart'][$flightId]);
        return ['ok' => true, 'message' => 'Đã xoá chuyến bay khỏi giỏ hàng.'];
    }

    public function clear(): void
    {
        $_SESSION['cart'] = [];
    }

    /** Danh sách chi tiết các chuyến trong giỏ (kèm qty, line_total) */
    public function getItems(): array
    {
        $items = [];
        foreach ($_SESSION['cart'] as $flightId => $row) {
            $flight = $this->flights->getById((int) $flightId);
            if (!$flight) {               // chuyến đã bị xoá khỏi CSDL
                unset($_SESSION['cart'][$flightId]);
                continue;
            }
            $flight['qty']        = (int) $row['qty'];
            $flight['line_total'] = $flight['qty'] * (float) $flight['price'];
            $items[] = $flight;
        }
        return $items;
    }

    public function getTotal(): float
    {
        return array_sum(array_column($this->getItems(), 'line_total'));
    }
}
