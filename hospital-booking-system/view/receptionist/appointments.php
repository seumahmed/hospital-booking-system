<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$data = $controller->appointmentsData();
$pageTitle = 'Manage Appointments';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Manage Appointments</h2>

<form class="row g-2 mb-3" method="get" id="filterForm">
<div class="col-md-2">
<input class="form-control" type="date" name="date" value="<?= e($data['date']) ?>">
</div>
<div class="col-md-3">
<select name="doctor_id" class="form-select">
<option value="0">All Doctors</option>
<?php foreach ($data['doctors'] as $d): ?>
<option value="<?= e($d['id']) ?>" <?= $data['doctor_id'] == $d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-2">
<select name="status" class="form-select">
<option value="">All Status</option>
<?php foreach (['pending','confirmed','checked_in','completed','cancelled','no_show'] as $s): ?>
<option value="<?= e($s) ?>" <?= $data['status'] === $s ? 'selected' : '' ?>><?= e($s) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-2">
<select name="view" class="form-select" id="viewToggle">
<option value="list" <?= $data['view'] === 'list' ? 'selected' : '' ?>>List View</option>
<option value="grouped" <?= $data['view'] === 'grouped' ? 'selected' : '' ?>>Grouped by Doctor</option>
</select>
</div>
<div class="col-md-1">
<button class="btn btn-primary w-100">Filter</button>
</div>
<div class="col-md-2">
<select class="form-select" id="sortOrder">
<option value="asc">Time: Earliest First</option>
<option value="desc">Time: Latest First</option>
</select>
</div>
</form>

<div id="appointmentsContainer">
<?php if ($data['view'] === 'grouped' && $data['doctor_id'] === 0): ?>
<?php if ($data['appointments_grouped']): ?>
<?php foreach ($data['appointments_grouped'] as $doctorName => $appts): ?>
<div class="card mb-3 doctor-group" data-doctor="<?= e($doctorName) ?>">
<div class="card-header d-flex justify-content-between align-items-center py-2">
<strong>Dr. <?= e($doctorName) ?></strong>
<span class="badge bg-secondary"><?= count($appts) ?> appointment(s)</span>
</div>
<div class="card-body p-0">
<table class="table align-middle table-hover mb-0 sortable-table">
<thead><tr><th>ID</th><th class="sortable-time" style="cursor:pointer;">Time &#8597;</th><th>Patient</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($appts as $a): ?>
<tr data-time="<?= e($a['appointment_time']) ?>">
<td><?= e($a['id']) ?></td>
<td><?= e(substr($a['appointment_time'],0,5)) ?></td>
<td><?= e($a['patient_name']) ?></td>
<td><?= e($a['patient_phone']) ?></td>
<td><span class="badge bg-<?= match($a['status']) { 'completed'=>'success','cancelled'=>'danger','checked_in'=>'info','confirmed'=>'primary','no_show'=>'warning', default=>'secondary' } ?>"><?= e($a['status']) ?></span></td>
<td><?= renderApptActions($a) ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
<?php endforeach; ?>
<?php else: ?>
<div class="card p-3"><p class="text-muted text-center">No appointments found.</p></div>
<?php endif; ?>
<?php else: ?>
<div class="card p-3">
<table class="table align-middle table-hover" id="mainTable">
<thead><tr><th>ID</th><th class="sortable-time" style="cursor:pointer;">Date &amp; Time &#8597;</th><th>Doctor</th><th>Patient</th><th>Phone</th><th>Status</th><th>Actions</th></tr></thead>
<tbody id="mainTbody">
<?php foreach ($data['appointments'] as $a): ?>
<tr data-time="<?= e($a['appointment_date'].' '.$a['appointment_time']) ?>">
<td><?= e($a['id']) ?></td>
<td><?= e($a['appointment_date']) ?> <?= e(substr($a['appointment_time'],0,5)) ?></td>
<td><?= e($a['doctor_name']) ?></td>
<td><?= e($a['patient_name']) ?></td>
<td><?= e($a['patient_phone']) ?></td>
<td><span class="badge bg-<?= match($a['status']) { 'completed'=>'success','cancelled'=>'danger','checked_in'=>'info','confirmed'=>'primary','no_show'=>'warning', default=>'secondary' } ?>"><?= e($a['status']) ?></span></td>
<td><?= renderApptActions($a) ?></td>
</tr>
<?php endforeach; ?>
<?php if (!$data['appointments']): ?>
<tr><td colspan="7" class="text-center text-muted">No appointments found.</td></tr>
<?php endif; ?>
</tbody>
</table>
</div>
<?php endif; ?>
</div>

