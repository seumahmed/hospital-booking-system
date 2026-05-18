<?php
require_once __DIR__ . '/../config/database.php';

class AppointmentModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function create($patientId, $doctorId, $date, $time, $reason, $bookedBy = 'patient') {
        $stmt = $this->conn->prepare('INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, reason, status, booked_by, created_at) VALUES (?, ?, ?, ?, ?, "pending", ?, NOW())');
        $stmt->bind_param('iissss', $patientId, $doctorId, $date, $time, $reason, $bookedBy);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function find($id) {
        $stmt = $this->conn->prepare('SELECT a.*, pu.name AS patient_name, pu.phone AS patient_phone, du.name AS doctor_name, d.consultation_fee FROM appointments a INNER JOIN patients p ON a.patient_id = p.id INNER JOIN users pu ON p.user_id = pu.id INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users du ON d.user_id = du.id WHERE a.id = ? LIMIT 1');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function forDoctor($doctorId, $from = null, $to = null) {
        $from = $from ?: date('Y-m-d');
        $to = $to ?: date('Y-m-d', strtotime('+7 days'));
        $stmt = $this->conn->prepare('SELECT a.*, u.name AS patient_name, u.phone AS patient_phone FROM appointments a INNER JOIN patients p ON a.patient_id = p.id INNER JOIN users u ON p.user_id = u.id WHERE a.doctor_id = ? AND a.appointment_date BETWEEN ? AND ? ORDER BY a.appointment_date, a.appointment_time');
        $stmt->bind_param('iss', $doctorId, $from, $to);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function todayForDoctor($doctorId) {
        $today = date('Y-m-d');
        return $this->forDoctor($doctorId, $today, $today);
    }

    public function forPatient($patientId, $past = false) {
        if ($past) {
            $stmt = $this->conn->prepare('SELECT a.*, u.name AS doctor_name, s.name AS specialization FROM appointments a INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE a.patient_id = ? AND (a.appointment_date < CURDATE() OR a.status IN ("completed", "cancelled", "no_show")) ORDER BY a.appointment_date DESC, a.appointment_time DESC');
        } else {
            $stmt = $this->conn->prepare('SELECT a.*, u.name AS doctor_name, s.name AS specialization FROM appointments a INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status NOT IN ("completed", "cancelled", "no_show") ORDER BY a.appointment_date, a.appointment_time');
        }
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function all($date = '', $doctorId = 0, $status = '') {
        $date = $date ?: '%%';
        $status = $status ?: '%%';
        $stmt = $this->conn->prepare('SELECT a.*, pu.name AS patient_name, pu.phone AS patient_phone, du.name AS doctor_name, d.consultation_fee, s.name AS specialization FROM appointments a INNER JOIN patients p ON a.patient_id = p.id INNER JOIN users pu ON p.user_id = pu.id INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users du ON d.user_id = du.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE CAST(a.appointment_date AS CHAR) LIKE ? AND (? = 0 OR a.doctor_id = ?) AND a.status LIKE ? ORDER BY a.appointment_date DESC, a.appointment_time DESC LIMIT 200');
        $stmt->bind_param('siis', $date, $doctorId, $doctorId, $status);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function todayAll() {
        return $this->all(date('Y-m-d'), 0, '');
    }

    public function updateStatus($id, $status) {
        $allowed = ['pending','confirmed','checked_in','completed','cancelled','no_show','rejected'];
        if (!in_array($status, $allowed, true)) return false;
        $stmt = $this->conn->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $stmt->bind_param('si', $status, $id);
        return $stmt->execute();
    }

    public function updateStatusForDoctor($id, $doctorId, $status) {
        $allowed = ['pending','confirmed','checked_in','completed','cancelled','no_show','rejected'];
        if (!in_array($status, $allowed, true)) return false;
        $stmt = $this->conn->prepare('UPDATE appointments SET status = ? WHERE id = ? AND doctor_id = ?');
        $stmt->bind_param('sii', $status, $id, $doctorId);
        return $stmt->execute();
    }

    public function addCancelReason($id, $reason) {
        $stmt = $this->conn->prepare('UPDATE appointments SET reason = CONCAT(reason, " [Cancelled by receptionist: ", ?, "]") WHERE id = ?');
        $stmt->bind_param('si', $reason, $id);
        return $stmt->execute();
    }

    public function reschedule($id, $newDate, $newTime, $reason) {
        $stmt = $this->conn->prepare('UPDATE appointments SET appointment_date = ?, appointment_time = ?, reason = CONCAT(reason, " [Rescheduled: ", ?, "]"), status = "pending" WHERE id = ?');
        $stmt->bind_param('sssi', $newDate, $newTime, $reason, $id);
        return $stmt->execute();
    }

    public function getBillForAppointment($appointmentId) {
        $stmt = $this->conn->prepare('SELECT b.* FROM billing b WHERE b.appointment_id = ? LIMIT 1');
        $stmt->bind_param('i', $appointmentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function createOrUpdateBill($appointmentId, $patientId, $amount) {
        $stmt = $this->conn->prepare('SELECT id FROM billing WHERE appointment_id = ? LIMIT 1');
        $stmt->bind_param('i', $appointmentId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        if ($existing) {
            $update = $this->conn->prepare('UPDATE billing SET amount = ? WHERE id = ?');
            $update->bind_param('di', $amount, $existing['id']);
            return $update->execute();
        }
        $insert = $this->conn->prepare('INSERT INTO billing (appointment_id, patient_id, amount, payment_method, payment_status, paid_at) VALUES (?, ?, ?, "cash", "pending", NULL)');
        $insert->bind_param('iid', $appointmentId, $patientId, $amount);
        return $insert->execute();
    }

    public function markPaid($billingId, $method) {
        $stmt = $this->conn->prepare('UPDATE billing SET payment_method = ?, payment_status = "paid", paid_at = NOW() WHERE id = ?');
        $stmt->bind_param('si', $method, $billingId);
        return $stmt->execute();
    }

    public function billingForPatient($patientId) {
        $stmt = $this->conn->prepare('SELECT b.*, a.appointment_date, a.appointment_time, u.name AS doctor_name FROM billing b INNER JOIN appointments a ON b.appointment_id = a.id INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users u ON d.user_id = u.id WHERE b.patient_id = ? ORDER BY a.appointment_date DESC');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function upcomingForPatient($patientId) {
        $stmt = $this->conn->prepare('SELECT a.*, u.name AS doctor_name, s.name AS specialization FROM appointments a INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE a.patient_id = ? AND a.appointment_date >= CURDATE() AND a.status NOT IN ("completed","cancelled","no_show") ORDER BY a.appointment_date, a.appointment_time LIMIT 5');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function allGroupedByDoctor($date, $status = '') {
        $status = $status ?: '%%';
        $stmt = $this->conn->prepare('SELECT a.*, pu.name AS patient_name, pu.phone AS patient_phone, du.name AS doctor_name, s.name AS specialization FROM appointments a INNER JOIN patients p ON a.patient_id = p.id INNER JOIN users pu ON p.user_id = pu.id INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users du ON d.user_id = du.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE a.appointment_date = ? AND a.status LIKE ? ORDER BY du.name, a.appointment_time');
        $stmt->bind_param('ss', $date, $status);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['doctor_name']][] = $row;
        }
        return $grouped;
    }

    public function waitingGroupedByDoctor($date) {
        $status = 'checked_in';
        $stmt = $this->conn->prepare('SELECT a.*, pu.name AS patient_name, pu.phone AS patient_phone, du.name AS doctor_name FROM appointments a INNER JOIN patients p ON a.patient_id = p.id INNER JOIN users pu ON p.user_id = pu.id INNER JOIN doctors d ON a.doctor_id = d.id INNER JOIN users du ON d.user_id = du.id WHERE a.appointment_date = ? AND a.status = ? ORDER BY du.name, a.appointment_time');
        $stmt->bind_param('ss', $date, $status);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['doctor_name']][] = $row;
        }
        return $grouped;
    }

    public function dailySummary($date) {
        $stmt = $this->conn->prepare('SELECT COUNT(*) AS total, SUM(status = "checked_in") AS checked_in, SUM(status = "completed") AS completed, SUM(status = "cancelled") AS cancelled, SUM(status = "no_show") AS no_show, SUM(status = "pending") AS pending, SUM(status = "confirmed") AS confirmed FROM appointments WHERE appointment_date = ?');
        $stmt->bind_param('s', $date);
        $stmt->execute();
        $summary = $stmt->get_result()->fetch_assoc();
        $rev = $this->conn->prepare('SELECT COALESCE(SUM(b.amount),0) AS revenue FROM billing b INNER JOIN appointments a ON b.appointment_id = a.id WHERE a.appointment_date = ? AND b.payment_status = "paid"');
        $rev->bind_param('s', $date);
        $rev->execute();
        $summary['revenue'] = $rev->get_result()->fetch_assoc()['revenue'];
        return $summary;
    }
}
?>
