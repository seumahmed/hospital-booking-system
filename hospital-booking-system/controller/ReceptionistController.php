<?php
require_once __DIR__ . '/../model/ReceptionistModel.php';
require_once __DIR__ . '/../model/PatientModel.php';
require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../model/DoctorModel.php';
require_once __DIR__ . '/../model/AppointmentModel.php';
require_once __DIR__ . '/../model/AvailabilityModel.php';
require_once __DIR__ . '/../includes/functions.php';

class ReceptionistController {
    private $receptionistModel;
    private $patientModel;
    private $userModel;
    private $doctorModel;
    private $appointmentModel;
    private $availabilityModel;

    public function __construct() {
        $this->receptionistModel = new ReceptionistModel();
        $this->patientModel = new PatientModel();
        $this->userModel = new UserModel();
        $this->doctorModel = new DoctorModel();
        $this->appointmentModel = new AppointmentModel();
        $this->availabilityModel = new AvailabilityModel();
    }

    public function dashboardData() {
        $today = date('Y-m-d');
        return [
            'today' => $this->appointmentModel->todayAll(),
            'today_grouped' => $this->appointmentModel->allGroupedByDoctor($today),
            'doctors' => $this->doctorModel->listDoctors(),
            'waiting' => $this->appointmentModel->all($today, 0, 'checked_in'),
            'waiting_grouped' => $this->appointmentModel->waitingGroupedByDoctor($today),
        ];
    }

    public function appointmentsData() {
        $date = $_GET['date'] ?? date('Y-m-d');
        $status = $_GET['status'] ?? '';
        $doctorId = (int)($_GET['doctor_id'] ?? 0);
        $view = $_GET['view'] ?? 'list';
        return [
            'appointments' => $this->appointmentModel->all($date, $doctorId, $status),
            'appointments_grouped' => $doctorId === 0 ? $this->appointmentModel->allGroupedByDoctor($date, $status) : [],
            'doctors' => $this->doctorModel->listDoctors(),
            'date' => $date,
            'status' => $status,
            'doctor_id' => $doctorId,
            'view' => $view,
        ];
    }

    public function patientProfileData($patientId) {
        $profile = $this->patientModel->getFullProfile($patientId);
        if (!$profile) return null;
        $upcoming = $this->appointmentModel->upcomingForPatient($patientId);
        $billing = $this->appointmentModel->billingForPatient($patientId);
        return [
            'profile' => $profile,
            'upcoming' => $upcoming,
            'billing' => $billing,
        ];
    }

    public function patientsData() {
        return [
            'patients' => $this->patientModel->searchPatients($_GET['q'] ?? ''),
            'doctors' => $this->doctorModel->listDoctors(),
        ];
    }

