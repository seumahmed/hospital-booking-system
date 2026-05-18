<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');

require_once __DIR__ . '/../../controller/DoctorController.php';

$controller = new DoctorController();
$data = $controller->consultationData();

$pageTitle = 'Consultation Notes';

include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>

<h2 class="mb-4">Consultation Notes</h2>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card p-3">
            <h5>Eligible Appointments</h5>

            <div class="list-group">
                <?php if (empty($data['appointments'])): ?>
                    <div class="text-muted">No appointment found for this doctor.</div>
                <?php endif; ?>

                <?php foreach ($data['appointments'] as $a): ?>
                    <button 
                        type="button"
                        class="list-group-item list-group-item-action choose-appt"
                        data-id="<?= e($a['id']) ?>"
                        data-patient="<?= e($a['patient_id']) ?>"
                        data-name="<?= e($a['patient_name']) ?>"
                    >
                        <?= e($a['appointment_date']) ?>
                        <?= e(substr($a['appointment_time'], 0, 5)) ?>
                        —
                        <?= e($a['patient_name']) ?>
                        (<?= e($a['status']) ?>)
                    </button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <form class="form-section" id="consultForm">
            <h5 id="formTitle">Select an appointment</h5>

            <input type="hidden" name="appointment_id" id="appointment_id">
            <input type="hidden" name="patient_id" id="patient_id">

            <div class="mb-3">
                <label class="form-label">Symptoms</label>
                <textarea class="form-control" name="symptoms" required></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Diagnosis</label>
                <textarea class="form-control" name="diagnosis" required></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Prescription</label>
                <textarea class="form-control" name="prescription" required></textarea>
            </div>

            <div class="mb-3">
                <label class="form-label">Follow-up Date</label>
                <input type="date" class="form-control" name="follow_up_date">
            </div>

            <button type="submit" class="btn btn-primary">Save Consultation</button>
        </form>

        <div class="card p-3 mt-4">
            <h5>Patient History</h5>
            <div id="historyBox" class="text-muted">No patient selected.</div>
        </div>
    </div>
</div>

<script>
const appointmentInput = document.getElementById('appointment_id');
const patientInput = document.getElementById('patient_id');
const formTitle = document.getElementById('formTitle');
const historyBox = document.getElementById('historyBox');

document.querySelectorAll('.choose-appt').forEach(function(btn) {
    btn.addEventListener('click', async function() {
        document.querySelectorAll('.choose-appt').forEach(function(item) {
            item.classList.remove('active');
        });

        btn.classList.add('active');

        appointmentInput.value = btn.dataset.id;
        patientInput.value = btn.dataset.patient;
        formTitle.innerText = 'Consultation for ' + btn.dataset.name;

        try {
            const response = await fetch('<?= app_url('api/doctor/get-history.php') ?>?patient_id=' + encodeURIComponent(btn.dataset.patient));
            const result = await response.json();

            if (result.history && result.history.length > 0) {
                historyBox.innerHTML = result.history.map(function(h) {
                    return `
                        <div class="border-bottom pb-2 mb-2">
                            <strong>${h.appointment_date}</strong><br>
                            Diagnosis: ${h.diagnosis}<br>
                            Prescription: ${h.prescription}
                        </div>
                    `;
                }).join('');
            } else {
                historyBox.innerHTML = 'No previous history with this doctor.';
            }
        } catch (error) {
            historyBox.innerHTML = 'Could not load patient history.';
        }
    });
});

document.getElementById('consultForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    if (!appointmentInput.value) {
        alert('Please click/select an appointment from the left side first.');
        return;
    }

    const formData = new FormData(e.target);
    const payload = Object.fromEntries(formData.entries());

    try {
        const response = await fetch('<?= app_url('api/doctor/save-consultation.php') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const result = await response.json();
        alert(result.message);

        if (result.success) {
            window.location.reload();
        }
    } catch (error) {
        alert('Server error while saving consultation.');
    }
});
</script>

<?php include __DIR__ . '/../layout/footer.php'; ?>