<?php
require_once __DIR__ . '/../model/DoctorModel.php';
require_once __DIR__ . '/../model/AvailabilityModel.php';
require_once __DIR__ . '/../model/AppointmentModel.php';
require_once __DIR__ . '/../model/ConsultationModel.php';
require_once __DIR__ . '/../model/ReviewModel.php';
require_once __DIR__ . '/../model/ReportModel.php';
require_once __DIR__ . '/../model/UserModel.php';
require_once __DIR__ . '/../includes/functions.php';

class DoctorController {
    private $doctorModel;
    private $availabilityModel;
    private $appointmentModel;
    private $consultationModel;
    private $reviewModel;
    private $reportModel;
    private $userModel;

    public function __construct() {
        $this->doctorModel = new DoctorModel();
        $this->availabilityModel = new AvailabilityModel();
        $this->appointmentModel = new AppointmentModel();
        $this->consultationModel = new ConsultationModel();
        $this->reviewModel = new ReviewModel();
        $this->reportModel = new ReportModel();
        $this->userModel = new UserModel();
    }

    public function currentDoctor() {
        return $this->doctorModel->getByUser(current_user_id());
    }

    public function dashboardData() {
        $doctor = $this->currentDoctor();
        return [
            'doctor' => $doctor,
            'today' => $this->appointmentModel->todayForDoctor($doctor['id']),
            'week' => $this->appointmentModel->forDoctor($doctor['id'], date('Y-m-d'), date('Y-m-d', strtotime('+7 days'))),
            'stats' => $this->reportModel->doctorStats($doctor['id'])
        ];
    }

    public function profileData() {
        $doctor = $this->currentDoctor();
        return ['doctor' => $doctor, 'specializations' => $this->doctorModel->listSpecializations()];
    }

    public function updateProfile($post) {
    $doctor = $this->currentDoctor();

    $photo = null;

    try {
        $photo = upload_profile_picture('profile_pic');
    } catch (Exception $e) {
        return $e->getMessage();
    }

    $name = trim($post['name'] ?? $doctor['name']);
    $phone = trim($post['phone'] ?? $doctor['phone']);
    $specializationId = (int)($post['specialization_id'] ?? $doctor['specialization_id']);
    $bio = trim($post['bio'] ?? $doctor['bio']);
    $consultationFee = (float)($post['consultation_fee'] ?? $doctor['consultation_fee']);
    $licenseNumber = trim($post['license_number'] ?? $doctor['license_number']);
    $experienceYears = (int)($post['experience_years'] ?? $doctor['experience_years']);

    $this->userModel->updateBasic(
        current_user_id(),
        $name,
        $phone,
        $photo
    );

    $doctorPhoto = $photo ?: null;

    $this->doctorModel->updateProfile(
        $doctor['id'],
        $specializationId,
        $bio,
        $consultationFee,
        $doctorPhoto,
        $licenseNumber,
        $experienceYears
    );

    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['phone'] = $phone;

    if ($photo) {
        $_SESSION['user']['profile_pic'] = $photo;
    }

    return 'Profile updated successfully.';
}

    public function availabilityData() {
        $doctor = $this->currentDoctor();
        return ['doctor' => $doctor, 'availability' => $this->availabilityModel->getByDoctor($doctor['id']), 'leaves' => $this->availabilityModel->leaves($doctor['id'])];
    }

    public function saveAvailability($post) {
        $doctor = $this->currentDoctor();
        $days = $post['day_of_week'] ?? [];
        foreach ($days as $day) {
            $this->availabilityModel->save($doctor['id'], $day, $post['start_time'][$day], $post['end_time'][$day], (int)$post['slot_duration_minutes'][$day], isset($post['is_available'][$day]) ? 1 : 0);
        }
        return 'Weekly availability saved.';
    }

    public function addLeave($post) {
        $doctor = $this->currentDoctor();
        $this->availabilityModel->addLeave($doctor['id'], $post['leave_date'], $post['reason'] ?? '');
        return 'Leave date added.';
    }

    public function deleteLeave($id) {
        $doctor = $this->currentDoctor();
        $this->availabilityModel->deleteLeave((int)$id, $doctor['id']);
        return 'Leave date removed.';
    }

    public function appointmentsData() {
        $doctor = $this->currentDoctor();
        return ['doctor' => $doctor, 'appointments' => $this->appointmentModel->forDoctor($doctor['id'], date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('+30 days')))];
    }

    public function consultationData() {
        $doctor = $this->currentDoctor();
        return ['doctor' => $doctor, 'appointments' => $this->appointmentModel->forDoctor($doctor['id'], date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('+7 days')))];
    }

    public function reportsData() {
        $doctor = $this->currentDoctor();
        return ['doctor' => $doctor, 'stats' => $this->reportModel->doctorStats($doctor['id']), 'earnings' => $this->reportModel->doctorDailyEarnings($doctor['id']), 'reviews' => $this->reviewModel->listForDoctor($doctor['id'])];
    }
}
?>
