<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("POST");

requireRole($pdo, "admin");

$data = getInput();
$name = getValue($data, "name");
$description = getValue($data, "description");

if($name === "" || mb_strlen($name) > 100) {
    sendResponse(400, ["message" => "Name is required (100 characters max)"]);
}

$stmt = $pdo->prepare("SELECT id FROM departments WHERE name = ?");
$stmt->execute([$name]);

if($stmt->fetch()) {
    sendResponse(409, ["message" => "Department already exists"]);
}

$stmt = $pdo->prepare("INSERT INTO departments (name, description) VALUES (?, ?)");
$stmt->execute([$name, $description]);

sendResponse(201, ["message" => "Department created successfully", "id" => (int) $pdo->lastInsertId()]);
