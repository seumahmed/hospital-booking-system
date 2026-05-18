<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
$controller = new DoctorController();
$data = $controller->dashboardData();
$pageTitle = 'Doctor Dashboard';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Doctor Dashboard</h2>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card p-3"><div class="text-muted">Pending</div><h3><?= e($data['stats']['pending']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted">Checked In</div><h3><?= e($data['stats']['checked_in']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted">Completed</div><h3><?= e($data['stats']['completed']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div class="text-muted">Earnings</div><h3>৳<?= e(number_format($data['stats']['earnings'], 2)) ?></h3></div></div>
</div>
<div class="card p-3 mb-4">
    <h5>Today's Schedule</h5>
    <div class="table-responsive"><table class="table table-hover"><thead><tr><th>Time</th><th>Patient</th><th>Phone</th><th>Reason</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($data['today'] as $row): ?><tr><td><?= e(substr($row['appointment_time'],0,5)) ?></td><td><?= e($row['patient_name']) ?></td><td><?= e($row['patient_phone']) ?></td><td><?= e($row['reason']) ?></td><td><span class="badge bg-secondary"><?= e($row['status']) ?></span></td></tr><?php endforeach; ?>
    <?php if (empty($data['today'])): ?><tr><td colspan="5" class="text-muted">No appointments today.</td></tr><?php endif; ?>
    </tbody></table></div>
</div>
<div class="card p-3">
    <h5>Weekly Calendar</h5>
    <div class="table-responsive"><table class="table"><thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Status</th></tr></thead><tbody>
    <?php foreach ($data['week'] as $row): ?><tr><td><?= e($row['appointment_date']) ?></td><td><?= e(substr($row['appointment_time'],0,5)) ?></td><td><?= e($row['patient_name']) ?></td><td><?= e($row['status']) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
