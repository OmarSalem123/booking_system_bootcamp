<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("POST");

$user = getLoggedInUser($pdo);

$stmt = $pdo->prepare("UPDATE users SET token = NULL WHERE id = ?");
$stmt->execute([$user["id"]]);

sendResponse(200, ["message" => "logged out successfully"]);