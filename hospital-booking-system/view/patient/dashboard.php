<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../controller/PatientController.php';
$controller = new PatientController();
$data = $controller->dashboardData();
$pageTitle = 'Patient Dashboard';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Patient Dashboard</h2>
<div class="row g-3 mb-4">
    <div class="col-md-4"><div class="card p-3"><div class="text-muted">Upcoming Appointments</div><h3><?= count($data['upcoming']) ?></h3></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="text-muted">Approved Doctors</div><h3><?= count($data['doctors']) ?></h3></div></div>
    <div class="col-md-4"><div class="card p-3"><div class="text-muted">Blood Group</div><h3><?= e($data['patient']['blood_group']) ?></h3></div></div>
</div>
<div class="card p-3 mb-4"><h5>Upcoming Appointments</h5><table class="table"><thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Status</th></tr></thead><tbody><?php foreach ($data['upcoming'] as $a): ?><tr><td><?= e($a['appointment_date']) ?></td><td><?= e(substr($a['appointment_time'],0,5)) ?></td><td><?= e($a['doctor_name']) ?></td><td><?= e($a['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card p-3"><h5>Doctors</h5><div class="row g-3"><?php foreach ($data['doctors'] as $d): ?><div class="col-md-6 col-xl-4"><div class="border rounded p-3 h-100"><h6><?= e($d['name']) ?></h6><div><?= e($d['specialization']) ?></div><div>Fee: ৳<?= e($d['consultation_fee']) ?></div><div>Rating: <?= e(number_format($d['avg_rating'],1)) ?>/5</div><a class="btn btn-sm btn-primary mt-2" href="<?= app_url('view/patient/book-appointment.php?doctor_id=' . $d['id']) ?>">Book</a></div></div><?php endforeach; ?></div></div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
