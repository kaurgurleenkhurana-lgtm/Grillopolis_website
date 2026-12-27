
<?php
$host = "sql105.infinityfree.com";
$username = "if0_43788015";
$password = "XfKkWZfPCPGzm";
$database = "if0_43788015_grillopolis";

$connection = new mysqli($host, $username, $password, $database);

if ($connection->connect_error) {
    die("Database connection failed.");
}

$connection->set_charset("utf8mb4");

?>
