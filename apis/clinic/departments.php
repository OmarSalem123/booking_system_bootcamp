<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("GET");

$stmt = $pdo->prepare("SELECT id, name, description FROM departments ORDER BY name");
$stmt->execute();

sendResponse(200, ["departments" => $stmt->fetchAll()]);