<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("GET");

$user = getLoggedInUser($pdo);

sendResponse(200, [
    "id" => $user["id"],
    "name" => $user["name"],
    "email" => $user["email"],
    "phone" => $user["phone"],
    "role" => $user["role"],
    "ceated_at" => $user["created_at"]
]);

