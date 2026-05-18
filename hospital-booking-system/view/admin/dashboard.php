<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('admin');
require_once __DIR__ . '/../../controller/AdminController.php';
$controller = new AdminController();
$data = $controller->dashboardData();
$pageTitle = 'Admin Dashboard';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Admin Dashboard</h2>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card p-3"><div>Today's Appointments</div><h3><?= e($data['stats']['today_appointments']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div>Registered Patients</div><h3><?= e($data['stats']['patients']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div>Active Doctors</div><h3><?= e($data['stats']['doctors']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div>Pending Bills</div><h3><?= e($data['stats']['pending_bills']) ?></h3></div></div>
</div>
<div class="card p-3"><h5>Today's Platform Appointments</h5><table class="table"><thead><tr><th>Time</th><th>Doctor</th><th>Patient</th><th>Status</th></tr></thead><tbody><?php foreach ($data['appointments'] as $a): ?><tr><td><?= e(substr($a['appointment_time'],0,5)) ?></td><td><?= e($a['doctor_name']) ?></td><td><?= e($a['patient_name']) ?></td><td><?= e($a['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
