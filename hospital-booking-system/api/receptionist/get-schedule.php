<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AppointmentModel.php';
$model = new AppointmentModel();
$schedule = $model->all($_GET['date'] ?? date('Y-m-d'), (int)($_GET['doctor_id'] ?? 0), $_GET['status'] ?? '');
json_response(['success' => true, 'schedule' => $schedule]);
?>
