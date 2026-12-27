<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("DELETE");

requireRole($pdo, "admin");

$data = getInput();
$doctorId = getValue($data, "id");

$pdo->beginTransaction();
lockDoctor($pdo, $doctorId);
$doctor = findDoctor($pdo, $doctorId);

$stmt = $pdo->prepare("SELECT COUNT(*) FROM appointments WHERE doctor_id = ? AND appointment_date >= ? AND status IN ('pending', 'confirmed')");
$stmt->execute([$doctor["id"], date("Y-m-d")]);

if($stmt->fetchColumn() > 0){
    sendResponse(409, ["message" => "This doctor still has upcoming appointments"]);
}

$stmt = $pdo->prepare("UPDATE doctors SET is_active = 0 WHERE id = ?");
$stmt->execute([$doctor["id"]]);

$pdo->commit();

sendResponse(200, ["message" => "Doctor deleted successfully"]);