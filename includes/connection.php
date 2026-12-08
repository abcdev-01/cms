<?php
$host = "localhost";
$port = "5432";
$dbname = "cms_db";
$user = "postgres";
$password = "sembe";  

$conn = @pg_connect("host=localhost port=5432 dbname=YOUR_DB user=YOUR_USER password=YOUR_PASS");
if ($conn === false) {
    $err = error_get_last();
    die('DB connection failed: ' . ($err['message'] ?? 'unknown error'));
}