    public function registerPatient($post) {
        $errors = [];
        $name = trim($post['name'] ?? '');
        $email = trim($post['email'] ?? '');
        $phone = trim($post['phone'] ?? '');
        if ($name === '') $errors[] = 'Name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email is required.';
        if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) $errors[] = 'Phone number must be exactly 11 digits.';
        if ($errors) return implode(' ', $errors);
        if ($this->userModel->findByEmail($email)) return 'Email already exists.';
        $password = trim($post['password'] ?? '') ?: 'patient123';
        $userId = $this->userModel->create($name, $email, $password, $phone, 'patient');
        $this->patientModel->createProfile(
            $userId,
            $post['date_of_birth'] ?? null,
            $post['blood_group'] ?? '',
            $post['gender'] ?? '',
            $post['address'] ?? '',
            $post['emergency_contact_name'] ?? '',
            $post['emergency_contact_phone'] ?? '',
            $post['medical_history_notes'] ?? ''
        );
        return 'success:Patient registered successfully.';
    }

    public function bookWalkIn($post) {
        $errors = [];
        $patientId = (int)($post['patient_id'] ?? 0);
        $doctorId = (int)($post['doctor_id'] ?? 0);
        $date = trim($post['appointment_date'] ?? '');
        $time = trim($post['appointment_time'] ?? '');
        $reason = trim($post['reason'] ?? '');
        if ($patientId <= 0) $errors[] = 'Patient is required.';
        if ($doctorId <= 0) $errors[] = 'Doctor is required.';
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) $errors[] = 'Valid appointment date is required.';
        if ($time === '') $errors[] = 'Appointment time is required.';
        if ($reason === '') $errors[] = 'Reason is required.';
        if ($errors) return implode(' ', $errors);
        $this->appointmentModel->create($patientId, $doctorId, $date, $time, $reason, 'receptionist');
        return 'success:Walk-in appointment created successfully.';
    }

    public function scheduleData() {
        $date = $_GET['date'] ?? date('Y-m-d');
        return [
            'doctors' => $this->doctorModel->listDoctors(),
            'schedule' => $this->appointmentModel->all(
                $date,
                (int)($_GET['doctor_id'] ?? 0),
                $_GET['status'] ?? ''
            ),
            'date' => $date,
            'all_doctor_availability' => $this->availabilityModel->getAllDoctorsAvailability($date),
        ];
    }

    public function cancelAppointment($post) {
        $id = (int)($post['appointment_id'] ?? 0);
        $reason = trim($post['cancel_reason'] ?? $post['reason'] ?? '');
        if ($id <= 0) return 'Invalid appointment.';
        if ($reason === '') return 'Cancel reason is required.';
        $appt = $this->appointmentModel->find($id);
        if (!$appt) return 'Appointment not found.';
        $this->appointmentModel->updateStatus($id, 'cancelled');
        $this->appointmentModel->addCancelReason($id, $reason);
        return 'success:Appointment cancelled.';
    }

    public function rescheduleAppointment($post) {
        $id = (int)($post['appointment_id'] ?? 0);
        $date = trim($post['new_date'] ?? '');
        $time = trim($post['new_time'] ?? '');
        $reason = trim($post['reschedule_reason'] ?? $post['reason'] ?? '');
        if ($id <= 0) return 'Invalid appointment.';
        if ($date === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return 'Valid new date is required.';
        if ($time === '') return 'New time is required.';
        if ($reason === '') return 'Reason for rescheduling is required.';
        $appt = $this->appointmentModel->find($id);
        if (!$appt) return 'Appointment not found.';
        $this->appointmentModel->reschedule($id, $date, $time, $reason);
        return 'success:Appointment rescheduled successfully.';
    }

    public function paymentData($appointmentId) {
        $appt = $this->appointmentModel->find($appointmentId);
        if (!$appt) return null;
        $bill = $this->appointmentModel->getBillForAppointment($appointmentId);
        // Auto-create bill if appointment is completed and no bill exists yet
        if (!$bill && $appt['status'] === 'completed') {
            $this->appointmentModel->createOrUpdateBill($appointmentId, $appt['patient_id'], $appt['consultation_fee']);
            $bill = $this->appointmentModel->getBillForAppointment($appointmentId);
        }
        return ['appointment' => $appt, 'bill' => $bill];
    }

    public function processPayment($post) {
        $billingId = (int)($post['billing_id'] ?? 0);
        $method = trim($post['payment_method'] ?? '');
        $allowed = ['cash', 'card', 'bkash', 'nagad', 'rocket'];
        if ($billingId <= 0) return 'Invalid billing record.';
        if (!in_array($method, $allowed, true)) return 'Invalid payment method.';
        $this->appointmentModel->markPaid($billingId, $method);
        return 'success:Payment processed successfully.';
    }

    public function reportData() {
        $date = $_GET['date'] ?? date('Y-m-d');
        return [
            'date' => $date,
            'summary' => $this->appointmentModel->dailySummary($date),
            'appointments' => $this->appointmentModel->all($date, 0, ''),
        ];
    }

    public function profileData() {
        return $this->userModel->findById(current_user_id());
    }

    public function updateProfile($post) {
        $name = trim($post['name'] ?? '');
        $phone = trim($post['phone'] ?? '');
        if ($name === '') return 'Name is required.';
        if ($phone !== '' && !preg_match('/^\d{11}$/', $phone)) return 'Phone number must be exactly 11 digits.';
        try {
            $pic = upload_profile_picture('profile_pic');
        } catch (Exception $e) {
            return $e->getMessage();
        }
        $this->userModel->updateBasic(current_user_id(), $name, $phone, $pic);
        $_SESSION['user']['name'] = $name;
        return 'success:Profile updated successfully.';
    }

    public function changePassword($post) {
        $current = $post['current_password'] ?? '';
        $new = $post['new_password'] ?? '';
        $confirm = $post['confirm_password'] ?? '';
        if ($new === '' || strlen($new) < 6) return 'New password must be at least 6 characters.';
        if ($new !== $confirm) return 'Passwords do not match.';
        $user = $this->userModel->findById(current_user_id());
        if (!$user || !password_verify($current, $user['password_hash'])) return 'Current password is incorrect.';
        $this->userModel->changePassword(current_user_id(), $new);
        return 'success:Password changed successfully.';
    }
}
?>
