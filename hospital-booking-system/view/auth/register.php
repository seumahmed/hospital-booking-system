<?php require_once __DIR__ . '/../../includes/functions.php'; ?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Patient Registration</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5">
    <div class="card p-4 mx-auto" style="max-width: 850px;">
        <h3>Patient Registration</h3>
        <?php if (!empty($error)): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <?php if (!empty($success)): ?><div class="alert alert-success"><?= e($success) ?></div><?php endif; ?>
        <form method="post" action="<?= app_url('register.php') ?>" class="row g-3">
            <div class="col-md-6"><label class="form-label">Full Name</label><input class="form-control" name="name" required></div>
            <div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email" required></div>
            <div class="col-md-6"><label class="form-label">Password</label><input class="form-control" type="password" name="password" required></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="phone"></div>
            <div class="col-md-4"><label class="form-label">Date of Birth</label><input class="form-control" type="date" name="date_of_birth"></div>
            <div class="col-md-4"><label class="form-label">Blood Group</label><input class="form-control" name="blood_group"></div>
            <div class="col-md-4"><label class="form-label">Gender</label><select class="form-select" name="gender"><option>Male</option><option>Female</option><option>Other</option></select></div>
            <div class="col-md-12"><label class="form-label">Address</label><input class="form-control" name="address"></div>
            <div class="col-md-6"><label class="form-label">Emergency Contact Name</label><input class="form-control" name="emergency_contact_name"></div>
            <div class="col-md-6"><label class="form-label">Emergency Contact Phone</label><input class="form-control" name="emergency_contact_phone"></div>
            <div class="col-md-12"><label class="form-label">Medical History Notes</label><textarea class="form-control" name="medical_history_notes"></textarea></div>
            <div class="col-md-12"><button class="btn btn-primary">Register</button> <a class="btn btn-link" href="<?= app_url('login.php') ?>">Back to login</a></div>
        </form>
    </div>
</div>
</body>
</html>
