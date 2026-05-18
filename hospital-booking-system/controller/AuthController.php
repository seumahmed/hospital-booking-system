<?php
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../model/PatientModel.php';

class AuthController {
    private $userModel;
    private $patientModel;

    public function __construct() {
        $this->userModel = new UserModel();
        $this->patientModel = new PatientModel();
    }

    public function login($email, $password) {
        $user = $this->userModel->authenticate($email, $password);
        if (!$user) {
            return 'Invalid email, password, or inactive account.';
        }
        // Normalise role and reset any previous logged-in session.
        $role = strtolower(trim((string)$user['role']));
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $role,
            'profile_pic' => $user['profile_pic']
        ];
        if ($role === 'doctor') redirect_to('view/doctor/dashboard.php');
        if ($role === 'patient') redirect_to('view/patient/dashboard.php');
        if ($role === 'receptionist') redirect_to('view/receptionist/dashboard.php');
        if ($role === 'admin') redirect_to('view/admin/dashboard.php');
        redirect_to('index.php');
    }

    public function registerPatient($data) {
        if (empty($data['name']) || empty($data['email']) || empty($data['password'])) {
            return 'Name, email, and password are required.';
        }
        if ($this->userModel->findByEmail($data['email'])) {
            return 'Email already exists.';
        }
        $userId = $this->userModel->create($data['name'], $data['email'], $data['password'], $data['phone'] ?? '', 'patient');
        $this->patientModel->createProfile(
            $userId,
            $data['date_of_birth'] ?? null,
            $data['blood_group'] ?? '',
            $data['gender'] ?? '',
            $data['address'] ?? '',
            $data['emergency_contact_name'] ?? '',
            $data['emergency_contact_phone'] ?? '',
            $data['medical_history_notes'] ?? ''
        );
        return '';
    }
}
?>
