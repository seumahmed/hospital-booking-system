<?php require_once __DIR__ . '/../../includes/functions.php'; ?>
<?php
$isReceptionist = current_user_role() === 'receptionist';
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle ?? 'Hospital Appointment Booking System') ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= app_url('assets/css/style.css') ?>">
</head>
<body<?= $isReceptionist ? ' class="receptionist-theme"' : '' ?>>
<nav class="navbar navbar-expand-lg navbar-dark bg-primary sticky-top<?= $isReceptionist ? ' receptionist-navbar' : '' ?>">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= app_url('index.php') ?>">Hospital Booking</a>
        <div class="d-flex text-white align-items-center gap-3">
            <?php if (isset($_SESSION['user'])): ?>
                <span><?= e($_SESSION['user']['name']) ?> (<?= e(ucfirst($_SESSION['user']['role'])) ?>)</span>
                <a class="btn btn-outline-light btn-sm" href="<?= app_url('logout.php') ?>">Logout</a>
            <?php endif; ?>
        </div>
    </div>
</nav>
<div class="container-fluid">
    <div class="row">
