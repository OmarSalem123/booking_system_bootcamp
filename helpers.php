<?php

function sendResponse($statusCode, $data) {
    http_response_code($statusCode);
    header("Content-Type: application/json");
    echo json_encode($data);
    exit;
}

function allowMethod($method) {
    if($_SERVER["REQUEST_METHOD"] !== $method) {
        sendResponse(405, ["message" => "only $method request allowed"]);
    }
}

function getInput() {
    $json = file_get_contents("php://input");
    $data = json_decode($json, true);

    return $data ?? [];
}

function getLoggedInUser($pdo) {
    $headers = getallheaders();
    $authHeader = $headers["Authorization"] ?? "";
    $token = str_replace("Bearer ", "", $authHeader);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE token = ? AND token_expires_at > NOW()");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if(!$user || $authHeader = "") {
        sendResponse(401, ["message" => "Unauthorized please login"]);
    }

    return $user;
}

function getValue($data, $key){
    $value = $data[$key] ?? "";

    return is_array($value) ? "" : trim($value);
}
function createUser($pdo, $data, $role) {
    $name = getValue($data, "name");
    $email = getValue($data, "email");
    $phone = getValue($data, "phone");
    $password = getValue($data, "password");

    if($name === "" || $email === "" || $password === "") {
        sendResponse(400, ["message" => "Name, email and password are required"]);
    }

    if(!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        sendResponse(400, ["message" => "email not valid"]);
    }

    if(strlen($password) < 8) {
        sendResponse(400, ["message" => "Password must be at least 8 charcters"]);
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);

    if($stmt->fetch()){
        sendResponse(400, ["message" => "email already in registered"]);
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    $stmt = $pdo->prepare("INSERT INTO users (name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$name, $email, $phone, $hashedPassword, $role]);

    return (int) $pdo->lastInsertId();
}

function findDoctor ($pdo, $id) {
    $stmt = $pdo->prepare(
        "SELECT doctors.*, users.name, departments.name AS department
        FROM doctors
        JOIN users ON users.id = doctors.user_id
        JOIN departments ON departments.id = doctors.department_id
        WHERE doctors.id = ? AND doctors.is_active = 1"
    );

    $stmt->execute([$id]);
    $doctor = $stmt->fetch();

    if(!$doctor){
        sendResponse(404, ["message" => "Doctor Not Found"]);
    }
    return $doctor;
}

function findAppointment($pdo, $id) {
    $stmt = $pdo->prepare("SELECT * FROM appointments WHERE id = ?");
    $stmt->execute([$id]);
    $appointment = $stmt->fetch();

    if(!$appointment){
        sendResponse(404, ["message" => "Appointment Not Found"]);
    }

    return $appointment;
}

function getAvailableTimes($pdo, $doctor, $date) {
    $stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE doctor_id = ? AND day = ?");
    $stmt->execute([$doctor["id"], date("l", strtotime($date))]);
    $schedule = $stmt->fetch();

    if(!$schedule){
        return [];
    }
    
    $stmt = $pdo->prepare(
        "SELECT start_time, end_time FROM appointments WHERE doctor_id = ? AND appointment_date = ? AND status != 'cancelled'"
    );
    $stmt->execute([$doctor["id"], $date]);
    $appointments = $stmt->fetchAll();

    $availableTimes = [];
    $durationInSeconds = $doctor["appointment_mins"] * 60;
    $start = strtotime($date . " " . $schedule["start_time"]);
    $end = strtotime($date . " " . $schedule["end_time"]);

    while($start + $durationInSeconds <= $end) {
        $endSlot = $start + $durationInSeconds;

        $isFree = $start > time();
        
        foreach($appointments as $appo) {
            $bookedStart = strtotime($date . " " . $appo["start_time"]);
            $bookedEnd = strtotime($date . " " . $appo["end_time"]);

            if($start < $bookedEnd && $endSlot > $bookedStart) {
                $isFree = false;
            }
        }

        if($isFree) {
            $availableTimes[] = date("H:i", $start);
        }

        $start = $endSlot;
    }

    return $availableTimes;
}

function validateDate($date) {
    $parsedDate = DateTime::createFromFormat("Y-m-d", $date);

    if(!$parsedDate || $parsedDate->format("Y-m-d") !== $date) {
        sendResponse(400, ["message" => "Date must be look like 2027-01-30"]);
    }
}

function requireRole($pdo, $role) {
    $user = getLoggedInUser($pdo);

    if($user["role"] !== $role) {
        sendResponse(403, ["message" => "Only a $role can do this"]);
    }

    return $user;
}

function isNumberBetween($value, $min, $max) {
    return filter_var($value, FILTER_VALIDATE_INT) !== false && $value >= $min && $value <= $max; 
}

function validateDoctor($pdo, $data) {
    $fee = getValue($data, "fee");
    $mins = getValue($data, "appointment_mins");
    $departmentId = getValue($data, "department_id");
    $bio = getValue($data, "bio");

    if(!is_numeric($fee) || $fee < 0 || $fee > 2000) {
        sendResponse(400, ["message" => "Consultation fee must be a number between 0 to 2000"]);
    }

    if(!isNumberBetween($mins, 10, 240)) {
        sendResponse(404, ["message" => "Appointment minutes must be between 10 and 240"]);
    }

    $stmt = $pdo->prepare("SELECT id from departments WHERE id = ?");
    $stmt->execute([$departmentId]);
    $department = $stmt->fetch();

    if(!$department) {
        sendResponse(404, ["message" => "Department not found"]);
    }

    return [
        "department_id" => $department["id"],
        "bio" => $bio,
        "fee" => $fee,
        "appointment_mins" => $mins
    ];
}

function lockDoctor($pdo, $doctorId) {
    $stmt = $pdo->prepare("SELECT id FROM doctors WHERE id = ? FOR UPDATE");
    $stmt->execute([$doctorId]);
    $stmt->fetch();
}

function getLoggdedInDoctor($pdo) {
    $user = requireRole($pdo, "doctor");

    $stmt = $pdo->prepare("SELECT * FROM doctors WHERE user_id = ? AND is_active = 1");
    $stmt->execute([$user["id"]]);
    $doctor = $stmt->fetch();

    if(!$doctor) {
        sendResponse(403, ["message" => "This doctor account is not active"]);
    }

    return $doctor;
}

function validateTime($time) {
    $parsedTime = DateTime::createFromFormat("H:i", $time);

    if(!$parsedTime || $parsedTime->format("H:i") !== $time){
        sendResponse(400, ["message" => "time must look like 09:30"]);
    }
}