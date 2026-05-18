<?php
require_once __DIR__ . '/../config/database.php';

class ReviewModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function listForDoctor($doctorId) {
        $stmt = $this->conn->prepare('SELECT r.*, u.name AS patient_name FROM doctor_reviews r INNER JOIN patients p ON r.patient_id = p.id INNER JOIN users u ON p.user_id = u.id WHERE r.doctor_id = ? ORDER BY r.created_at DESC');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function save($appointmentId, $patientId, $doctorId, $rating, $reviewText) {
        $stmt = $this->conn->prepare('SELECT id FROM doctor_reviews WHERE appointment_id = ? AND patient_id = ? LIMIT 1');
        $stmt->bind_param('ii', $appointmentId, $patientId);
        $stmt->execute();
        $existing = $stmt->get_result()->fetch_assoc();
        if ($existing) {
            $update = $this->conn->prepare('UPDATE doctor_reviews SET rating = ?, review_text = ? WHERE id = ?');
            $update->bind_param('isi', $rating, $reviewText, $existing['id']);
            return $update->execute();
        }
        $insert = $this->conn->prepare('INSERT INTO doctor_reviews (appointment_id, patient_id, doctor_id, rating, review_text, doctor_reply, created_at) VALUES (?, ?, ?, ?, ?, "", NOW())');
        $insert->bind_param('iiiis', $appointmentId, $patientId, $doctorId, $rating, $reviewText);
        return $insert->execute();
    }

    public function reply($reviewId, $doctorId, $reply) {
        $stmt = $this->conn->prepare('UPDATE doctor_reviews SET doctor_reply = ? WHERE id = ? AND doctor_id = ?');
        $stmt->bind_param('sii', $reply, $reviewId, $doctorId);
        return $stmt->execute();
    }
}
?>
