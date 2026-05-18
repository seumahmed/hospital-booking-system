<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$data = $controller->dashboardData();
$pageTitle = 'Receptionist Dashboard';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Receptionist Dashboard</h2>
<div class="row g-3 mb-4">
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Today's Appointments</div><h3><?= count($data['today']) ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Active Doctors</div><h3><?= count($data['doctors']) ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center text-info"><div class="text-muted small">Patients Waiting</div><h3><?= count($data['waiting']) ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center">
<div class="text-muted small">Quick Links</div>
<a href="<?= app_url('view/receptionist/payments.php') ?>" class="btn btn-sm btn-outline-success mt-2 d-block">Process Payment</a>
<a href="<?= app_url('view/receptionist/report.php') ?>" class="btn btn-sm btn-outline-secondary mt-1 d-block">Daily Report</a>
</div></div>
</div>

<div class="card p-3 mb-4">
<h5>Waiting Room Queue &mdash; Grouped by Doctor</h5>
<?php if ($data['waiting_grouped']): ?>
<?php foreach ($data['waiting_grouped'] as $doctorName => $patients): ?>
<div class="mb-3">
<h6 class="text-primary fw-bold border-bottom pb-1">Dr. <?= e($doctorName) ?> <span class="badge bg-info ms-2"><?= count($patients) ?> waiting</span></h6>
<table class="table table-sm align-middle mb-0">
<thead><tr><th>#</th><th>Time</th><th>Patient</th><th>Phone</th></tr></thead>
<tbody>
<?php foreach ($patients as $i => $a): ?>
<tr>
<td><?= $i + 1 ?></td>
<td><?= e(substr($a['appointment_time'],0,5)) ?></td>
<td><?= e($a['patient_name']) ?></td>
<td><?= e($a['patient_phone']) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endforeach; ?>
<?php else: ?>
<p class="text-muted">No patients currently waiting.</p>
<?php endif; ?>
</div>

<div class="card p-3">
<div class="d-flex justify-content-between align-items-center mb-3">
<h5 class="mb-0">Full Daily Schedule &mdash; Grouped by Doctor</h5>
<span class="text-muted small"><?= e(date('l, d M Y')) ?></span>
</div>
<?php if ($data['today_grouped']): ?>
<?php foreach ($data['today_grouped'] as $doctorName => $appts): ?>
<div class="mb-4">
<h6 class="text-secondary fw-bold border-bottom pb-1">Dr. <?= e($doctorName) ?> <span class="badge bg-secondary ms-2"><?= count($appts) ?> appointment(s)</span></h6>
<table class="table table-sm align-middle">
<thead><tr><th>Time</th><th>Patient</th><th>Phone</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($appts as $a): ?>
<tr>
<td><?= e(substr($a['appointment_time'],0,5)) ?></td>
<td><?= e($a['patient_name']) ?></td>
<td><?= e($a['patient_phone']) ?></td>
<td><span class="badge bg-<?= match($a['status']) { 'completed'=>'success','cancelled'=>'danger','checked_in'=>'info','confirmed'=>'primary','no_show'=>'warning', default=>'secondary' } ?>"><?= e($a['status']) ?></span></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
<?php endforeach; ?>
<?php else: ?>
<p class="text-muted text-center py-3">No appointments today.</p>
<?php endif; ?>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
