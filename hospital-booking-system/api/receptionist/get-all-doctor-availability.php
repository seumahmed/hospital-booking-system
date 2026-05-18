<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AvailabilityModel.php';
$model = new AvailabilityModel();
$date = $_GET['date'] ?? date('Y-m-d');
$doctors = $model->getAllDoctorsAvailability($date);
json_response(['success' => true, 'date' => $date, 'doctors' => $doctors]);
?>
