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
    $authHeader = $headers["Authorization" ?? ""];
    $token = str_replace("Bearer ", "", $authHeader);

    $stmt = $pdo->prepare("SELECT * FROM users WHERE token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch();

    if(!$user || $authHeader = "") {
        sendResponse(401, ["message" => "Unauthorized please login"]);
    }

    return $user;
}