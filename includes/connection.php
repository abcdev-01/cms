<?php
$host = "localhost";
$port = "5432";
$dbname = "cms_db";
$user = "postgres";
$password = "sembe";  // Change this

$conn = pg_connect("host=$host port=$port dbname=$dbname user=$user password=$password");
if (!$conn) {
    die("Database connection failed: " . pg_last_error());
}
?>