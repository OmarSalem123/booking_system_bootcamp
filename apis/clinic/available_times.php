<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("GET");

$date = getValue($_GET, "date");
validateDate($date);
$doctor = findDoctor($pdo, getValue($_GET, "doctor_id"));

sendResponse(200, [
    "doctor" => $doctor["name"],
    "date" => $date,
    "available_times" => getAvailableTimes($pdo, $doctor, $date)
]);