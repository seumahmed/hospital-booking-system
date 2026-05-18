<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('patient');
require_once __DIR__ . '/../../controller/PatientController.php';
$controller = new PatientController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') { $message = $controller->bookAppointment($_POST); }
$data = $controller->bookData();
$pageTitle = 'Book Appointment';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Book Appointment</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<div class="row g-4">
    <div class="col-lg-5"><div class="form-section"><h5>Search Doctors</h5><input class="form-control mb-2" id="keyword" placeholder="Doctor or specialization"><select class="form-select mb-2" id="specialization"><option value="0">All Specializations</option><?php foreach ($data['specializations'] as $sp): ?><option value="<?= e($sp['id']) ?>"><?= e($sp['name']) ?></option><?php endforeach; ?></select><button class="btn btn-outline-primary" id="searchBtn" type="button">Search</button><div id="doctorResults" class="mt-3"></div></div></div>
    <div class="col-lg-7"><form method="post" class="form-section"><h5>Appointment Details</h5><input type="hidden" name="doctor_id" id="doctor_id" value="<?= e($_GET['doctor_id'] ?? '') ?>"><div class="mb-2"><label class="form-label">Selected Doctor ID</label><input class="form-control" id="doctor_id_display" value="<?= e($_GET['doctor_id'] ?? '') ?>" readonly></div><div class="mb-2"><label class="form-label">Date</label><input class="form-control" type="date" name="appointment_date" id="appointment_date" required></div><div class="mb-2"><label class="form-label">Available Slots</label><select class="form-select" name="appointment_time" id="slots" required><option value="">Select date and doctor first</option></select></div><div class="mb-3"><label class="form-label">Reason</label><textarea class="form-control" name="reason" required></textarea></div><button class="btn btn-primary">Submit Booking</button></form></div>
</div>
<script>
async function loadDoctors(){
    const result = await fetch('<?= app_url('api/patient/search-doctors.php') ?>?q=' + encodeURIComponent(document.getElementById('keyword').value) + '&specialization_id=' + document.getElementById('specialization').value);
    const data = await result.json();
    document.getElementById('doctorResults').innerHTML = data.doctors.map(d => `<div class="border rounded p-2 mb-2"><strong>${d.name}</strong><br>${d.specialization || ''}<br>Fee: ৳${d.consultation_fee}<br><button class="btn btn-sm btn-primary mt-1" type="button" onclick="selectDoctor(${d.id})">Select</button></div>`).join('') || '<span class="text-muted">No doctors found.</span>';
}
function selectDoctor(id){ document.getElementById('doctor_id').value=id; document.getElementById('doctor_id_display').value=id; loadSlots(); }
async function loadSlots(){
    const doctorId = document.getElementById('doctor_id').value;
    const date = document.getElementById('appointment_date').value;
    if(!doctorId || !date) return;
    const result = await fetch('<?= app_url('api/patient/get-slots.php') ?>?doctor_id=' + doctorId + '&date=' + date);
    const data = await result.json();
    document.getElementById('slots').innerHTML = data.slots.map(s => `<option value="${s}">${s}</option>`).join('') || '<option value="">No slot available</option>';
}
document.getElementById('searchBtn').addEventListener('click', loadDoctors);
document.getElementById('appointment_date').addEventListener('change', loadSlots);
loadDoctors();
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
