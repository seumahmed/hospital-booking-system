<?php
require_once __DIR__ . '/../config/database.php';

class DoctorModel {
    private $conn;

    public function __construct() {
        $db = new DBConnection();
        $this->conn = $db->connect();
    }

    public function listSpecializations() {
        $stmt = $this->conn->prepare('SELECT * FROM specializations ORDER BY name');
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function getByUser($userId) {
        $stmt = $this->conn->prepare('SELECT d.*, u.name, u.email, u.phone, u.profile_pic, s.name AS specialization FROM doctors d INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id WHERE d.user_id = ? LIMIT 1');
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function getById($doctorId) {
        $stmt = $this->conn->prepare('SELECT d.*, u.name, u.email, u.phone, u.profile_pic, s.name AS specialization, COALESCE(AVG(r.rating),0) AS avg_rating, COUNT(r.id) AS review_count FROM doctors d INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id LEFT JOIN doctor_reviews r ON r.doctor_id = d.id WHERE d.id = ? GROUP BY d.id LIMIT 1');
        $stmt->bind_param('i', $doctorId);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    public function listDoctors() {
        $stmt = $this->conn->prepare('SELECT d.*, u.name, u.email, u.phone, u.is_active, s.name AS specialization, COALESCE(AVG(r.rating),0) AS avg_rating FROM doctors d INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id LEFT JOIN doctor_reviews r ON r.doctor_id = d.id GROUP BY d.id ORDER BY u.name');
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function searchApproved($keyword = '', $specializationId = 0, $minFee = 0, $maxFee = 0) {
        $keyword = '%' . $keyword . '%';
        $stmt = $this->conn->prepare('SELECT d.id, u.name, u.email, u.phone, d.bio, d.consultation_fee, d.experience_years, d.photo_path, s.name AS specialization, COALESCE(AVG(r.rating),0) AS avg_rating, COUNT(r.id) AS review_count FROM doctors d INNER JOIN users u ON d.user_id = u.id LEFT JOIN specializations s ON d.specialization_id = s.id LEFT JOIN doctor_reviews r ON r.doctor_id = d.id WHERE u.is_active = 1 AND d.is_approved = 1 AND (u.name LIKE ? OR s.name LIKE ?) AND (? = 0 OR d.specialization_id = ?) AND (? = 0 OR d.consultation_fee >= ?) AND (? = 0 OR d.consultation_fee <= ?) GROUP BY d.id ORDER BY u.name');
        $stmt->bind_param('ssiidddd', $keyword, $keyword, $specializationId, $specializationId, $minFee, $minFee, $maxFee, $maxFee);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    public function createDoctorProfile($userId, $specializationId, $bio, $fee, $photoPath, $licenseNumber, $experienceYears, $approved = 1) {
        $stmt = $this->conn->prepare('INSERT INTO doctors (user_id, specialization_id, bio, consultation_fee, photo_path, license_number, experience_years, is_approved) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('iisdssii', $userId, $specializationId, $bio, $fee, $photoPath, $licenseNumber, $experienceYears, $approved);
        $stmt->execute();
        return $this->conn->insert_id;
    }

    public function updateProfile($doctorId, $specializationId, $bio, $fee, $photoPath, $licenseNumber, $experienceYears) {
        if ($photoPath) {
            $stmt = $this->conn->prepare('UPDATE doctors SET specialization_id = ?, bio = ?, consultation_fee = ?, photo_path = ?, license_number = ?, experience_years = ? WHERE id = ?');
            $stmt->bind_param('isdssii', $specializationId, $bio, $fee, $photoPath, $licenseNumber, $experienceYears, $doctorId);
        } else {
            $stmt = $this->conn->prepare('UPDATE doctors SET specialization_id = ?, bio = ?, consultation_fee = ?, license_number = ?, experience_years = ? WHERE id = ?');
            $stmt->bind_param('isdsii', $specializationId, $bio, $fee, $licenseNumber, $experienceYears, $doctorId);
        }
        return $stmt->execute();
    }

    public function toggleApproval($doctorId) {
        $stmt = $this->conn->prepare('UPDATE doctors SET is_approved = IF(is_approved = 1, 0, 1) WHERE id = ?');
        $stmt->bind_param('i', $doctorId);
        return $stmt->execute();
    }
}
?>
