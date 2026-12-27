<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("POST");

$data = getInput();
$email = getValue($data, "email");
$password = $data["password"] ?? "";

if($email === "" || $password === "" || !is_string($password)) {
    sendResponse(400, ["message" => "Email and password are required"]);
}

$stmt = $pdo->prepare("SELECT * from users WHERE email = ?");
$stmt->execute([$email]);
$user = $stmt->fetch();

if(!$user || !password_verify($password, $user["password"])){
    sendResponse(401, ["message" => "Wrong email or password"]);
}

$token = bin2hex(random_bytes(32));

$stmt = $pdo->prepare("UPDATE users SET token = ?, token_expires_at = NOW() + INTERVAL 1 DAY WHERE id = ?");
$stmt->execute([$token, $user["id"]]);

sendResponse(200, ["message" => "Login successfully", "token" => $token]);