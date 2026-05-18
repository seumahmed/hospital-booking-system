<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../controller/ReceptionistController.php';
$message = '';
$msgType = 'info';
$controller = new ReceptionistController();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'register') {
        $result = $controller->registerPatient($_POST);
        if (strpos($result, 'success:') === 0) {
            $message = substr($result, 8);
            $msgType = 'success';
        } else {
            $message = $result;
            $msgType = 'danger';
        }
    } elseif ($action === 'book') {
        $result = $controller->bookWalkIn($_POST);
        if (strpos($result, 'success:') === 0) {
            $message = substr($result, 8);
            $msgType = 'success';
        } else {
            $message = $result;
            $msgType = 'danger';
        }
    }
}
$data = $controller->patientsData();
$pageTitle = 'Patient Records';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Patient Records</h2>
<?php if ($message): ?><div class="alert alert-<?= e($msgType) ?>"><?= e($message) ?></div><?php endif; ?>

<div class="row g-4">
<div class="col-lg-5">
<div class="card p-3">
<h5>Search Patient</h5>
<div class="input-group mb-2">
<input class="form-control" id="patientSearch" placeholder="Name, phone, or patient ID">
<button class="btn btn-outline-primary" id="searchPatientBtn" type="button">Search</button>
</div>
<div id="patientResults"></div>
</div>

<!-- Patient Full Profile Panel -->
<div class="card p-3 mt-3" id="patientProfilePanel" style="display:none;">
<div class="d-flex justify-content-between align-items-center mb-2">
<h5 class="mb-0">Patient Profile</h5>
<button type="button" class="btn-close" id="closeProfileBtn"></button>
</div>
<div id="patientProfileContent"></div>
</div>
</div>

<div class="col-lg-7">
<div class="card p-3">
<h5>Register New Patient</h5>
<form method="post" id="registerForm" class="row g-2">
<input type="hidden" name="action" value="register">
<div class="col-md-6">
<label class="form-label">Full Name <span class="text-danger">*</span></label>
<input class="form-control" name="name" id="regName" placeholder="Full Name" required>
<div class="invalid-feedback">Name is required.</div>
</div>
<div class="col-md-6">
<label class="form-label">Email <span class="text-danger">*</span></label>
<input class="form-control" type="email" name="email" id="regEmail" placeholder="Email" required>
<div class="invalid-feedback">Valid email is required.</div>
</div>
<div class="col-md-6">
<label class="form-label">Password</label>
<input class="form-control" type="password" name="password" id="regPassword" placeholder="Leave blank for 'patient123'">
<div class="invalid-feedback">Min 6 characters.</div>
</div>
<div class="col-md-6">
<label class="form-label">Phone</label>
<input class="form-control" type="tel" name="phone" id="regPhone" placeholder="Phone number">
<div class="invalid-feedback">Phone must be exactly 11 digits.</div>
</div>
<div class="col-md-6">
<label class="form-label">Date of Birth</label>
<input class="form-control" type="date" name="date_of_birth">
</div>
<div class="col-md-6">
<label class="form-label">Blood Group</label>
<select class="form-select" name="blood_group">
<option value="">Select</option>
<?php foreach (['A+','A-','B+','B-','AB+','AB-','O+','O-'] as $bg): ?>
<option value="<?= e($bg) ?>"><?= e($bg) ?></option>
<?php endforeach; ?>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Gender</label>
<select class="form-select" name="gender">
<option value="">Select</option>
<option value="male">Male</option>
<option value="female">Female</option>
<option value="other">Other</option>
</select>
</div>
<div class="col-md-6">
<label class="form-label">Emergency Contact Name</label>
<input class="form-control" name="emergency_contact_name" placeholder="Emergency contact">
</div>
<div class="col-md-6">
<label class="form-label">Emergency Contact Phone</label>
<input class="form-control" type="tel" name="emergency_contact_phone" id="regEmerPhone" placeholder="Emergency phone">
<div class="invalid-feedback">Phone must be exactly 11 digits.</div>
</div>
<div class="col-md-6">
<label class="form-label">Address</label>
<input class="form-control" name="address" placeholder="Address">
</div>
<div class="col-md-12">
<label class="form-label">Medical History Notes</label>
<textarea class="form-control" name="medical_history_notes" rows="2" placeholder="Any known conditions, allergies, past surgeries, or relevant medical history..."></textarea>
</div>
<div class="col-md-12">
<button class="btn btn-primary" type="submit">Register Patient</button>
</div>
</form>
</div>
</div>

