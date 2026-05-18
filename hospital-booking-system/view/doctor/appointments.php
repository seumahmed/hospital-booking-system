<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
$controller = new DoctorController();
$data = $controller->appointmentsData();
$pageTitle = 'Doctor Appointments';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Appointments</h2>
<div class="card p-3">
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Date</th><th>Time</th><th>Patient</th><th>Reason</th><th>Status</th><th>Actions</th></tr></thead><tbody>
<?php foreach ($data['appointments'] as $row): ?>
<tr id="appt-<?= e($row['id']) ?>"><td><?= e($row['appointment_date']) ?></td><td><?= e(substr($row['appointment_time'],0,5)) ?></td><td><?= e($row['patient_name']) ?></td><td><?= e($row['reason']) ?></td><td class="status-cell"><span class="badge bg-secondary"><?= e($row['status']) ?></span></td><td>
    <button class="btn btn-sm btn-success status-btn" data-id="<?= e($row['id']) ?>" data-status="confirmed">Confirm</button>
    <button class="btn btn-sm btn-info status-btn" data-id="<?= e($row['id']) ?>" data-status="checked_in">Check In</button>
    <button class="btn btn-sm btn-primary status-btn" data-id="<?= e($row['id']) ?>" data-status="completed">Complete</button>
    <button class="btn btn-sm btn-dark status-btn" data-id="<?= e($row['id']) ?>" data-status="no_show">No Show</button>
    <button class="btn btn-sm btn-danger status-btn" data-id="<?= e($row['id']) ?>" data-status="rejected">Reject</button>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
</div>
<script>
document.querySelectorAll('.status-btn').forEach(btn => btn.addEventListener('click', async () => {
    const result = await postJSON('<?= app_url('api/doctor/update-status.php') ?>', {appointment_id: btn.dataset.id, status: btn.dataset.status});
    alert(result.message);
    if (result.success) location.reload();
}));
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
