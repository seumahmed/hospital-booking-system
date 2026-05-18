<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../controller/PatientController.php';
require_once __DIR__ . '/../../model/AppointmentModel.php';
$data = request_data();
$controller = new PatientController();
$patient = $controller->currentPatient();
$model = new AppointmentModel();
$appointment = $model->find((int)($data['appointment_id'] ?? 0));
if (!$appointment || (int)$appointment['patient_id'] !== (int)$patient['id']) {
    json_response(['success' => false, 'message' => 'Appointment not found.'], 404);
}
$ok = $model->updateStatus((int)$appointment['id'], 'cancelled');
json_response(['success' => $ok, 'message' => $ok ? 'Appointment cancelled.' : 'Cancellation failed.']);
?>