<div class="col-lg-12">
<div class="card p-3">
<h5>Book Walk-In Appointment</h5>
<form method="post" id="bookForm" class="row g-2">
<input type="hidden" name="action" value="book">
<div class="col-md-4">
<label class="form-label">Patient <span class="text-danger">*</span></label>
<input class="form-control" name="patient_id" id="walkInPatientId" placeholder="Patient ID (search above)" required>
<div class="invalid-feedback">Patient ID is required.</div>
</div>
<div class="col-md-4">
<label class="form-label">Doctor <span class="text-danger">*</span></label>
<select class="form-select" name="doctor_id" id="walkInDoctor" required>
<option value="">Select Doctor</option>
<?php foreach ($data['doctors'] as $d): ?>
<option value="<?= e($d['id']) ?>"><?= e($d['name']) ?> &mdash; <?= e($d['specialization']) ?></option>
<?php endforeach; ?>
</select>
<div class="invalid-feedback">Doctor is required.</div>
</div>
<div class="col-md-4">
<label class="form-label">Date <span class="text-danger">*</span></label>
<input class="form-control" type="date" name="appointment_date" id="walkInDate" min="<?= date('Y-m-d') ?>" required>
<div class="invalid-feedback">Date is required.</div>
</div>
<div class="col-md-4">
<label class="form-label">Available Slots <span class="text-danger">*</span></label>
<select class="form-select" name="appointment_time" id="walkInSlot" required>
<option value="">Select doctor and date first</option>
</select>
<div class="invalid-feedback">Time slot is required.</div>
</div>
<div class="col-md-5">
<label class="form-label">Reason <span class="text-danger">*</span></label>
<input class="form-control" name="reason" id="walkInReason" placeholder="Reason for visit" required>
<div class="invalid-feedback">Reason is required.</div>
</div>
<div class="col-md-3 d-flex align-items-end">
<button class="btn btn-success w-100" type="submit">Book Appointment</button>
</div>
</form>
</div>
</div>
</div>

<script>
// ---- SEARCH PATIENT — using XMLHttpRequest ----
document.getElementById('searchPatientBtn').addEventListener('click', function() {
    var q = document.getElementById('patientSearch').value.trim();
    var resDiv = document.getElementById('patientResults');
    resDiv.innerHTML = '<span class="text-muted">Searching...</span>';
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/search-patient.php') ?>?q=' + encodeURIComponent(q), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var data = JSON.parse(xhr.responseText);
                    if (data.patients && data.patients.length > 0) {
                        var html = '';
                        data.patients.forEach(function(p) {
                            html += '<div class="border rounded p-2 mb-2">' +
                                '<div class="d-flex justify-content-between align-items-start">' +
                                '<div><strong>' + escHtml(p.name || '') + '</strong> &mdash; ID: <strong>' + escHtml(String(p.patient_id || '')) + '</strong><br>' +
                                (p.phone ? 'Phone: ' + escHtml(p.phone) + ' ' : '') + escHtml(p.email || '') + '<br>' +
                                (p.blood_group ? 'Blood: ' + escHtml(p.blood_group) + ' ' : '') + (p.gender ? '| Gender: ' + escHtml(p.gender) : '') + '</div>' +
                                '<div class="ms-2 d-flex flex-column gap-1">' +
                                '<button class="btn btn-xs btn-outline-secondary btn-sm" onclick="setWalkInPatient(' + p.patient_id + ')">Use</button>' +
                                '<button class="btn btn-xs btn-outline-info btn-sm" onclick="loadPatientProfile(' + p.patient_id + ')">Profile</button>' +
                                '</div></div></div>';
                        });
                        resDiv.innerHTML = html;
                    } else {
                        resDiv.innerHTML = '<span class="text-muted">No patients found.</span>';
                    }
                } catch(e) { resDiv.innerHTML = '<span class="text-danger">Parse error.</span>'; }
            } else {
                resDiv.innerHTML = '<span class="text-danger">Search failed.</span>';
            }
        }
    };
    xhr.send();
});

