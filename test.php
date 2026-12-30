<?php

echo "PHP is working!<br>";

if (!function_exists('mysqli_connect')) {
    die("MySQLi extension is not enabled!");
}

$conn = mysqli_connect(
    "127.0.0.1",
    "root",
    "",
    "reliefplus",
    3306
);

if (!$conn) {
    die("Database Error: " . mysqli_connect_error());
}

echo "MariaDB Connected Successfully!";

?>