<?php
function renderApptActions($a) {
    $html = '';
    if (!in_array($a['status'], ['cancelled','completed','no_show'])) {
        $html .= '<button class="btn btn-sm btn-info checkin-btn mb-1" data-id="' . e($a['id']) . '" data-patient="' . e($a['patient_name']) . '" data-phone="' . e($a['patient_phone']) . '">Check In</button> ';
        $html .= '<button class="btn btn-sm btn-danger cancel-btn mb-1" data-id="' . e($a['id']) . '" data-name="' . e($a['patient_name']) . '">Cancel</button> ';
        $html .= '<button class="btn btn-sm btn-warning reschedule-btn mb-1" data-id="' . e($a['id']) . '" data-docid="' . e($a['doctor_id']) . '">Reschedule</button>';
    }
    if ($a['status'] === 'completed') {
        $html .= '<a class="btn btn-sm btn-success mb-1" href="' . app_url('view/receptionist/payments.php') . '?appointment_id=' . e($a['id']) . '">Payment</a>';
    }
    return $html;
}
?>

<!-- Check-In Confirmation Modal with Identity Verification -->
<div class="modal fade" id="checkinModal" tabindex="-1">
<div class="modal-dialog"><div class="modal-content p-3">
<h5 class="modal-title mb-3">Confirm Patient Check-In</h5>
<input type="hidden" id="checkinApptId">
<div class="alert alert-info mb-3">
<strong>Verify patient identity before checking in.</strong>
</div>
<table class="table table-sm mb-3">
<tr><th>Patient Name</th><td id="checkinPatientName" class="fw-bold"></td></tr>
<tr><th>Phone</th><td id="checkinPatientPhone"></td></tr>
<tr><th>Appointment ID</th><td id="checkinApptIdDisplay"></td></tr>
</table>
<div class="mb-3">
<label class="form-label">Confirm patient's phone number to verify identity <span class="text-danger">*</span></label>
<input class="form-control" type="tel" id="identityPhone" placeholder="Enter patient's phone number">
<div class="invalid-feedback" id="identityPhoneErr">Phone does not match. Please verify patient identity.</div>
<div class="form-text">Ask patient to provide their registered phone number for identity verification.</div>
</div>
<div class="d-flex gap-2">
<button class="btn btn-info" id="confirmCheckinBtn">Confirm Check-In</button>
<button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
</div>
</div></div>
</div>

<!-- Cancel Modal -->
<div class="modal fade" id="cancelModal" tabindex="-1">
<div class="modal-dialog"><div class="modal-content p-3">
<h5 class="modal-title mb-3">Cancel Appointment</h5>
<input type="hidden" id="cancelApptId">
<p>Patient: <strong id="cancelPatientName"></strong></p>
<div class="mb-3">
<label class="form-label">Reason for Cancellation <span class="text-danger">*</span></label>
<textarea class="form-control" id="cancelReason" rows="2" placeholder="Enter reason"></textarea>
<div class="invalid-feedback" id="cancelReasonErr">Reason is required.</div>
</div>
<div class="d-flex gap-2">
<button class="btn btn-danger" id="confirmCancelBtn">Confirm Cancel</button>
<button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div></div>
</div>

