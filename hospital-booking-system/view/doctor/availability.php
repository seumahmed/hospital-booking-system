<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');
require_once __DIR__ . '/../../controller/DoctorController.php';
$controller = new DoctorController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'availability') { $message = $controller->saveAvailability($_POST); }
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'leave') { $message = $controller->addLeave($_POST); }
if (isset($_GET['delete_leave'])) { $message = $controller->deleteLeave($_GET['delete_leave']); }
$data = $controller->availabilityData();
$availability = [];
foreach ($data['availability'] as $row) { $availability[$row['day_of_week']] = $row; }
$days = ['Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$pageTitle = 'Doctor Availability';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Availability</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<form method="post" class="form-section mb-4">
    <input type="hidden" name="action" value="availability">
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Day</th><th>Available</th><th>Start</th><th>End</th><th>Slot Minutes</th></tr></thead><tbody>
    <?php foreach ($days as $day): $row = $availability[$day] ?? ['start_time'=>'09:00:00','end_time'=>'17:00:00','slot_duration_minutes'=>30,'is_available'=>0]; ?>
        <tr>
            <td><input type="hidden" name="day_of_week[]" value="<?= e($day) ?>"><?= e($day) ?></td>
            <td><input type="checkbox" name="is_available[<?= e($day) ?>]" <?= $row['is_available'] ? 'checked' : '' ?>></td>
            <td><input class="form-control" type="time" name="start_time[<?= e($day) ?>]" value="<?= e(substr($row['start_time'],0,5)) ?>"></td>
            <td><input class="form-control" type="time" name="end_time[<?= e($day) ?>]" value="<?= e(substr($row['end_time'],0,5)) ?>"></td>
            <td><input class="form-control" type="number" name="slot_duration_minutes[<?= e($day) ?>]" value="<?= e($row['slot_duration_minutes']) ?>"></td>
        </tr>
    <?php endforeach; ?>
    </tbody></table></div>
    <button class="btn btn-primary">Save Weekly Availability</button>
</form>
<div class="row g-4">
    <div class="col-md-5"><form method="post" class="form-section"><input type="hidden" name="action" value="leave"><h5>Add Leave Date</h5><label class="form-label">Date</label><input class="form-control mb-2" type="date" name="leave_date" required><label class="form-label">Reason</label><input class="form-control mb-3" name="reason"><button class="btn btn-warning">Add Leave</button></form></div>
    <div class="col-md-7"><div class="card p-3"><h5>Leave Dates</h5><table class="table"><tbody><?php foreach ($data['leaves'] as $leave): ?><tr><td><?= e($leave['leave_date']) ?></td><td><?= e($leave['reason']) ?></td><td><a class="btn btn-sm btn-outline-danger" href="?delete_leave=<?= e($leave['id']) ?>">Remove</a></td></tr><?php endforeach; ?></tbody></table></div></div>
</div>
<?php include __DIR__ . '/../layout/footer.php'; ?>
