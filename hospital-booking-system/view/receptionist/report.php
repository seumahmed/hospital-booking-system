<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$data = $controller->reportData();
$pageTitle = 'Daily Summary Report';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
$s = $data['summary'];
?>
<h2 class="mb-4">Daily Appointment Summary Report</h2>
<form class="row g-2 mb-4 no-print" method="get">
<div class="col-md-4">
<input class="form-control" type="date" name="date" id="reportDate" value="<?= e($data['date']) ?>" required>
<div class="invalid-feedback">Select a date.</div>
</div>
<div class="col-md-3"><button class="btn btn-primary" type="submit">Generate Report</button></div>
<div class="col-md-3"><button class="btn btn-outline-secondary" type="button" onclick="window.print()">Print Report</button></div>
</form>

<div class="row g-3 mb-4">
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Total Appointments</div><h3><?= (int)$s['total'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Checked In</div><h3 class="text-info"><?= (int)$s['checked_in'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Completed</div><h3 class="text-success"><?= (int)$s['completed'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Cancelled</div><h3 class="text-danger"><?= (int)$s['cancelled'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">No Show</div><h3 class="text-warning"><?= (int)$s['no_show'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Pending</div><h3 class="text-secondary"><?= (int)$s['pending'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center"><div class="text-muted small">Confirmed</div><h3 class="text-primary"><?= (int)$s['confirmed'] ?></h3></div></div>
<div class="col-md-3"><div class="card p-3 text-center border-success"><div class="text-muted small">Revenue Collected</div><h3 class="text-success">BDT <?= number_format((float)$s['revenue'], 2) ?></h3></div></div>
</div>

<div class="card p-3">
<h5>Appointment Details — <?= e($data['date']) ?></h5>
<table class="table table-striped table-sm">
<thead><tr><th>#</th><th>Time</th><th>Doctor</th><th>Patient</th><th>Phone</th><th>Status</th><th>Booked By</th></tr></thead>
<tbody>
<?php foreach ($data['appointments'] as $i => $a): ?>
<tr>
<td><?= $i + 1 ?></td>
<td><?= e(substr($a['appointment_time'],0,5)) ?></td>
<td><?= e($a['doctor_name']) ?></td>
<td><?= e($a['patient_name']) ?></td>
<td><?= e($a['patient_phone']) ?></td>
<td><span class="badge bg-<?= match($a['status']) { 'completed'=>'success','cancelled'=>'danger','checked_in'=>'info','confirmed'=>'primary','no_show'=>'warning', default=>'secondary' } ?>"><?= e($a['status']) ?></span></td>
<td><?= e($a['booked_by']) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$data['appointments']): ?><tr><td colspan="7" class="text-center text-muted">No appointments for this date.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
<script>
document.querySelector('form').addEventListener('submit', function(e) {
    var d = document.getElementById('reportDate');
    d.classList.remove('is-invalid');
    if (!d.value) { d.classList.add('is-invalid'); e.preventDefault(); }
});
</script>
<style>@media print { .no-print, aside, nav { display: none !important; } main { width: 100% !important; } }</style>
<?php include __DIR__ . '/../layout/footer.php'; ?>