document.getElementById('patientSearch').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { e.preventDefault(); document.getElementById('searchPatientBtn').click(); }
});

function escHtml(str) {
    var div = document.createElement('div');
    div.appendChild(document.createTextNode(str));
    return div.innerHTML;
}

function setWalkInPatient(id) {
    document.getElementById('walkInPatientId').value = id;
}

// ---- PATIENT FULL PROFILE — using XMLHttpRequest ----
function loadPatientProfile(patientId) {
    var panel = document.getElementById('patientProfilePanel');
    var content = document.getElementById('patientProfileContent');
    content.innerHTML = '<p class="text-muted">Loading profile...</p>';
    panel.style.display = 'block';

    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/get-patient-profile.php') ?>?patient_id=' + encodeURIComponent(patientId), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                try {
                    var resp = JSON.parse(xhr.responseText);
                    if (resp.success) {
                        renderPatientProfile(resp.data);
                    } else {
                        content.innerHTML = '<p class="text-danger">' + escHtml(resp.message || 'Not found.') + '</p>';
                    }
                } catch(e) { content.innerHTML = '<p class="text-danger">Error loading profile.</p>'; }
            } else {
                content.innerHTML = '<p class="text-danger">Server error.</p>';
            }
        }
    };
    xhr.send();
}

function renderPatientProfile(data) {
    var p = data.profile;
    var upcoming = data.upcoming;
    var billing = data.billing;

    var pendingBills = p.pending_bills || 0;
    var pendingAmt = parseFloat(p.pending_amount || 0).toFixed(2);

    var html = '<table class="table table-sm table-bordered mb-3">';
    html += '<tr><th>Name</th><td colspan="3">' + escHtml(p.name || '') + '</td></tr>';
    html += '<tr><th>Email</th><td>' + escHtml(p.email || '') + '</td><th>Phone</th><td>' + escHtml(p.phone || '') + '</td></tr>';
    html += '<tr><th>DOB</th><td>' + escHtml(p.date_of_birth || 'N/A') + '</td><th>Gender</th><td>' + escHtml(p.gender || 'N/A') + '</td></tr>';
    html += '<tr><th>Blood Group</th><td>' + escHtml(p.blood_group || 'N/A') + '</td><th>Address</th><td>' + escHtml(p.address || 'N/A') + '</td></tr>';
    html += '<tr><th>Emergency Contact</th><td>' + escHtml(p.emergency_contact_name || 'N/A') + '</td><th>Emergency Phone</th><td>' + escHtml(p.emergency_contact_phone || 'N/A') + '</td></tr>';
    if (p.medical_history_notes) {
        html += '<tr><th>Medical History</th><td colspan="3">' + escHtml(p.medical_history_notes) + '</td></tr>';
    }
    html += '</table>';

    // Billing status
    html += '<div class="mb-3">';
    if (pendingBills > 0) {
        html += '<div class="alert alert-warning py-2 mb-2"><strong>Billing Status:</strong> ' + pendingBills + ' unpaid bill(s) — BDT ' + pendingAmt + ' outstanding</div>';
    } else {
        html += '<div class="alert alert-success py-2 mb-2"><strong>Billing Status:</strong> All cleared</div>';
    }
    html += '</div>';

    // Upcoming appointments
    html += '<h6>Upcoming Appointments</h6>';
    if (upcoming && upcoming.length > 0) {
        html += '<table class="table table-sm table-bordered">';
        html += '<thead><tr><th>Date</th><th>Time</th><th>Doctor</th><th>Specialization</th><th>Status</th></tr></thead><tbody>';
        upcoming.forEach(function(a) {
            html += '<tr><td>' + escHtml(a.appointment_date) + '</td><td>' + escHtml((a.appointment_time||'').substring(0,5)) + '</td><td>' + escHtml(a.doctor_name||'') + '</td><td>' + escHtml(a.specialization||'') + '</td><td>' + escHtml(a.status||'') + '</td></tr>';
        });
        html += '</tbody></table>';
    } else {
        html += '<p class="text-muted small">No upcoming appointments.</p>';
    }

    // Recent billing
    html += '<h6 class="mt-2">Recent Billing</h6>';
    if (billing && billing.length > 0) {
        html += '<table class="table table-sm table-bordered">';
        html += '<thead><tr><th>Date</th><th>Doctor</th><th>Amount</th><th>Status</th></tr></thead><tbody>';
        var shown = billing.slice(0, 5);
        shown.forEach(function(b) {
            var statusBadge = b.payment_status === 'paid' ? '<span class="badge bg-success">Paid</span>' : '<span class="badge bg-warning text-dark">Pending</span>';
            html += '<tr><td>' + escHtml(b.appointment_date||'') + '</td><td>' + escHtml(b.doctor_name||'') + '</td><td>BDT ' + parseFloat(b.amount||0).toFixed(2) + '</td><td>' + statusBadge + '</td></tr>';
        });
        html += '</tbody></table>';
    } else {
        html += '<p class="text-muted small">No billing records.</p>';
    }

    document.getElementById('patientProfileContent').innerHTML = html;
}

