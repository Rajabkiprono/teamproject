<?php
$conn = mysqli_connect("localhost", "root", "", "casms");

if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}
?>