<!-- Reschedule Modal -->
<div class="modal fade" id="rescheduleModal" tabindex="-1">
<div class="modal-dialog"><div class="modal-content p-3">
<h5 class="modal-title mb-3">Reschedule Appointment</h5>
<input type="hidden" id="rescheduleApptId">
<input type="hidden" id="rescheduleDoctorId">
<div class="mb-2">
<label class="form-label">New Date <span class="text-danger">*</span></label>
<input class="form-control" type="date" id="newDate" min="<?= date('Y-m-d') ?>">
<div class="invalid-feedback" id="newDateErr">Select a future date.</div>
</div>
<div class="mb-2">
<label class="form-label">Available Slots <span class="text-danger">*</span></label>
<select class="form-select" id="newTimeSlot"><option value="">Select date first</option></select>
<div class="invalid-feedback" id="newTimeErr">Select a time slot.</div>
</div>
<div class="mb-3">
<label class="form-label">Reason <span class="text-danger">*</span></label>
<input class="form-control" type="text" id="rescheduleReason" placeholder="Reason for rescheduling">
<div class="invalid-feedback" id="rescheduleReasonErr">Reason is required.</div>
</div>
<div class="d-flex gap-2">
<button class="btn btn-warning" id="confirmRescheduleBtn">Confirm Reschedule</button>
<button class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
</div>
</div></div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
var checkinModal = new bootstrap.Modal(document.getElementById('checkinModal'));
var cancelModal = new bootstrap.Modal(document.getElementById('cancelModal'));
var rescheduleModal = new bootstrap.Modal(document.getElementById('rescheduleModal'));

// ---- SORT TABLES ----
function sortTableByTime(tbody, ascending) {
    var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
    rows.sort(function(a, b) {
        var ta = a.getAttribute('data-time') || '';
        var tb = b.getAttribute('data-time') || '';
        return ascending ? ta.localeCompare(tb) : tb.localeCompare(ta);
    });
    rows.forEach(function(r) { tbody.appendChild(r); });
}

var sortAsc = true;
document.getElementById('sortOrder').addEventListener('change', function() {
    sortAsc = this.value === 'asc';
    var tbodies = document.querySelectorAll('.sortable-table tbody, #mainTbody');
    tbodies.forEach(function(tb) { sortTableByTime(tb, sortAsc); });
});

document.querySelectorAll('.sortable-time').forEach(function(th) {
    th.addEventListener('click', function() {
        sortAsc = !sortAsc;
        document.getElementById('sortOrder').value = sortAsc ? 'asc' : 'desc';
        var table = th.closest('table');
        var tbody = table.querySelector('tbody');
        sortTableByTime(tbody, sortAsc);
    });
});

// ---- CHECK-IN with identity verification ----
document.querySelectorAll('.checkin-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('checkinApptId').value = btn.dataset.id;
        document.getElementById('checkinApptIdDisplay').textContent = btn.dataset.id;
        document.getElementById('checkinPatientName').textContent = btn.dataset.patient;
        document.getElementById('checkinPatientPhone').textContent = btn.dataset.phone;
        document.getElementById('identityPhone').value = '';
        document.getElementById('identityPhone').classList.remove('is-invalid');
        checkinModal.show();
    });
});

document.getElementById('confirmCheckinBtn').addEventListener('click', function() {
    var apptId = document.getElementById('checkinApptId').value;
    var entered = document.getElementById('identityPhone').value.trim().replace(/[\s\-]/g,'');
    var actual = document.getElementById('checkinPatientPhone').textContent.trim().replace(/[\s\-]/g,'');
    var phoneEl = document.getElementById('identityPhone');
    phoneEl.classList.remove('is-invalid');
    if (!entered || entered !== actual) {
        phoneEl.classList.add('is-invalid');
        return;
    }
    // Use XMLHttpRequest as required
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= app_url('api/receptionist/checkin.php') ?>', true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            try {
                var result = JSON.parse(xhr.responseText);
                alert(result.message || (result.success ? 'Checked in.' : 'Failed.'));
                if (result.success) { checkinModal.hide(); location.reload(); }
            } catch(e) { alert('Server error.'); }
        }
    };
    xhr.send(JSON.stringify({appointment_id: apptId}));
});