document.getElementById('closeProfileBtn').addEventListener('click', function() {
    document.getElementById('patientProfilePanel').style.display = 'none';
});

// ---- WALK-IN SLOTS — using XMLHttpRequest ----
function loadWalkInSlots() {
    var docId = document.getElementById('walkInDoctor').value;
    var date = document.getElementById('walkInDate').value;
    var sel = document.getElementById('walkInSlot');
    sel.innerHTML = '<option value="">Loading...</option>';
    if (!docId || !date) { sel.innerHTML = '<option value="">Select doctor and date first</option>'; return; }
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '<?= app_url('api/receptionist/get-slots.php') ?>?doctor_id=' + encodeURIComponent(docId) + '&date=' + encodeURIComponent(date), true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4 && xhr.status === 200) {
            try {
                var data = JSON.parse(xhr.responseText);
                if (data.slots && data.slots.length > 0) {
                    sel.innerHTML = '<option value="">Select time slot</option>' + data.slots.map(function(s) { return '<option value="' + s + '">' + s + '</option>'; }).join('');
                } else {
                    sel.innerHTML = '<option value="">No slots available for this date</option>';
                }
            } catch(e) { sel.innerHTML = '<option value="">Error loading slots</option>'; }
        }
    };
    xhr.send();
}

document.getElementById('walkInDoctor').addEventListener('change', loadWalkInSlots);
document.getElementById('walkInDate').addEventListener('change', loadWalkInSlots);

// ---- FORM VALIDATION ----
document.getElementById('registerForm').addEventListener('submit', function(e) {
    var valid = true;
    var name = document.getElementById('regName');
    var email = document.getElementById('regEmail');
    var phone = document.getElementById('regPhone');
    var password = document.getElementById('regPassword');
    var emerPhone = document.getElementById('regEmerPhone');
    [name, email, phone, password, emerPhone].forEach(function(el) { el.classList.remove('is-invalid'); });
    if (!name.value.trim()) { name.classList.add('is-invalid'); valid = false; }
    if (!email.value.trim() || !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) { email.classList.add('is-invalid'); valid = false; }
    if (password.value && password.value.length < 6) { password.classList.add('is-invalid'); valid = false; }
    if (phone.value.trim() && !/^\d{11}$/.test(phone.value.trim())) { phone.classList.add('is-invalid'); valid = false; }
    if (emerPhone.value.trim() && !/^\d{11}$/.test(emerPhone.value.trim())) { emerPhone.classList.add('is-invalid'); valid = false; }
    if (!valid) e.preventDefault();
});

document.getElementById('bookForm').addEventListener('submit', function(e) {
    var valid = true;
    var fields = ['walkInPatientId', 'walkInDoctor', 'walkInDate', 'walkInSlot', 'walkInReason'];
    fields.forEach(function(id) {
        var el = document.getElementById(id);
        el.classList.remove('is-invalid');
        if (!el.value.trim()) { el.classList.add('is-invalid'); valid = false; }
    });
    if (!valid) e.preventDefault();
});
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
