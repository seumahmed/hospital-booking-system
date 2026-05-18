<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../controller/PatientController.php';
$controller = new PatientController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $message = $controller->saveReview($_POST); }
$data = $controller->historyData();
$pageTitle = 'Patient History';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Consultation History & Reviews</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<div class="card p-3 mb-4"><h5>Consultation Notes</h5><?php foreach ($data['notes'] as $n): ?><div class="border-bottom py-3"><strong><?= e($n['appointment_date']) ?> with <?= e($n['doctor_name']) ?></strong><br><b>Symptoms:</b> <?= e($n['symptoms']) ?><br><b>Diagnosis:</b> <?= e($n['diagnosis']) ?><br><b>Prescription:</b> <?= e($n['prescription']) ?><br><b>Follow-up:</b> <?= e($n['follow_up_date']) ?></div><?php endforeach; ?></div>
<div class="card p-3"><h5>Rate a Completed Appointment</h5><form method="post" class="row g-3"><div class="col-md-5"><select class="form-select" name="appointment_id" required><?php foreach ($data['past'] as $a): if ($a['status'] === 'completed'): ?><option value="<?= e($a['id']) ?>"><?= e($a['appointment_date']) ?> — <?= e($a['doctor_name']) ?></option><?php endif; endforeach; ?></select></div><div class="col-md-2"><select class="form-select" name="rating"><option>5</option><option>4</option><option>3</option><option>2</option><option>1</option></select></div><div class="col-md-5"><input class="form-control" name="review_text" placeholder="Write review"></div><div class="col-md-12"><button class="btn btn-primary">Submit Review</button></div></form></div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
