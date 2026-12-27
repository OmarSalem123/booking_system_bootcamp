<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("POST");

requireRole($pdo, "admin");

$data = getInput();
$doctor = validateDoctor($pdo, $data);

$pdo->beginTransaction();

$userId = createUser($pdo, $data, "doctor");

$stmt = $pdo->prepare("INSERT INTO doctors (department_id, user_id, bio, fee, appointment_mins) VALUES (?, ?, ?, ?, ?)");
$stmt->execute([
    $doctor["department_id"],
    $userId,
    $doctor["bio"],
    $doctor["fee"],
    $doctor["appointment_mins"]
]);

$doctorId = (int) $pdo->lastInsertId();

$pdo->commit();
sendResponse(201, ["message" => "Doctor created successfully", "id" => $doctorId]);