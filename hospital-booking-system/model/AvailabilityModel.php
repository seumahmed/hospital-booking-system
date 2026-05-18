<?php
require_once __DIR__ . '/../config/database.php';

class AvailabilityModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function getByDoctor($doctorId) {
        $stmt = $this->conn->prepare('SELECT * FROM doctor_availability WHERE doctor_id = ? ORDER BY FIELD(day_of_week, "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday")');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function save($doctorId, $day, $start, $end, $duration, $isAvailable) {
        $stmt = $this->conn->prepare('SELECT id FROM doctor_availability WHERE doctor_id = ? AND day_of_week = ? LIMIT 1');
        $stmt->bind_param('is', $doctorId, $day);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        if ($existing) {
            $update = $this->conn->prepare('UPDATE doctor_availability SET start_time = ?, end_time = ?, slot_duration_minutes = ?, is_available = ? WHERE id = ?');
            $update->bind_param('ssiii', $start, $end, $duration, $isAvailable, $existing['id']);
            return $update->execute();
        }
        $insert = $this->conn->prepare('INSERT INTO doctor_availability (doctor_id, day_of_week, start_time, end_time, slot_duration_minutes, is_available) VALUES (?, ?, ?, ?, ?, ?)');
        $insert->bind_param('isssii', $doctorId, $day, $start, $end, $duration, $isAvailable);
        return $insert->execute();
    }

    public function leaves($doctorId) {
        $stmt = $this->conn->prepare('SELECT * FROM leave_dates WHERE doctor_id = ? ORDER BY leave_date DESC');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function addLeave($doctorId, $leaveDate, $reason) {
        $stmt = $this->conn->prepare('INSERT INTO leave_dates (doctor_id, leave_date, reason) VALUES (?, ?, ?)');
        $stmt->bind_param('iss', $doctorId, $leaveDate, $reason);
        return $stmt->execute();
    }

    public function deleteLeave($id, $doctorId) {
        $stmt = $this->conn->prepare('DELETE FROM leave_dates WHERE id = ? AND doctor_id = ?');
        $stmt->bind_param('ii', $id, $doctorId);
        return $stmt->execute();
    }

    public function getAllDoctorsAvailability($date) {
        $day = date('l', strtotime($date));
        $stmt = $this->conn->prepare('SELECT d.id AS doctor_id, u.name AS doctor_name, s.name AS specialization, da.start_time, da.end_time, da.slot_duration_minutes, da.is_available FROM doctor_availability da INNER JOIN doctors d ON da.doctor_id = d.id INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE da.day_of_week = ? AND da.is_available = 1 AND d.is_approved = 1 AND u.is_active = 1 ORDER BY u.name');
        $stmt->bind_param('s', $day);
        $stmt->execute();
        $doctors = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $result = [];
        foreach ($doctors as $doc) {
            $docId = $doc['doctor_id'];
            $leave = $this->conn->prepare('SELECT id FROM leave_dates WHERE doctor_id = ? AND leave_date = ? LIMIT 1');
            $leave->bind_param('is', $docId, $date);
            $leave->execute();
            if ($leave->get_result()->fetch_assoc()) {
                $doc['available_slots'] = [];
                $doc['slot_count'] = 0;
                $doc['on_leave'] = true;
                $result[] = $doc;
                continue;
            }
            $takenStmt = $this->conn->prepare('SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status NOT IN ("cancelled","no_show")');
            $takenStmt->bind_param('is', $docId, $date);
            $takenStmt->execute();
            $takenRows = $takenStmt->get_result()->fetch_all(MYSQLI_ASSOC);
            $taken = array_column($takenRows, 'appointment_time');
            $slots = [];
            $current = strtotime($date . ' ' . $doc['start_time']);
            $end = strtotime($date . ' ' . $doc['end_time']);
            $step = max(10, (int)$doc['slot_duration_minutes']) * 60;
            while ($current + $step <= $end) {
                $slot = date('H:i:s', $current);
                if (!in_array($slot, $taken, true)) {
                    $slots[] = date('H:i', $current);
                }
                $current += $step;
            }
            $doc['available_slots'] = $slots;
            $doc['slot_count'] = count($slots);
            $doc['on_leave'] = false;
            $result[] = $doc;
        }
        usort($result, function($a, $b) { return $b['slot_count'] - $a['slot_count']; });
        return $result;
    }

    public function getSlots($doctorId, $date) {
        $day = date('l', strtotime($date));
        $leave = $this->conn->prepare('SELECT id FROM leave_dates WHERE doctor_id = ? AND leave_date = ? LIMIT 1');
        $leave->bind_param('is', $doctorId, $date);
        $leave->execute();
        if ($leave->get_result()->fetch_assoc()) {
            return [];
        }
        $stmt = $this->conn->prepare('SELECT * FROM doctor_availability WHERE doctor_id = ? AND day_of_week = ? AND is_available = 1 LIMIT 1');
        $stmt->bind_param('is', $doctorId, $day);
        $stmt->execute();
        $availability = $stmt->get_result()->fetch_assoc();
        if (!$availability) {
            return [];
        }
        $takenStmt = $this->conn->prepare('SELECT appointment_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status NOT IN ("cancelled", "no_show")');
        $takenStmt->bind_param('is', $doctorId, $date);
        $takenStmt->execute();
        $takenRows = $takenStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $taken = array_column($takenRows, 'appointment_time');
        $slots = [];
        $current = strtotime($date . ' ' . $availability['start_time']);
        $end = strtotime($date . ' ' . $availability['end_time']);
        $step = max(10, (int)$availability['slot_duration_minutes']) * 60;
        while ($current + $step <= $end) {
            $slot = date('H:i:s', $current);
            if (!in_array($slot, $taken, true)) {
                $slots[] = date('H:i', $current);
            }
            $current += $step;
        }
        return $slots;
    }
}
?>
