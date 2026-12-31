<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("POST");

$doctor = getLoggdedInDoctor($pdo);

$schedule = getInput()["schedule"] ?? null;
if(!is_array($schedule)) {
    sendResponse(400, ["message" => "Schedule must be a list of days"]);
}

$allDays = ["Sunday", "Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday"];
$usedDays = [];

foreach($schedule as $row) {
    $row = is_array($row) ? $row : [];
    $day = getValue($row, "day");
    $startTime = getValue($row, "start_time");
    $endTime = getValue($row, "end_time");

   if(!in_array($day, $allDays) || in_array($day, $usedDays)) {
    sendResponse(400, ["message" => "Every day must be correct, like Sunday, and used only once"]);
   } 

   validateTime($startTime);
   validateTime($endTime);

   if($startTime >= $endTime) {
    sendResponse(400, ["message" => "End time must be after start time"]);
   }

   $usedDays[] = $day;
}

$pdo->beginTransaction();

$stmt = $pdo->prepare("DELETE FROM doctor_schedules WHERE doctor_id = ?");
$stmt->execute([$doctor["id"]]);

$stmt = $pdo->prepare("INSERT INTO doctor_schedules (doctor_id, day, start_time, end_time) VALUES (?, ?, ?, ?)");
$stmt->execute([
    $doctor["id"],
    getValue($row, "day"),
    getValue($row, "start_time"),
    getValue($row, "end_time")
]);

$pdo->commit();

sendResponse(200, ["message" => "Schedule saved successfully"]);