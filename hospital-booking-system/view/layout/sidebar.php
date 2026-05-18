<?php $role = current_user_role(); ?>
<aside class="col-md-3 col-lg-2 sidebar p-3">
    <div class="list-group shadow-sm">
        <?php if ($role === 'doctor'): ?>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/doctor/dashboard.php') ?>">Dashboard</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/doctor/profile.php') ?>">Profile</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/doctor/availability.php') ?>">Availability</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/doctor/appointments.php') ?>">Appointments</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/doctor/consultation.php') ?>">Consultation</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/doctor/reports.php') ?>">Reports & Reviews</a>
        <?php elseif ($role === 'patient'): ?>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/patient/dashboard.php') ?>">Dashboard</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/patient/profile.php') ?>">Profile</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/patient/book-appointment.php') ?>">Book Appointment</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/patient/appointments.php') ?>">Appointments & Bills</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/patient/history.php') ?>">History & Reviews</a>
        <?php elseif ($role === 'receptionist'): ?>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/dashboard.php') ?>">Dashboard</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/appointments.php') ?>">Appointments</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/patients.php') ?>">Patients</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/schedule.php') ?>">Doctor Schedule</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/payments.php') ?>">Payments</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/report.php') ?>">Daily Report</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/receptionist/profile.php') ?>">My Profile</a>
        <?php elseif ($role === 'admin'): ?>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/admin/dashboard.php') ?>">Dashboard</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/admin/doctors.php') ?>">Doctors & Specializations</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/admin/users.php') ?>">Users</a>
            <a class="list-group-item list-group-item-action" href="<?= app_url('view/admin/reports.php') ?>">Reports</a>
        <?php endif; ?>
    </div>
</aside>
<main class="col-md-9 col-lg-10 p-4">
