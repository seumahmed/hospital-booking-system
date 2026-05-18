<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../controller/PatientController.php';
$controller = new PatientController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $message = $controller->updateProfile($_POST); }
$data = $controller->profileData();
$p = $data['patient'];
$pageTitle = 'Patient Profile';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">My Profile</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<form method="post" enctype="multipart/form-data" class="form-section row g-3">
    <div class="col-md-6"><label class="form-label">Name</label><input class="form-control" name="name" value="<?= e($p['name']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone" value="<?= e($p['phone']) ?>"></div>
    <div class="col-md-4"><label class="form-label">DOB</label><input class="form-control" type="date" name="date_of_birth" value="<?= e($p['date_of_birth']) ?>"></div>
    <div class="col-md-4"><label class="form-label">Blood Group</label><input class="form-control" name="blood_group" value="<?= e($p['blood_group']) ?>"></div>
    <div class="col-md-4"><label class="form-label">Gender</label><input class="form-control" name="gender" value="<?= e($p['gender']) ?>"></div>
    <div class="col-md-12"><label class="form-label">Address</label><input class="form-control" name="address" value="<?= e($p['address']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Emergency Name</label><input class="form-control" name="emergency_contact_name" value="<?= e($p['emergency_contact_name']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Emergency Phone</label><input class="form-control" name="emergency_contact_phone" value="<?= e($p['emergency_contact_phone']) ?>"></div>
    <div class="col-md-12"><label class="form-label">Medical History Notes</label><textarea class="form-control" name="medical_history_notes"><?= e($p['medical_history_notes']) ?></textarea></div>
    <div class="col-md-6"><label class="form-label">Change Password</label><input class="form-control" type="password" name="new_password"></div>
    <div class="col-md-6"><label class="form-label">Profile Picture</label><input class="form-control" type="file" name="profile_pic"></div>
    <div class="col-md-12"><button class="btn btn-primary">Save Profile</button></div>
</form>
<?php include __DIR__ . '/../layout/footer.php'; ?>
