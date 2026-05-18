<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('admin');
require_once __DIR__ . '/../../controller/AdminController.php';
$controller = new AdminController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'doctor') { $message = $controller->addDoctor($_POST); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'specialization') { $message = $controller->addSpecialization($_POST); }
$data = $controller->doctorsData();
$pageTitle = 'Admin Doctors';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Doctors & Specializations</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<div class="row g-4 mb-4">
<div class="col-lg-8"><form method="post" class="form-section row g-2"><input type="hidden" name="action" value="doctor"><h5>Add Doctor</h5><div class="col-md-4"><input class="form-control" name="name" placeholder="Name" required></div><div class="col-md-4"><input class="form-control" type="email" name="email" placeholder="Email" required></div><div class="col-md-4"><input class="form-control" name="password" placeholder="Password default doctor123"></div><div class="col-md-4"><input class="form-control" name="phone" placeholder="Phone"></div><div class="col-md-4"><select class="form-select" name="specialization_id"><?php foreach ($data['specializations'] as $sp): ?><option value="<?= e($sp['id']) ?>"><?= e($sp['name']) ?></option><?php endforeach; ?></select></div><div class="col-md-4"><input class="form-control" type="number" step="0.01" name="consultation_fee" placeholder="Fee"></div><div class="col-md-4"><input class="form-control" name="license_number" placeholder="License"></div><div class="col-md-4"><input class="form-control" type="number" name="experience_years" placeholder="Experience"></div><div class="col-md-12"><textarea class="form-control" name="bio" placeholder="Bio"></textarea></div><div class="col-md-12"><button class="btn btn-primary">Create Doctor</button></div></form></div>
<div class="col-lg-4"><form method="post" class="form-section"><input type="hidden" name="action" value="specialization"><h5>Add Specialization</h5><input class="form-control mb-2" name="name" placeholder="Specialization name" required><textarea class="form-control mb-2" name="description" placeholder="Description"></textarea><button class="btn btn-success">Save</button></form></div>
</div>
<div class="card p-3"><h5>Doctor Accounts</h5><table class="table align-middle"><thead><tr><th>ID</th><th>Name</th><th>Specialization</th><th>Fee</th><th>Approved</th><th>Active</th></tr></thead><tbody><?php foreach ($data['doctors'] as $d): ?><tr><td><?= e($d['id']) ?></td><td><?= e($d['name']) ?></td><td><?= e($d['specialization']) ?></td><td>৳<?= e($d['consultation_fee']) ?></td><td><?= e($d['is_approved'] ? 'Yes':'No') ?></td><td><?= e($d['is_active'] ? 'Yes':'No') ?></td></tr><?php endforeach; ?></tbody></table></div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
