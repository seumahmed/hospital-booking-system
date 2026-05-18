<?php
require_once __DIR__ . '/../config/database.php';

class PatientModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function createProfile($userId, $dob, $bloodGroup, $gender, $address, $emergencyName, $emergencyPhone, $medicalNotes = '') {
        $stmt = $this->conn->prepare('INSERT INTO patients (user_id, date_of_birth, blood_group, gender, address, emergency_contact_name, emergency_contact_phone, medical_history_notes) VALUES (?,?,?,?,?,?,?,?)');
        $stmt->bind_param('isssssss', $userId, $dob, $bloodGroup, $gender, $address, $emergencyName, $emergencyPhone, $medicalNotes);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function getByUser($userId) {
        $stmt = $this->conn->prepare('SELECT p.*, u.name, u.email, u.phone, u.profile_pic FROM patients p INNER JOIN users u ON p.user_id = u.id WHERE p.user_id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getById($patientId) {
        $stmt = $this->conn->prepare('SELECT p.*, u.name, u.email, u.phone FROM patients p INNER JOIN users u ON p.user_id = u.id WHERE p.id = ? LIMIT 1');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function updateProfile($patientId, $dob, $bloodGroup, $gender, $address, $emergencyName, $emergencyPhone, $notes) {
        $stmt = $this->conn->prepare('UPDATE patients SET date_of_birth = ?, blood_group = ?, gender = ?, address = ?, emergency_contact_name = ?, emergency_contact_phone = ?, medical_history_notes = ? WHERE id = ?');
        $stmt->bind_param('sssssssi', $dob, $bloodGroup, $gender, $address, $emergencyName, $emergencyPhone, $notes, $patientId);
        return $stmt->execute();
    }

    public function searchPatients($keyword) {
        $like = '%' . $keyword . '%';
        $id = (int)$keyword;
        $stmt = $this->conn->prepare('SELECT p.id AS patient_id, u.name, u.email, u.phone, p.gender, p.blood_group, p.address FROM patients p INNER JOIN users u ON p.user_id = u.id WHERE u.name LIKE ? OR u.email = ? OR u.phone = ? OR p.id = ?');
        $stmt->bind_param('sssi', $like, $keyword, $keyword, $id);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getFullProfile($patientId) {
        $stmt = $this->conn->prepare('SELECT p.*, u.name, u.email, u.phone, u.profile_pic, (SELECT COUNT(*) FROM billing b INNER JOIN appointments a ON b.appointment_id = a.id WHERE a.patient_id = p.id AND b.payment_status = "pending") AS pending_bills, (SELECT COALESCE(SUM(b.amount), 0) FROM billing b INNER JOIN appointments a ON b.appointment_id = a.id WHERE a.patient_id = p.id AND b.payment_status = "pending") AS pending_amount FROM patients p INNER JOIN users u ON p.user_id = u.id WHERE p.id = ?');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function dependents($patientId) {
        $stmt = $this->conn->prepare('SELECT * FROM dependents WHERE primary_patient_id = ? ORDER BY name');
        $stmt->bind_param('i', $patientId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }
}
?>
