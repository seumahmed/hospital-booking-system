<?php
require_once __DIR__ . '/../model/PatientModel.php';
require_once __DIR__ . '/../model/DoctorModel.php';
require_once __DIR__ . '/../model/AvailabilityModel.php';
require_once __DIR__ . '/../model/AppointmentModel.php';
require_once __DIR__ . '/../model/ConsultationModel.php';
require_once __DIR__ . '/../model/ReviewModel.php';
require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../includes/functions.php';

class PatientController {
    private $patientModel;
    private $doctorModel;
    private $availabilityModel;
    private $appointmentModel;
    private $consultationModel;
    private $reviewModel;
    private $userModel;

    public function __construct() {
        $this->patientModel = new PatientModel();
        $this->doctorModel = new DoctorModel();
        $this->availabilityModel = new AvailabilityModel();
        $this->appointmentModel = new AppointmentModel();
        $this->consultationModel = new ConsultationModel();
        $this->reviewModel = new ReviewModel();
        $this->userModel = new UserModel();
    }

    public function currentPatient() {
        return $this->patientModel->getByUser(current_user_id());
    }

    public function dashboardData() {
        $patient = $this->currentPatient();
        return [
            'patient' => $patient,
            'doctors' => $this->doctorModel->searchApproved('', 0, 0, 0),
            'upcoming' => $this->appointmentModel->forPatient($patient['id'], false)
        ];
    }

    public function bookData() {
        return ['patient' => $this->currentPatient(), 'specializations' => $this->doctorModel->listSpecializations(), 'doctors' => $this->doctorModel->searchApproved('', 0, 0, 0)];
    }

    public function bookAppointment($post) {
        $patient = $this->currentPatient();
        if (!$patient) {
            return 'Patient profile not found.';
        }
        $this->appointmentModel->create($patient['id'], (int)$post['doctor_id'], $post['appointment_date'], $post['appointment_time'], $post['reason'] ?? '', 'patient');
        return 'Appointment request submitted successfully.';
    }

    public function appointmentsData() {
        $patient = $this->currentPatient();
        return ['patient' => $patient, 'upcoming' => $this->appointmentModel->forPatient($patient['id'], false), 'past' => $this->appointmentModel->forPatient($patient['id'], true), 'billing' => $this->appointmentModel->billingForPatient($patient['id'])];
    }

    public function historyData() {
        $patient = $this->currentPatient();
        return ['patient' => $patient, 'notes' => $this->consultationModel->historyForPatient($patient['id']), 'past' => $this->appointmentModel->forPatient($patient['id'], true)];
    }

    public function saveReview($post) {
        $patient = $this->currentPatient();
        $appointment = $this->appointmentModel->find((int)$post['appointment_id']);
        if (!$appointment || (int)$appointment['patient_id'] !== (int)$patient['id'] || $appointment['status'] !== 'completed') {
            return 'Review can only be submitted for your completed appointments.';
        }
        $rating = max(1, min(5, (int)$post['rating']));
        $this->reviewModel->save((int)$post['appointment_id'], $patient['id'], (int)$appointment['doctor_id'], $rating, $post['review_text'] ?? '');
        return 'Review saved successfully.';
    }

    public function profileData() {
        return ['patient' => $this->currentPatient()];
    }

    public function updateProfile($post) {
        $patient = $this->currentPatient();
        $photo = null;
        try {
            $photo = upload_profile_picture('profile_pic');
        } catch (Exception $e) {
            return $e->getMessage();
        }
        $this->userModel->updateBasic(current_user_id(), $post['name'] ?? $patient['name'], $post['phone'] ?? $patient['phone'], $photo);
        $this->patientModel->updateProfile($patient['id'], $post['date_of_birth'] ?? null, $post['blood_group'] ?? '', $post['gender'] ?? '', $post['address'] ?? '', $post['emergency_contact_name'] ?? '', $post['emergency_contact_phone'] ?? '', $post['medical_history_notes'] ?? '');
        if (!empty($post['new_password'])) {
            $this->userModel->changePassword(current_user_id(), $post['new_password']);
        }
        return 'Profile updated successfully.';
    }
}
?>
