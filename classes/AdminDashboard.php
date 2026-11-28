<?php
/** class AdminDashboard — số liệu cho TRANG CHỦ QUẢN TRỊ */
class AdminDashboard
{
    public function __construct(private PDO $db) {}

    private function val(string $sql) { return $this->db->query($sql)->fetchColumn(); }

    public function stats(): array
    {
        return [
            'flights'    => (int) $this->val('SELECT COUNT(*) FROM flights'),
            'categories' => (int) $this->val('SELECT COUNT(*) FROM airports'),
            'orders'     => (int) $this->val('SELECT COUNT(*) FROM bookings'),
            'pending'    => (int) $this->val("SELECT COUNT(*) FROM bookings WHERE status='pending'"),
            'users'      => (int) $this->val("SELECT COUNT(*) FROM users WHERE role='customer'"),
            'revenue'    => (float) $this->val("SELECT COALESCE(SUM(p.amount),0) FROM payments p JOIN bookings b ON b.booking_id=p.booking_id WHERE p.status='paid' AND b.status <> 'cancelled'"),
        ];
    }

    public function ordersByStatus(): array
    {
        $r = array_fill_keys(array_keys(AdminOrder::STATUS), 0);
        foreach ($this->db->query('SELECT status, COUNT(*) c FROM bookings GROUP BY status') as $row) $r[$row['status']] = (int) $row['c'];
        return $r;
    }

    public function topCategories(int $n = 5): array
    {
        return $this->db->query("SELECT a.city, a.code, COUNT(b.booking_id) AS orders
            FROM airports a JOIN flights f ON f.destination_id=a.airport_id LEFT JOIN bookings b ON b.flight_id=f.flight_id AND b.status<>'cancelled'
            GROUP BY a.airport_id, a.city, a.code ORDER BY orders DESC, a.city LIMIT " . (int) $n)->fetchAll();
    }

    public function lowSeats(int $n = 5): array
    {
        return $this->db->query("SELECT f.flight_id, f.flight_no, f.seats_left, f.depart_time, o.code oc, d.code dc
            FROM flights f JOIN airports o ON o.airport_id=f.origin_id JOIN airports d ON d.airport_id=f.destination_id
            WHERE f.seats_left <= 10 ORDER BY f.seats_left, f.depart_time LIMIT " . (int) $n)->fetchAll();
    }
}
