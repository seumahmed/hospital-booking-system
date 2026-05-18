<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$patientId = (int)($_GET['patient_id'] ?? 0);
if ($patientId <= 0) {
    json_response(['success' => false, 'message' => 'Invalid patient ID.'], 400);
}
$data = $controller->patientProfileData($patientId);
if (!$data) {
    json_response(['success' => false, 'message' => 'Patient not found.'], 404);
}
json_response(['success' => true, 'data' => $data]);
?>
