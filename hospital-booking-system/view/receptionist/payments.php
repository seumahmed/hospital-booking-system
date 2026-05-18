<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$message = '';
$msgType = 'info';
$payData = null;
$appointmentId = (int)($_GET['appointment_id'] ?? 0);
$receiptBillingId = (int)($_GET['receipt'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = $controller->processPayment($_POST);
    if (strpos($result, 'success:') === 0) {
        $message = substr($result, 8);
        $msgType = 'success';
        $appointmentId = (int)($_POST['appointment_id'] ?? 0);
    } else {
        $message = $result;
        $msgType = 'danger';
    }
}

// Bill loading is now handled entirely in controller
if ($appointmentId > 0) {
    $payData = $controller->paymentData($appointmentId);
}

// Receipt view
if ($receiptBillingId > 0) {
    require_once __DIR__ . '/../../model/AppointmentModel.php';
    $am = new AppointmentModel();
    $bill = null;
    $apptForReceipt = null;
    $allAppts = $am->all('', 0, 'completed');
    foreach ($allAppts as $a) {
        $b = $am->getBillForAppointment($a['id']);
        if ($b && (int)$b['id'] === $receiptBillingId) { $bill = $b; $apptForReceipt = $a; break; }
    }
    if ($bill && $bill['payment_status'] === 'paid') {
?><!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Payment Receipt</title>
<style>body{font-family:Arial,sans-serif;max-width:600px;margin:40px auto;padding:20px;}h2{text-align:center;}table{width:100%;border-collapse:collapse;}td{padding:8px;border:1px solid #ccc;}@media print{.no-print{display:none;}}</style>
</head><body>
<h2>Payment Receipt</h2>
<p style="text-align:center">Hospital Appointment Booking System</p>
<hr>
<table>
<tr><td><strong>Receipt #</strong></td><td><?= e($bill['id']) ?></td></tr>
<tr><td><strong>Patient</strong></td><td><?= e($apptForReceipt['patient_name']) ?></td></tr>
<tr><td><strong>Doctor</strong></td><td><?= e($apptForReceipt['doctor_name']) ?></td></tr>
<tr><td><strong>Appointment Date</strong></td><td><?= e($apptForReceipt['appointment_date']) ?></td></tr>
<tr><td><strong>Appointment Time</strong></td><td><?= e(substr($apptForReceipt['appointment_time'],0,5)) ?></td></tr>
<tr><td><strong>Amount</strong></td><td>BDT <?= e(number_format($bill['amount'],2)) ?></td></tr>
<tr><td><strong>Payment Method</strong></td><td><?= e(strtoupper($bill['payment_method'])) ?></td></tr>
<tr><td><strong>Payment Status</strong></td><td>PAID</td></tr>
<tr><td><strong>Paid At</strong></td><td><?= e($bill['paid_at']) ?></td></tr>
</table>
<br>
<p style="text-align:center"><em>Thank you for your payment.</em></p>
<div class="no-print" style="text-align:center;margin-top:20px;">
<button onclick="window.print()" style="padding:8px 20px;font-size:16px;">Print Receipt</button>
<a href="<?= app_url('view/receptionist/payments.php') ?>" style="margin-left:10px;">Back to Payments</a>
</div>
</body></html>
<?php
        exit;
    }
}

require_once __DIR__ . '/../../model/AppointmentModel.php';
$am = new AppointmentModel();
$completedAppts = $am->all('', 0, 'completed');

$pageTitle = 'Process Payments';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Process Payments</h2>
<?php if ($message): ?><div class="alert alert-<?= e($msgType) ?>"><?= e($message) ?></div><?php endif; ?>

<div class="card p-3 mb-4">
<h5>Find Completed Appointment</h5>
<form method="get" id="findForm" class="row g-2">
<div class="col-md-6">
<input class="form-control" type="number" name="appointment_id" id="apptIdInput" placeholder="Enter Appointment ID" value="<?= e($appointmentId ?: '') ?>" min="1" required>
<div class="invalid-feedback">Please enter a valid appointment ID.</div>
</div>
<div class="col-md-3"><button type="submit" class="btn btn-primary">Load Bill</button></div>
</form>
<div class="mt-3">
<label class="form-label text-muted">Or select from completed appointments:</label>
<div style="max-height:220px;overflow-y:auto;">
<table class="table table-sm table-hover">
<thead><tr><th>ID</th><th>Date</th><th>Patient</th><th>Doctor</th><th>Fee</th><th></th></tr></thead>
<tbody>
<?php foreach ($completedAppts as $ca):
    $cb = $am->getBillForAppointment($ca['id']);
    $isPaid = $cb && $cb['payment_status'] === 'paid';
    $fee = $ca['consultation_fee'] ?? $ca['fee'] ?? 0;
?>
<tr class="<?= $isPaid ? 'table-success' : '' ?>">
<td><?= e($ca['id']) ?></td>
<td><?= e($ca['appointment_date']) ?></td>
<td><?= e($ca['patient_name']) ?></td>
<td><?= e($ca['doctor_name']) ?></td>
<td>BDT <?= e(number_format($fee,2)) ?></td>
<td>
<?php if ($isPaid): ?>
<span class="badge bg-success">Paid</span>
<a href="<?= app_url('view/receptionist/payments.php') ?>?receipt=<?= e($cb['id']) ?>" class="btn btn-sm btn-outline-secondary ms-1" target="_blank">Receipt</a>
<?php else: ?>
<a href="<?= app_url('view/receptionist/payments.php') ?>?appointment_id=<?= e($ca['id']) ?>" class="btn btn-sm btn-outline-primary">Process</a>
<?php endif; ?>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</div>

<?php if ($payData && $payData['appointment']): ?>
<?php $appt = $payData['appointment']; $bill = $payData['bill']; ?>
<div class="card p-4">
<h5>Bill Details</h5>
<table class="table">
<tr><th>Patient</th><td><?= e($appt['patient_name']) ?></td><th>Phone</th><td><?= e($appt['patient_phone']) ?></td></tr>
<tr><th>Doctor</th><td><?= e($appt['doctor_name']) ?></td><th>Date</th><td><?= e($appt['appointment_date']) ?> <?= e(substr($appt['appointment_time'],0,5)) ?></td></tr>
<tr><th>Amount</th><td>BDT <?= e(number_format($appt['consultation_fee'],2)) ?></td><th>Status</th><td><?= $bill ? '<span class="badge bg-'.($bill['payment_status']==='paid'?'success':'warning text-dark').'">'.e(ucfirst($bill['payment_status'])).'</span>' : '<span class="badge bg-secondary">No Bill</span>' ?></td></tr>
</table>
<?php if ($bill && $bill['payment_status'] === 'pending'): ?>
<form method="post" id="payForm">
<input type="hidden" name="billing_id" value="<?= e($bill['id']) ?>">
<input type="hidden" name="appointment_id" value="<?= e($appt['id']) ?>">
<div class="row g-2 align-items-end">
<div class="col-md-4">
<label class="form-label">Payment Method <span class="text-danger">*</span></label>
<select class="form-select" name="payment_method" id="payMethod" required>
<option value="">Select method</option>
<option value="cash">Cash</option>
<option value="card">Card</option>
<option value="bkash">bKash</option>
<option value="nagad">Nagad</option>
<option value="rocket">Rocket</option>
</select>
<div class="invalid-feedback">Please select a payment method.</div>
</div>
<div class="col-md-3"><button type="submit" class="btn btn-success">Mark as Paid</button></div>
</div>
</form>
<?php elseif ($bill && $bill['payment_status'] === 'paid'): ?>
<div class="alert alert-success">
Payment already processed via <strong><?= e(strtoupper($bill['payment_method'])) ?></strong> on <?= e($bill['paid_at']) ?>.
<a href="<?= app_url('view/receptionist/payments.php') ?>?receipt=<?= e($bill['id']) ?>" class="btn btn-sm btn-outline-primary ms-3" target="_blank">View Receipt</a>
</div>
<?php elseif (!$bill): ?>
<div class="alert alert-warning">This appointment is not completed yet. Payments can only be processed for completed appointments.</div>
<?php endif; ?>
</div>
<?php endif; ?>

<script>
(function () {
    var findForm = document.getElementById('findForm');
    if (findForm) {
        findForm.addEventListener('submit', function (e) {
            var inp = document.getElementById('apptIdInput');
            inp.classList.remove('is-invalid');
            if (!inp.value || parseInt(inp.value) < 1) {
                inp.classList.add('is-invalid');
                e.preventDefault();
            }
        });
    }
    var payForm = document.getElementById('payForm');
    if (payForm) {
        payForm.addEventListener('submit', function (e) {
            var sel = document.getElementById('payMethod');
            sel.classList.remove('is-invalid');
            if (!sel.value) { sel.classList.add('is-invalid'); e.preventDefault(); }
        });
    }
})();
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
