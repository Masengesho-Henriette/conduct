<?php
$host = 'localhost:3307';
$dbname = 'student_discipline';
$username = 'root'; // Replace with your MySQL username
$password = '';     // Replace with your MySQL password

$conn = new mysqli($host, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>