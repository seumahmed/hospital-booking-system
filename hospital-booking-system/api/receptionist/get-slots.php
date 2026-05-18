<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AvailabilityModel.php';
$model = new AvailabilityModel();
$slots = $model->getSlots((int)($_GET['doctor_id'] ?? 0), $_GET['date'] ?? date('Y-m-d'));
json_response(['success' => true, 'slots' => $slots]);
?>
