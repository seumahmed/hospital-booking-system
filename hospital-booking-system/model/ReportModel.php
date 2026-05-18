<?php
require_once __DIR__ . '/../config/database.php';

class ReportModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function doctorStats($doctorId) {
        $stmt = $this->conn->prepare('SELECT status, COUNT(*) AS total FROM appointments WHERE doctor_id = ? GROUP BY status');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stats = ['pending'=>0,'confirmed'=>0,'checked_in'=>0,'completed'=>0,'cancelled'=>0,'no_show'=>0];
        foreach ($rows as $row) {
            $stats[$row['status']] = (int)$row['total'];
        }
        $earn = $this->conn->prepare('SELECT COALESCE(SUM(d.consultation_fee),0) AS total FROM appointments a INNER JOIN doctors d ON a.doctor_id = d.id WHERE a.doctor_id = ? AND a.status = "completed"');
        $earn->bind_param('i', $doctorId);
        $earn->execute();
        $stats['earnings'] = (float)$earn->get_result()->fetch_assoc()['total'];
        return $stats;
    }

    public function doctorDailyEarnings($doctorId) {
        $stmt = $this->conn->prepare('SELECT a.appointment_date, COUNT(*) AS completed, SUM(d.consultation_fee) AS total FROM appointments a INNER JOIN doctors d ON a.doctor_id = d.id WHERE a.doctor_id = ? AND a.status = "completed" GROUP BY a.appointment_date ORDER BY a.appointment_date DESC LIMIT 30');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function adminDashboard() {
        $data = [];
        $queries = [
            'today_appointments' => 'SELECT COUNT(*) AS total FROM appointments WHERE appointment_date = CURDATE()',
            'patients' => 'SELECT COUNT(*) AS total FROM users WHERE role = "patient"',
            'doctors' => 'SELECT COUNT(*) AS total FROM users WHERE role = "doctor" AND is_active = 1',
            'pending_bills' => 'SELECT COUNT(*) AS total FROM billing WHERE payment_status = "pending"'
        ];
        foreach ($queries as $key => $sql) {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $data[$key] = (int)$stmt->get_result()->fetch_assoc()['total'];
        }
        return $data;
    }

    public function revenueReport() {
        $stmt = $this->conn->prepare('SELECT a.appointment_date, du.name AS doctor_name, s.name AS specialization, COALESCE(SUM(b.amount),0) AS revenue FROM billing b INNER JOIN appointments a ON b.appointment_id = a.id INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users du ON d.user_id = du.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE b.payment_status = "paid" GROUP BY a.appointment_date, d.id, s.id ORDER BY a.appointment_date DESC LIMIT 100');
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function appointmentVolumeReport() {
        $stmt = $this->conn->prepare('SELECT du.name AS doctor_name, s.name AS specialization, COUNT(a.id) AS total, SUM(a.status = "completed") AS completed, SUM(a.status = "cancelled") AS cancelled, SUM(a.status = "no_show") AS no_show FROM appointments a INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users du ON d.user_id = du.id LEFT JOIN specializations s ON d.specialization_id = s.id GROUP BY d.id, s.id ORDER BY total DESC LIMIT 100');
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
