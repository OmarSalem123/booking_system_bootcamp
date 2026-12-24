<?php

require "../database.php";
require "../helpers.php";

allowMethod("POST");

$data = getInput();
$name = trim($data["name"] ?? "");
$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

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

$stmt = $pdo->prepare("INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
$stmt->execute([$name, $email, $hashedPassword]);

sendResponse(201, ["message" => "User registered successfully"]);