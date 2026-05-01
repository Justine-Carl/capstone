<?php
$sname = "localhost";
$unmae = "root";
$password = "";
$db_name = "smart_track_db";

$conn = mysqli_connect($sname, $unmae, $password, $db_name);

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>