<?php 

$host = "localhost";
$dbname = "auth";
$user = "root";
$pass = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
} catch (PDOException $error) {
    http_response_code(500);
    header("Content-Type: application/json");
    echo json_encode(["message" => "Can not connect to database"]);
    exit;
}