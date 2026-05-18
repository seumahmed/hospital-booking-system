<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('receptionist');
require_once __DIR__ . '/../../model/AppointmentModel.php';
$data = request_data();
$billingId = (int)($data['billing_id'] ?? 0);
$method = trim($data['payment_method'] ?? '');
$allowed = ['cash', 'card', 'bkash', 'nagad', 'rocket'];
if ($billingId <= 0 || !in_array($method, $allowed, true)) {
    json_response(['success' => false, 'message' => 'Invalid request.'], 400);
}
$model = new AppointmentModel();
$ok = $model->markPaid($billingId, $method);
json_response(['success' => $ok, 'message' => $ok ? 'Payment processed.' : 'Failed to process payment.']);
?>
