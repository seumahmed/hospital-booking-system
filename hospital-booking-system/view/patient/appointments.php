<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../controller/PatientController.php';
$controller = new PatientController();
$data = $controller->appointmentsData();
$pageTitle = 'Patient Appointments';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">My Appointments & Billing</h2>
<div class="card p-3 mb-4"><h5>Upcoming Appointments</h5><table class="table align-middle"><thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Status</th><th>Action</th></tr></thead><tbody><?php foreach ($data['upcoming'] as $a): ?><tr><td><?= e($a['appointment_date']) ?></td><td><?= e(substr($a['appointment_time'],0,5)) ?></td><td><?= e($a['doctor_name']) ?></td><td><?= e($a['status']) ?></td><td><button class="btn btn-sm btn-outline-danger cancel-btn" data-id="<?= e($a['id']) ?>">Cancel</button></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card p-3 mb-4"><h5>Past Appointments</h5><table class="table"><thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Status</th></tr></thead><tbody><?php foreach ($data['past'] as $a): ?><tr><td><?= e($a['appointment_date']) ?></td><td><?= e(substr($a['appointment_time'],0,5)) ?></td><td><?= e($a['doctor_name']) ?></td><td><?= e($a['status']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card p-3"><h5>Billing History</h5><table class="table"><thead><tr><th>Date</th><th>Doctor</th><th>Amount</th><th>Status</th><th>Method</th></tr></thead><tbody><?php foreach ($data['billing'] as $b): ?><tr><td><?= e($b['appointment_date']) ?></td><td><?= e($b['doctor_name']) ?></td><td>৳<?= e(number_format($b['amount'],2)) ?></td><td><?= e($b['payment_status']) ?></td><td><?= e($b['payment_method']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<script>
document.querySelectorAll('.cancel-btn').forEach(btn => btn.addEventListener('click', async () => {
    if(!confirm('Cancel this appointment?')) return;
    const result = await postJSON('<?= app_url('api/patient/cancel-appointment.php') ?>', {appointment_id: btn.dataset.id});
    alert(result.message);
    if(result.success) location.reload();
}));
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
