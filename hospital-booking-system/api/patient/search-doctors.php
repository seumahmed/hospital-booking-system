<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../model/DoctorModel.php';
$model = new DoctorModel();
$doctors = $model->searchApproved($_GET['q'] ?? '', (int)($_GET['specialization_id'] ?? 0), (float)($_GET['min_fee'] ?? 0), (float)($_GET['max_fee'] ?? 0));
json_response(['success' => true, 'doctors' => $doctors]);
?>
