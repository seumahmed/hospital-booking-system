<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/PatientModel.php';
$model = new PatientModel();
$patients = $model->searchPatients($_GET['q'] ?? '');
json_response(['success' => true, 'patients' => $patients]);
?>
