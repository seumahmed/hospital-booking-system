<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$controller = new ReceptionistController();
$data = $controller->scheduleData();
$pageTitle = 'Doctor Schedule & Availability';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Doctor Schedule &amp; Availability</h2>

<!-- ALL-DOCTOR AVAILABILITY (main feature — who can see walk-ins soonest) -->
<div class="card p-3 mb-4">
<h5>All-Doctor Availability &mdash; Walk-In Advisor</h5>
<p class="text-muted small mb-2">See which doctors have open slots for a given date, sorted by most available.</p>
<div class="row g-2 mb-3">
<div class="col-md-4">
<label class="form-label">Date</label>
<input class="form-control" type="date" id="allDocDate" min="<?= date('Y-m-d') ?>" value="<?= e($data['date']) ?>">
</div>
<div class="col-md-3 d-flex align-items-end">
<button id="checkAllAvailBtn" type="button" class="btn btn-primary">Check All Doctors</button>
</div>
</div>
<div id="allDoctorAvailResult">
<?php if ($data['all_doctor_availability']): ?>
<?php renderAllDoctorAvailability($data['all_doctor_availability']); ?>
<?php else: ?>
<div class="alert alert-info">No doctors have availability configured for this date.</div>
<?php endif; ?>
</div>
</div>

<!-- APPOINTMENT SCHEDULE VIEW -->
<div class="card p-3 mb-4">
<h5>View Appointments by Doctor / Date</h5>
<div class="row g-2 mb-3">
<div class="col-md-4">
<label class="form-label">Date</label>
<input class="form-control" type="date" id="scheduleDate" value="<?= e($_GET['date'] ?? date('Y-m-d')) ?>">
</div>
<div class="col-md-4">
<label class="form-label">Doctor</label>
<select class="form-select" id="doctorId">
<option value="0">All Doctors</option>
<?php foreach ($data['doctors'] as $d): ?>
<option value="<?= e($d['id']) ?>"><?= e($d['name']) ?> &mdash; <?= e($d['specialization']) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-4 d-flex align-items-end">
<button id="loadSchedule" type="button" class="btn btn-outline-primary">Load Schedule</button>
</div>
</div>
<div id="scheduleBox">
<table class="table table-sm">
<thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Patient</th><th>Phone</th><th>Status</th></tr></thead>
<tbody>
<?php foreach ($data['schedule'] as $a): ?>
<tr>
<td><?= e($a['appointment_date']) ?></td>
<td><?= e(substr($a['appointment_time'],0,5)) ?></td>
<td><?= e($a['doctor_name']) ?></td>
<td><?= e($a['patient_name']) ?></td>
<td><?= e($a['patient_phone']) ?></td>
<td><span class="badge bg-<?= match($a['status']) { 'completed'=>'success','cancelled'=>'danger','checked_in'=>'info','confirmed'=>'primary','no_show'=>'warning', default=>'secondary' } ?>"><?= e($a['status']) ?></span></td>
</tr>
<?php endforeach; ?>
<?php if (!$data['schedule']): ?><tr><td colspan="6" class="text-center text-muted">No appointments.</td></tr><?php endif; ?>
</tbody>
</table>
</div>
</div>

<!-- SINGLE-DOCTOR SLOT CHECKER -->
<div class="card p-3">
<h5>Check Available Slots for One Doctor</h5>
<div class="row g-2 mb-3">
<div class="col-md-4">
<label class="form-label">Doctor</label>
<select class="form-select" id="availDoctor">
<option value="">Select Doctor</option>
<?php foreach ($data['doctors'] as $d): ?>
<option value="<?= e($d['id']) ?>"><?= e($d['name']) ?> &mdash; <?= e($d['specialization']) ?></option>
<?php endforeach; ?>
</select>
<div class="invalid-feedback" id="availDoctorErr">Please select a doctor.</div>
</div>
<div class="col-md-4">
<label class="form-label">Date</label>
<input class="form-control" type="date" id="availDate" min="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
<div class="invalid-feedback" id="availDateErr">Please select a date.</div>
</div>
<div class="col-md-4 d-flex align-items-end">
<button id="checkSlotsBtn" type="button" class="btn btn-outline-secondary">Check Slots</button>
</div>
</div>
<div id="slotsResult"></div>
</div>

