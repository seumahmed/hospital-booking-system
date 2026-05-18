<?php
require_once __DIR__ . '/../../includes/auth-check.php';
require_login('doctor');

require_once __DIR__ . '/../../config/database.php';

$data = request_data();

$appointmentId = isset($data['appointment_id']) ? (int)$data['appointment_id'] : 0;
$symptoms = trim($data['symptoms'] ?? '');
$diagnosis = trim($data['diagnosis'] ?? '');
$prescription = trim($data['prescription'] ?? '');
$followUpDate = trim($data['follow_up_date'] ?? '');

if ($appointmentId <= 0) {
    json_response([
        'success' => false,
        'message' => 'Please select an appointment first.'
    ], 400);
}

if ($symptoms === '' || $diagnosis === '' || $prescription === '') {
    json_response([
        'success' => false,
        'message' => 'Symptoms, diagnosis, and prescription are required.'
    ], 400);
}

if ($followUpDate === '') {
    $followUpDate = null;
}

$db = new DBConnection();
$conn = $db->connect();

$userId = current_user_id();

/*
    Step 1: Find the currently logged-in doctor's doctor_id.
*/
$doctorStmt = $conn->prepare("
    SELECT d.id AS doctor_id, u.name AS doctor_name
    FROM doctors d
    INNER JOIN users u ON u.id = d.user_id
    WHERE d.user_id = ?
    LIMIT 1
");
$doctorStmt->bind_param("i", $userId);
$doctorStmt->execute();
$doctor = $doctorStmt->get_result()->fetch_assoc();

if (!$doctor) {
    json_response([
        'success' => false,
        'message' => 'Doctor profile not found for this logged-in user.'
    ], 404);
}

$doctorId = (int)$doctor['doctor_id'];

/*
    Step 2: Find appointment that belongs to this doctor.
*/
$appointmentStmt = $conn->prepare("
    SELECT 
        a.id,
        a.patient_id,
        a.doctor_id,
        a.status,
        d.consultation_fee
    FROM appointments a
    INNER JOIN doctors d ON d.id = a.doctor_id
    WHERE a.id = ?
      AND a.doctor_id = ?
    LIMIT 1
");
$appointmentStmt->bind_param("ii", $appointmentId, $doctorId);
$appointmentStmt->execute();
$appointment = $appointmentStmt->get_result()->fetch_assoc();

if (!$appointment) {
    json_response([
        'success' => false,
        'message' => 'Appointment not found for this doctor. Selected appointment ID: ' . $appointmentId . ', logged-in doctor ID: ' . $doctorId
    ], 404);
}

$patientId = (int)$appointment['patient_id'];
$fee = (float)$appointment['consultation_fee'];

$conn->begin_transaction();

try {
    /*
        Step 3: Check if consultation already exists.
        If yes, update it. If no, insert new note.
    */
    $checkStmt = $conn->prepare("
        SELECT id 
        FROM consultation_notes 
        WHERE appointment_id = ? 
        LIMIT 1
    ");
    $checkStmt->bind_param("i", $appointmentId);
    $checkStmt->execute();
    $existing = $checkStmt->get_result()->fetch_assoc();

    if ($existing) {
        $noteId = (int)$existing['id'];

        $updateNote = $conn->prepare("
            UPDATE consultation_notes
            SET symptoms = ?, 
                diagnosis = ?, 
                prescription = ?, 
                follow_up_date = ?
            WHERE id = ?
        ");
        $updateNote->bind_param(
            "ssssi",
            $symptoms,
            $diagnosis,
            $prescription,
            $followUpDate,
            $noteId
        );
        $updateNote->execute();
    } else {
        $insertNote = $conn->prepare("
            INSERT INTO consultation_notes
            (appointment_id, doctor_id, patient_id, symptoms, diagnosis, prescription, follow_up_date, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $insertNote->bind_param(
            "iiissss",
            $appointmentId,
            $doctorId,
            $patientId,
            $symptoms,
            $diagnosis,
            $prescription,
            $followUpDate
        );
        $insertNote->execute();
    }

    /*
        Step 4: Mark appointment as completed.
    */
    $updateAppointment = $conn->prepare("
        UPDATE appointments
        SET status = 'completed'
        WHERE id = ?
          AND doctor_id = ?
    ");
    $updateAppointment->bind_param("ii", $appointmentId, $doctorId);
    $updateAppointment->execute();

    /*
        Step 5: Create billing if not already created.
    */
    $billCheck = $conn->prepare("
        SELECT id 
        FROM billing 
        WHERE appointment_id = ? 
        LIMIT 1
    ");
    $billCheck->bind_param("i", $appointmentId);
    $billCheck->execute();
    $existingBill = $billCheck->get_result()->fetch_assoc();

    if (!$existingBill) {
        $insertBill = $conn->prepare("
            INSERT INTO billing
            (appointment_id, patient_id, amount, payment_method, payment_status, paid_at)
            VALUES (?, ?, ?, 'cash', 'pending', NULL)
        ");
        $insertBill->bind_param("iid", $appointmentId, $patientId, $fee);
        $insertBill->execute();
    }

    $conn->commit();

    json_response([
        'success' => true,
        'message' => 'Consultation saved successfully and appointment marked as completed.'
    ]);
} catch (Throwable $e) {
    $conn->rollback();

    json_response([
        'success' => false,
        'message' => 'Consultation save failed: ' . $e->getMessage()
    ], 500);
}