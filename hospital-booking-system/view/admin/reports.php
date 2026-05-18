<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('admin');
require_once __DIR__ . '/../../controller/AdminController.php';
$controller = new AdminController();
$data = $controller->reportsData();
$pageTitle = 'Admin Reports';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Reports</h2>
<button id="loadReports" class="btn btn-primary mb-3">Reload Reports via AJAX</button>
<div id="reportBox">
<div class="card p-3 mb-4"><h5>Appointment Volume</h5><table class="table"><thead><tr><th>Doctor</th><th>Specialization</th><th>Total</th><th>Completed</th><th>Cancelled</th><th>No-show</th></tr></thead><tbody><?php foreach($data['volume'] as $v): ?><tr><td><?= e($v['doctor_name']) ?></td><td><?= e($v['specialization']) ?></td><td><?= e($v['total']) ?></td><td><?= e($v['completed']) ?></td><td><?= e($v['cancelled']) ?></td><td><?= e($v['no_show']) ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card p-3"><h5>Revenue</h5><table class="table"><thead><tr><th>Date</th><th>Doctor</th><th>Specialization</th><th>Revenue</th></tr></thead><tbody><?php foreach($data['revenue'] as $r): ?><tr><td><?= e($r['appointment_date']) ?></td><td><?= e($r['doctor_name']) ?></td><td><?= e($r['specialization']) ?></td><td>৳<?= e(number_format($r['revenue'],2)) ?></td></tr><?php endforeach; ?></tbody></table></div>
</div>
<script>
document.getElementById('loadReports').addEventListener('click', async () => {
    const result = await fetch('<?= app_url('api/admin/get-reports.php') ?>');
    const data = await result.json();
    document.getElementById('reportBox').innerHTML = `<div class="card p-3"><h5>Live Appointment Volume</h5><table class="table"><thead><tr><th>Doctor</th><th>Specialization</th><th>Total</th></tr></thead><tbody>${data.volume.map(v => `<tr><td>${v.doctor_name}</td><td>${v.specialization || ''}</td><td>${v.total}</td></tr>`).join('')}</tbody></table></div>`;
});
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