<?php
function renderAllDoctorAvailability($doctors) {
    if (empty($doctors)) {
        echo '<div class="alert alert-info">No doctors have availability configured for this date.</div>';
        return;
    }
    echo '<div class="table-responsive"><table class="table table-hover align-middle">';
    echo '<thead><tr><th>Doctor</th><th>Specialization</th><th>Hours</th><th>Available Slots</th><th>Status</th><th>Earliest Slot</th></tr></thead><tbody>';
    foreach ($doctors as $d) {
        if ($d['on_leave']) {
            echo '<tr class="table-warning">';
            echo '<td><strong>' . e($d['doctor_name']) . '</strong></td>';
            echo '<td>' . e($d['specialization'] ?? 'N/A') . '</td>';
            echo '<td>—</td><td>0</td><td><span class="badge bg-warning text-dark">On Leave</span></td><td>—</td>';
            echo '</tr>';
        } else {
            $slotCount = $d['slot_count'];
            $rowClass = $slotCount > 3 ? 'table-success' : ($slotCount > 0 ? '' : 'table-danger');
            $statusBadge = $slotCount > 0
                ? '<span class="badge bg-success">' . $slotCount . ' slots free</span>'
                : '<span class="badge bg-danger">Fully Booked</span>';
            $earliest = !empty($d['available_slots']) ? e($d['available_slots'][0]) : '—';
            echo '<tr class="' . $rowClass . '">';
            echo '<td><strong>' . e($d['doctor_name']) . '</strong></td>';
            echo '<td>' . e($d['specialization'] ?? 'N/A') . '</td>';
            echo '<td>' . e(substr($d['start_time'],0,5)) . ' – ' . e(substr($d['end_time'],0,5)) . '</td>';
            echo '<td>' . $statusBadge . '</td>';
            echo '<td>' . ($slotCount > 0 ? '<span class="text-success">Available</span>' : '<span class="text-danger">Full</span>') . '</td>';
            echo '<td><strong>' . $earliest . '</strong></td>';
            echo '</tr>';
        }
    }
    echo '</tbody></table></div>';
}
?>

<script>
// ---- ALL-DOCTOR AVAILABILITY — XMLHttpRequest ----
document.getElementById('checkAllAvailBtn').addEventListener('click', function() {
    var date = document.getElementById('allDocDate').value;
    var resultDiv = document.getElementById('allDoctorAvailResult');
    if (!date) { resultDiv.innerHTML = '<div class="alert alert-warning">Please select a date.</div>'; return; }
    resultDiv.innerHTML = '<p class="text-muted">Loading availability for all doctors...</p>';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/get-all-doctor-availability.php') ?>?date=' + encodeURIComponent(date), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.success && resp.doctors) {
                        resultDiv.innerHTML = renderAllDoctors(resp.doctors);
                    } else {
                        resultDiv.innerHTML = '<div class="alert alert-info">No availability data returned.</div>';
                    }
                } catch(e) { resultDiv.innerHTML = '<p class="text-danger">Error parsing response.</p>'; }
            } else {
                resultDiv.innerHTML = '<p class="text-danger">Server error: ' + xhr.status + '</p>';
            }
        }
    };
    xhr.send();
});

function escH(str) {
    var d = document.createElement('div');
    d.appendChild(document.createTextNode(String(str || '')));
    return d.innerHTML;
}

function renderAllDoctors(doctors) {
    if (!doctors || doctors.length === 0) {
        return '<div class="alert alert-info">No doctors have availability configured for this date.</div>';
    }
    var html = '<div class="table-responsive"><table class="table table-hover align-middle">';
    html += '<thead><tr><th>Doctor</th><th>Specialization</th><th>Hours</th><th>Available Slots</th><th>Status</th><th>Earliest Slot</th></tr></thead><tbody>';
    doctors.forEach(function(d) {
        if (d.on_leave) {
            html += '<tr class="table-warning">';
            html += '<td><strong>' + escH(d.doctor_name) + '</strong></td>';
            html += '<td>' + escH(d.specialization || 'N/A') + '</td>';
            html += '<td>—</td><td>0</td><td><span class="badge bg-warning text-dark">On Leave</span></td><td>—</td></tr>';
        } else {
            var sc = d.slot_count || 0;
            var rc = sc > 3 ? 'table-success' : (sc > 0 ? '' : 'table-danger');
            var badge = sc > 0 ? '<span class="badge bg-success">' + sc + ' slots free</span>' : '<span class="badge bg-danger">Fully Booked</span>';
            var earliest = (d.available_slots && d.available_slots.length > 0) ? escH(d.available_slots[0]) : '—';
            var start = d.start_time ? d.start_time.substring(0,5) : '';
            var end = d.end_time ? d.end_time.substring(0,5) : '';
            html += '<tr class="' + rc + '">';
            html += '<td><strong>' + escH(d.doctor_name) + '</strong></td>';
            html += '<td>' + escH(d.specialization || 'N/A') + '</td>';
            html += '<td>' + escH(start) + ' – ' + escH(end) + '</td>';
            html += '<td>' + badge + '</td>';
            html += '<td>' + (sc > 0 ? '<span class="text-success">Available</span>' : '<span class="text-danger">Full</span>') + '</td>';
            html += '<td><strong>' + earliest + '</strong></td></tr>';
        }
    });
    html += '</tbody></table></div>';
    return html;
}

