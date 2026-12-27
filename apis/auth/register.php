<?php

require "../../database.php";
require "../../helpers.php";

allowMethod("POST");

$id = createUser($pdo, getInput(), "patient");

sendResponse(201, ["message" => "Registered successfully", "id" => $id]);