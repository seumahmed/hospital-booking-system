<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('admin');
require_once __DIR__ . '/../../controller/AdminController.php';
$controller = new AdminController();
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'receptionist') { $message = $controller->addReceptionist($_POST); }
$data = $controller->usersData();
$pageTitle = 'Admin Users';
include __DIR__ . '/../layout/header.php';
include __DIR__ . '/../layout/sidebar.php';
?>
<h2 class="mb-4">Users</h2>
<?php if ($message): ?><div class="alert alert-info"><?= e($message) ?></div><?php endif; ?>
<form method="post" class="form-section row g-2 mb-4"><input type="hidden" name="action" value="receptionist"><h5>Create Receptionist Account</h5><div class="col-md-3"><input class="form-control" name="name" placeholder="Name" required></div><div class="col-md-3"><input class="form-control" type="email" name="email" placeholder="Email" required></div><div class="col-md-3"><input class="form-control" name="password" placeholder="Password default reception123"></div><div class="col-md-2"><input class="form-control" name="phone" placeholder="Phone"></div><div class="col-md-1"><button class="btn btn-primary">Add</button></div></form>
<div class="card p-3"><table class="table align-middle"><thead><tr><th>ID</th><th>Name</th><th>Email</th><th>Phone</th><th>Role</th><th>Active</th><th>Action</th></tr></thead><tbody><?php foreach ($data['users'] as $u): ?><tr><td><?= e($u['id']) ?></td><td><?= e($u['name']) ?></td><td><?= e($u['email']) ?></td><td><?= e($u['phone']) ?></td><td><?= e($u['role']) ?></td><td><?= e($u['is_active'] ? 'Yes':'No') ?></td><td><button class="btn btn-sm btn-warning toggle-user" data-id="<?= e($u['id']) ?>">Toggle</button> <button class="btn btn-sm btn-danger delete-user" data-id="<?= e($u['id']) ?>">Delete</button></td></tr><?php endforeach; ?></tbody></table></div>
<script>
document.querySelectorAll('.toggle-user').forEach(btn => btn.addEventListener('click', async () => { const r = await postJSON('<?= app_url('api/admin/toggle-status.php') ?>', {user_id: btn.dataset.id}); alert(r.message); if(r.success) location.reload(); }));
document.querySelectorAll('.delete-user').forEach(btn => btn.addEventListener('click', async () => { if(!confirm('Delete this user?')) return; const r = await postJSON('<?= app_url('api/admin/delete-user.php') ?>', {user_id: btn.dataset.id}); alert(r.message); if(r.success) location.reload(); }));
</script>
<?php include __DIR__ . '/../layout/footer.php'; ?>