// ---- APPOINTMENT SCHEDULE — XMLHttpRequest ----
document.getElementById('loadSchedule').addEventListener('click', function() {
    var date = document.getElementById('scheduleDate').value;
    var docId = document.getElementById('doctorId').value;
    var box = document.getElementById('scheduleBox');
    box.innerHTML = '<p class="text-muted">Loading...</p>';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/get-schedule.php') ?>?date=' + encodeURIComponent(date) + '&doctor_id=' + encodeURIComponent(docId), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    var statusColors = {completed:'success',cancelled:'danger',checked_in:'info',confirmed:'primary',no_show:'warning'};
                    var rows = data.schedule && data.schedule.length > 0
                        ? data.schedule.map(function(a) {
                            var bg = statusColors[a.status] || 'secondary';
                            return '<tr><td>' + escH(a.appointment_date) + '</td><td>' + escH(a.appointment_time.substring(0,5)) + '</td><td>' + escH(a.doctor_name) + '</td><td>' + escH(a.patient_name) + '</td><td>' + escH(a.patient_phone||'') + '</td><td><span class="badge bg-' + bg + '">' + escH(a.status) + '</span></td></tr>';
                        }).join('')
                        : '<tr><td colspan="6" class="text-center text-muted">No appointments found.</td></tr>';
                    box.innerHTML = '<table class="table table-sm"><thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Patient</th><th>Phone</th><th>Status</th></tr></thead><tbody>' + rows + '</tbody></table>';
                } catch(e) { box.innerHTML = '<p class="text-danger">Failed to parse response.</p>'; }
            } else {
                box.innerHTML = '<p class="text-danger">Failed to load schedule.</p>';
            }
        }
    };
    xhr.send();
});

// ---- SINGLE-DOCTOR SLOT CHECK — XMLHttpRequest ----
document.getElementById('checkSlotsBtn').addEventListener('click', function() {
    var docId = document.getElementById('availDoctor').value;
    var date = document.getElementById('availDate').value;
    var docEl = document.getElementById('availDoctor');
    var dateEl = document.getElementById('availDate');
    docEl.classList.remove('is-invalid');
    dateEl.classList.remove('is-invalid');
    var valid = true;
    if (!docId) { docEl.classList.add('is-invalid'); valid = false; }
    if (!date) { dateEl.classList.add('is-invalid'); valid = false; }
    if (!valid) return;
    var res = document.getElementById('slotsResult');
    res.innerHTML = '<span class="text-muted">Loading slots...</span>';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/get-slots.php') ?>?doctor_id=' + encodeURIComponent(docId) + '&date=' + encodeURIComponent(date), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.slots && data.slots.length > 0) {
                        res.innerHTML = '<div class="d-flex flex-wrap gap-2 mt-2">' + data.slots.map(function(s) { return '<span class="badge bg-primary fs-6 px-3 py-2">' + escH(s) + '</span>'; }).join('') + '</div>';
                    } else {
                        res.innerHTML = '<div class="alert alert-warning mt-2">No available slots for this doctor on the selected date.</div>';
                    }
                } catch(e) { res.innerHTML = '<p class="text-danger">Error parsing slots.</p>'; }
            } else {
                res.innerHTML = '<p class="text-danger">Error loading slots.</p>';
            }
        }
    };
    xhr.send();
});
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
