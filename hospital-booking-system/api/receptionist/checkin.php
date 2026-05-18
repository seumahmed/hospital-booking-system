<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AppointmentModel.php';
$data = request_data();
$model = new AppointmentModel();
$ok = $model->updateStatus((int)($data['appointment_id'] ?? 0), 'checked_in');
json_response(['success' => $ok, 'message' => $ok ? 'Patient checked in manually.' : 'Manual check-in failed.']);
?>
