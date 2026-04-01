<?php
$host = "localhost";       // your database host
$user = "root";            // your database username
$pass = "";                // your database password
$db   = "findseat";        // your database name

$conn = new mysqli($host, $user, $pass, $db);

// Check DB connection
if ($conn->connect_error) {
    die(json_encode([
        "status" => false,
        "message" => "Database connection failed"
    ]));
}
?>
