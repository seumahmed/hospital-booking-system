<?php
require_once __DIR__ . '/../config/database.php';

class ConsultationModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function save($appointmentId, $doctorId, $patientId, $symptoms, $diagnosis, $prescription, $followUpDate) {
        $stmt = $this->conn->prepare('SELECT id FROM consultation_notes WHERE appointment_id = ? LIMIT 1');
        $stmt->bind_param('i', $appointmentId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        if ($existing) {
            $update = $this->conn->prepare('UPDATE consultation_notes SET symptoms = ?, diagnosis = ?, prescription = ?, follow_up_date = ? WHERE id = ?');
            $update->bind_param('ssssi', $symptoms, $diagnosis, $prescription, $followUpDate, $existing['id']);
            return $update->execute();
        }
        $insert = $this->conn->prepare('INSERT INTO consultation_notes (appointment_id, doctor_id, patient_id, symptoms, diagnosis, prescription, follow_up_date, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())');
        $insert->bind_param('iiissss', $appointmentId, $doctorId, $patientId, $symptoms, $diagnosis, $prescription, $followUpDate);
        return $insert->execute();
    }

    public function getByAppointment($appointmentId) {
        $stmt = $this->conn->prepare('SELECT * FROM consultation_notes WHERE appointment_id = ? LIMIT 1');
        $stmt->bind_param('i', $appointmentId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function historyForDoctorPatient($doctorId, $patientId) {
        $stmt = $this->conn->prepare('SELECT c.*, a.appointment_date, a.appointment_time FROM consultation_notes c INNER JOIN appointments a ON c.appointment_id = a.id WHERE c.doctor_id = ? AND c.patient_id = ? ORDER BY c.created_at DESC');
        $stmt->bind_param('ii', $doctorId, $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function historyForPatient($patientId) {
        $stmt = $this->conn->prepare('SELECT c.*, a.appointment_date, a.appointment_time, u.name AS doctor_name FROM consultation_notes c INNER JOIN appointments a ON c.appointment_id = a.id INNER JOIN doctors d ON c.doctor_id = d.id INNER JOIN users u ON d.user_id = u.id WHERE c.patient_id = ? ORDER BY c.created_at DESC');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
