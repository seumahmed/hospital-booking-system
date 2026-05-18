<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
require_once __DIR__ . '/../../model/ReviewModel.php';
$controller = new DoctorController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['review_id'])) {
    $doctor = $controller->currentDoctor();
    $reviewModel = new ReviewModel();
    $reviewModel->reply((int)$_POST['review_id'], (int)$doctor['id'], $_POST['doctor_reply'] ?? '');
    $message = 'Reply saved.';
}
$data = $controller->reportsData();
$pageTitle = 'Doctor Reports';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Reports & Reviews</h2>
<?php if ($message): ?><div class="alert alert-success"><?= e($message) ?></div><?php endif; ?>
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card p-3"><div>Completed</div><h3><?= e($data['stats']['completed']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div>Cancelled</div><h3><?= e($data['stats']['cancelled']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div>No Show</div><h3><?= e($data['stats']['no_show']) ?></h3></div></div>
    <div class="col-md-3"><div class="card p-3"><div>Total Earnings</div><h3>৳<?= e(number_format($data['stats']['earnings'],2)) ?></h3></div></div>
</div>
<div class="card p-3 mb-4"><h5>Daily Earnings</h5><table class="table"><thead><tr><th>Date</th><th>Completed</th><th>Total</th></tr></thead><tbody><?php foreach ($data['earnings'] as $row): ?><tr><td><?= e($row['appointment_date']) ?></td><td><?= e($row['completed']) ?></td><td>৳<?= e(number_format($row['total'],2)) ?></td></tr><?php endforeach; ?></tbody></table></div>
<div class="card p-3"><h5>Patient Reviews</h5><?php foreach ($data['reviews'] as $r): ?><div class="border-bottom py-3"><strong><?= e($r['patient_name']) ?></strong> — <?= e($r['rating']) ?>/5<br><?= e($r['review_text']) ?><form method="post" class="mt-2"><input type="hidden" name="review_id" value="<?= e($r['id']) ?>"><input class="form-control mb-2" name="doctor_reply" value="<?= e($r['doctor_reply']) ?>" placeholder="Reply"><button class="btn btn-sm btn-outline-primary">Save Reply</button></form></div><?php endforeach; ?></div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
