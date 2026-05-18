<?php
// includes/functions.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Change this only if you rename the folder inside htdocs.
if (!defined('APP_BASE')) {
    define('APP_BASE', '/hospital-booking-system/');
}

function app_url(string $path = ''): string {
    return APP_BASE . ltrim($path, '/');
}

function redirect_to(string $path): void {
    header('Location: ' . app_url($path));
    exit;
}

function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function is_logged_in(): bool {
    return isset($_SESSION['user']) && is_array($_SESSION['user']) && !empty($_SESSION['user']['id']);
}

function current_user(): ?array {
    return is_logged_in() ? $_SESSION['user'] : null;
}

function current_user_id(): int {
    return is_logged_in() ? (int)$_SESSION['user']['id'] : 0;
}

function current_user_role(): string {
    return is_logged_in() ? strtolower(trim((string)$_SESSION['user']['role'])) : '';
}

function require_login(?string $role = null): void {
    if (!is_logged_in()) {
        redirect_to('login.php');
    }
    if ($role !== null && current_user_role() !== strtolower(trim($role))) {
        http_response_code(403);
        echo 'Access denied. This page is only for ' . e($role) . ' users.';
        exit;
    }
}

function require_role(string $role): void {
    require_login($role);
}

function set_flash(string $message, string $type = 'info'): void {
    $_SESSION['flash'] = ['message' => $message, 'type' => $type];
}

function flash(): string {
    if (empty($_SESSION['flash'])) {
        return '';
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    $type = e($flash['type'] ?? 'info');
    $message = e($flash['message'] ?? '');
    return '<div class="alert alert-' . $type . '">' . $message . '</div>';
}

function request_data(): array {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $raw = file_get_contents('php://input');
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
    if (!empty($_POST)) {
        return $_POST;
    }
    $raw = file_get_contents('php://input');
    parse_str($raw, $parsed);
    return is_array($parsed) ? $parsed : [];
}

function json_response(array $data, int $status = 200): void {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function upload_profile_picture(string $fieldName): ?string {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception('Profile picture upload failed.');
    }
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/gif' => 'gif', 'image/webp' => 'webp'];
    $tmp = $_FILES[$fieldName]['tmp_name'];
    $mime = mime_content_type($tmp);
    if (!isset($allowed[$mime])) {
        throw new Exception('Only JPG, PNG, GIF, or WEBP profile pictures are allowed.');
    }
    if ($_FILES[$fieldName]['size'] > 2 * 1024 * 1024) {
        throw new Exception('Profile picture must be 2 MB or smaller.');
    }
    $uploadDir = __DIR__ . '/../uploads/profile_pics/';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0775, true);
    }
    $fileName = uniqid('profile_', true) . '.' . $allowed[$mime];
    $destination = $uploadDir . $fileName;
    if (!move_uploaded_file($tmp, $destination)) {
        throw new Exception('Could not save profile picture.');
    }
    return 'uploads/profile_pics/' . $fileName;
}
?>
