<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
require_once __DIR__ . '/../../model/ConsultationModel.php';
$controller = new DoctorController();
$doctor = $controller->currentDoctor();
$model = new ConsultationModel();
$history = $model->historyForDoctorPatient((int)$doctor['id'], (int)($_GET['patient_id'] ?? 0));
json_response(['success' => true, 'history' => $history]);
?>
