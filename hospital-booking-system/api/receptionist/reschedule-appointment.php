<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AppointmentModel.php';
$data = request_data();
$id = (int)($data['appointment_id'] ?? 0);
$date = trim($data['new_date'] ?? '');
$time = trim($data['new_time'] ?? '');
$reason = trim($data['reason'] ?? '');
if ($id <= 0 || $date === '' || $time === '' || $reason === '') {
    json_response(['success' => false, 'message' => 'All fields are required.'], 400);
}
$model = new AppointmentModel();
$ok = $model->reschedule($id, $date, $time, $reason);
json_response(['success' => $ok, 'message' => $ok ? 'Appointment rescheduled.' : 'Reschedule failed.']);
?>
