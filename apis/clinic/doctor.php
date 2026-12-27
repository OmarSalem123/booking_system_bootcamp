<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("GET");

$doctor = findDoctor($pdo, getValue($_GET, "id"));


$stmt = $pdo->prepare("SELECT day, start_time, end_time FROM doctor_schedules WHERE doctor_id = ? ORDER BY day");
$stmt->execute([$doctor["id"]]);
$schedule = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT reviews.rating, reviews.comment, reviews.created_at FROM reviews
JOIN appointments ON appointments.id = reviews.appointment_id
WHERE appointments.doctor_id = ? 
ORDER BY reviews.id DESC LIMIT 10");

$stmt->execute([$doctor["id"]]);

sendResponse(200, [
    "id" => $doctor["id"],
    "name" => $doctor["name"],
    "department" => $doctor["department"],
    "bio" => $doctor["bio"],
    "fee" => $doctor["fee"],
    "appointment_mins" => $doctor["appointment_mins"],
    "schedule" => $schedule,
    "reviews" => $stmt->fetchAll()
]);