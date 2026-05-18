<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AppointmentModel.php';
$data = request_data();
$id = (int)($data['appointment_id'] ?? 0);
$reason = trim($data['reason'] ?? '');
if ($id <= 0 || $reason === '') {
    json_response(['success' => false, 'message' => 'Appointment ID and reason are required.'], 400);
}
$model = new AppointmentModel();
$model->updateStatus($id, 'cancelled');
$model->addCancelReason($id, $reason);
json_response(['success' => true, 'message' => 'Appointment cancelled.']);
?>
