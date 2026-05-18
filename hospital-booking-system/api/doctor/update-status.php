<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
require_once __DIR__ . '/../../model/AppointmentModel.php';
$data = request_data();
$controller = new DoctorController();
$doctor = $controller->currentDoctor();
$model = new AppointmentModel();
$ok = $model->updateStatusForDoctor((int)($data['appointment_id'] ?? 0), (int)$doctor['id'], $data['status'] ?? '');
json_response(['success' => $ok, 'message' => $ok ? 'Appointment status updated.' : 'Status update failed.']);
?>
