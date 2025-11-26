<?php
session_start();

$host = 'localhost';
$user = 'root';
$pass = '';
$db = 'gym_system';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirectToLogin() {
    if (!isLoggedIn()) {
        header("Location: login.php");
        exit;
    }
}
?>