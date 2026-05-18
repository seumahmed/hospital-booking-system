<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
$controller = new DoctorController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $message = $controller->updateProfile($_POST); }
$data = $controller->profileData();
$doctor = $data['doctor'];
$pageTitle = 'Doctor Profile';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Professional Profile</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form-section row g-3">
    <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($doctor['name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($doctor['phone']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Specialization</label><select class="form-select" name="specialization_id"><?php foreach ($data['specializations'] as $sp): ?><option value="<?= e($sp['id']) ?>" <?= (int)$sp['id']===(int)$doctor['specialization_id']?'selected':'' ?>><?= e($sp['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Consultation Fee</label><input class="form-control" type="number" step="0.01" name="consultation_fee" value="<?= e($doctor['consultation_fee']) ?>"></div>
    <div class="col-md-6"><label class="form-label">License Number</label><input class="form-control" name="license_number" value="<?= e($doctor['license_number']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Experience Years</label><input class="form-control" type="number" name="experience_years" value="<?= e($doctor['experience_years']) ?>"></div>
    <div class="col-md-12"><label class="form-label">Bio</label><textarea class="form-control" name="bio" rows="4"><?= e($doctor['bio']) ?></textarea></div>
    <div class="col-md-6"><label class="form-label">Profile Photo</label><input class="form-control" type="file" name="profile_pic"></div>
    <div class="col-md-12"><button class="btn btn-primary">Update Profile</button></div>
</form>
<?php include __DIR__ . '/../layout/footer.php'; ?>
