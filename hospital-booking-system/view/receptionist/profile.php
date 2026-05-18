<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$message = '';
$msgType = 'info';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'update_profile') {
        $result = $controller->updateProfile($_POST);
        if (strpos($result, 'success:') === 0) {
            $message = substr($result, 8);
            $msgType = 'success';
        } else {
            $message = $result;
            $msgType = 'danger';
        }
    } elseif ($action === 'change_password') {
        $result = $controller->changePassword($_POST);
        if (strpos($result, 'success:') === 0) {
            $message = substr($result, 8);
            $msgType = 'success';
        } else {
            $message = $result;
            $msgType = 'danger';
        }
    }
}
$user = $controller->profileData();
$pageTitle = 'My Profile';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">My Profile</h2>
<?php if ($message): ?><div class="alert alert-<?= e($msgType) ?>"><?= e($message) ?></div><?php endif; ?>
<div class="row g-4">
<div class="col-lg-6">
<div class="card p-4">
<h5 class="mb-3">Update Profile</h5>
<form method="post" enctype="multipart/form-data" id="profileForm">
<input type="hidden" name="action" value="update_profile">
<div class="mb-3">
<label class="form-label">Full Name <span class="text-danger">*</span></label>
<input class="form-control" type="text" name="name" id="profileName" value="<?= e($user['name'] ?? '') ?>" required>
<div class="invalid-feedback">Name is required.</div>
</div>
<div class="mb-3">
<label class="form-label">Phone</label>
<input class="form-control" type="tel" name="phone" id="profilePhone" value="<?= e($user['phone'] ?? '') ?>">
<div class="invalid-feedback">Phone must be exactly 11 digits.</div>
</div>
<div class="mb-3">
<label class="form-label">Profile Picture</label>
<input class="form-control" type="file" name="profile_pic" accept="image/*">
<small class="text-muted">JPG, PNG, WEBP — max 2 MB</small>
</div>
<button type="submit" class="btn btn-primary">Save Changes</button>
</form>
</div>
</div>
<div class="col-lg-6">
<div class="card p-4">
<h5 class="mb-3">Change Password</h5>
<form method="post" id="passwordForm">
<input type="hidden" name="action" value="change_password">
<div class="mb-3">
<label class="form-label">Current Password <span class="text-danger">*</span></label>
<input class="form-control" type="password" name="current_password" id="currentPwd" required>
<div class="invalid-feedback">Current password is required.</div>
</div>
<div class="mb-3">
<label class="form-label">New Password <span class="text-danger">*</span></label>
<input class="form-control" type="password" name="new_password" id="newPwd" required minlength="6">
<div class="invalid-feedback">Minimum 6 characters.</div>
</div>
<div class="mb-3">
<label class="form-label">Confirm Password <span class="text-danger">*</span></label>
<input class="form-control" type="password" name="confirm_password" id="confirmPwd" required>
<div class="invalid-feedback" id="confirmPwdError">Passwords must match.</div>
</div>
<button type="submit" class="btn btn-warning">Change Password</button>
</form>
</div>
</div>
</div>
<script>
(function () {
    document.getElementById('profileForm').addEventListener('submit', function (e) {
        let valid = true;
        const name = document.getElementById('profileName');
        const phone = document.getElementById('profilePhone');
        name.classList.remove('is-invalid');
        phone.classList.remove('is-invalid');
        if (!name.value.trim()) { name.classList.add('is-invalid'); valid = false; }
        if (phone.value.trim() && !/^\d{11}$/.test(phone.value.trim())) { phone.classList.add('is-invalid'); valid = false; }
        if (!valid) e.preventDefault();
    });
    document.getElementById('passwordForm').addEventListener('submit', function (e) {
        let valid = true;
        const cur = document.getElementById('currentPwd');
        const np = document.getElementById('newPwd');
        const cp = document.getElementById('confirmPwd');
        const cpErr = document.getElementById('confirmPwdError');
        cur.classList.remove('is-invalid');
        np.classList.remove('is-invalid');
        cp.classList.remove('is-invalid');
        if (!cur.value) { cur.classList.add('is-invalid'); valid = false; }
        if (np.value.length < 6) { np.classList.add('is-invalid'); valid = false; }
        if (np.value !== cp.value) { cp.classList.add('is-invalid'); cpErr.textContent = 'Passwords must match.'; valid = false; }
        if (!valid) e.preventDefault();
    });
})();
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
