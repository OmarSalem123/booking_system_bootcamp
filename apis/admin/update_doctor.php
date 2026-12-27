<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("PATCH");

requireRole($pdo, "admin");

$data = getInput();
$oldDoctor = findDoctor($pdo, getValue($data, "id"));

$doctor = validateDoctor($pdo, $data);

$stmt = $pdo->prepare("UPDATE doctors SET department_id = ?, bio = ?, fee = ?, appointment_mins = ? WHERE id = ?");
$stmt->execute([
    $doctor["department_id"],
    $doctor["bio"],
    $doctor["fee"],
    $doctor["appointment_mins"],
    $oldDoctor["id"],
]);

sendResponse(200, ["message" => "Doctor updated succesfully"]);