// ---- CANCEL ----
document.querySelectorAll('.cancel-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('cancelApptId').value = btn.dataset.id;
        document.getElementById('cancelPatientName').textContent = btn.dataset.name;
        document.getElementById('cancelReason').value = '';
        document.getElementById('cancelReason').classList.remove('is-invalid');
        cancelModal.show();
    });
});

document.getElementById('confirmCancelBtn').addEventListener('click', function() {
    var reason = document.getElementById('cancelReason').value.trim();
    var id = document.getElementById('cancelApptId').value;
    var reasonEl = document.getElementById('cancelReason');
    reasonEl.classList.remove('is-invalid');
    if (!reason) { reasonEl.classList.add('is-invalid'); return; }
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= app_url('api/receptionist/cancel-appointment.php') ?>', true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            try {
                var result = JSON.parse(xhr.responseText);
                alert(result.message);
                if (result.success) { cancelModal.hide(); location.reload(); }
            } catch(e) { alert('Server error.'); }
        }
    };
    xhr.send(JSON.stringify({appointment_id: id, reason: reason}));
});

// ---- RESCHEDULE ----
document.querySelectorAll('.reschedule-btn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.getElementById('rescheduleApptId').value = btn.dataset.id;
        document.getElementById('rescheduleDoctorId').value = btn.dataset.docid;
        document.getElementById('newDate').value = '';
        document.getElementById('newTimeSlot').innerHTML = '<option value="">Select date first</option>';
        document.getElementById('rescheduleReason').value = '';
        ['newDate','newTimeSlot','rescheduleReason'].forEach(function(id) { document.getElementById(id).classList.remove('is-invalid'); });
        rescheduleModal.show();
    });
});

document.getElementById('newDate').addEventListener('change', function() {
    var docId = document.getElementById('rescheduleDoctorId').value;
    var date = this.value;
    var sel = document.getElementById('newTimeSlot');
    sel.innerHTML = '<option value="">Loading slots...</option>';
    if (!date || !docId) return;
    // XMLHttpRequest for slot loading
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/get-slots.php') ?>?doctor_id=' + encodeURIComponent(docId) + '&date=' + encodeURIComponent(date), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                var data = JSON.parse(xhr.responseText);
                if (data.slots && data.slots.length > 0) {
                    sel.innerHTML = '<option value="">Select time</option>' + data.slots.map(function(s) { return '<option value="' + s + '">' + s + '</option>'; }).join('');
                } else {
                    sel.innerHTML = '<option value="">No available slots</option>';
                }
            } catch(e) { sel.innerHTML = '<option value="">Error loading slots</option>'; }
        }
    };
    xhr.send();
});

document.getElementById('confirmRescheduleBtn').addEventListener('click', function() {
    var id = document.getElementById('rescheduleApptId').value;
    var date = document.getElementById('newDate').value;
    var time = document.getElementById('newTimeSlot').value;
    var reason = document.getElementById('rescheduleReason').value.trim();
    var valid = true;
    ['newDate','newTimeSlot','rescheduleReason'].forEach(function(elId) { document.getElementById(elId).classList.remove('is-invalid'); });
    if (!date) { document.getElementById('newDate').classList.add('is-invalid'); valid = false; }
    if (!time) { document.getElementById('newTimeSlot').classList.add('is-invalid'); valid = false; }
    if (!reason) { document.getElementById('rescheduleReason').classList.add('is-invalid'); valid = false; }
    if (!valid) return;
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '<?= app_url('api/receptionist/reschedule-appointment.php') ?>', true);
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            try {
                var result = JSON.parse(xhr.responseText);
                alert(result.message);
                if (result.success) { rescheduleModal.hide(); location.reload(); }
            } catch(e) { alert('Server error.'); }
        }
    };
    xhr.send(JSON.stringify({appointment_id: id, new_date: date, new_time: time, reason: reason}));
});
});
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
