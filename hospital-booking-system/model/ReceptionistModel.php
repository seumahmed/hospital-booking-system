<?php
require_once __DIR__ . '/../model/PatientModel.php';
require_once __DIR__ . '/../model/AppointmentModel.php';

class ReceptionistModel {
    private $patientModel;
    private $appointmentModel;

    public function __construct() {
        $this->patientModel = new PatientModel();
        $this->appointmentModel = new AppointmentModel();
    }

    public function searchPatients($keyword) {
        return $this->patientModel->searchPatients($keyword);
    }

    public function schedule($date = '', $doctorId = 0, $status = '') {
        return $this->appointmentModel->all($date, $doctorId, $status);
    }
}
?>
