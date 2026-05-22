<?php
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'doctor_apppointment_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Create database connection
try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Check if user is doctor
function isDoctor() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'doctor';
}

// Check if user is patient
function isPatient() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'patient';
}

// Redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../login.php");
        exit();
    }
}

// Redirect if not admin
function requireAdmin() {
    if (!isAdmin()) {
        header("Location: ../index.php");
        exit();
    }
}

// Redirect if not doctor
function requireDoctor() {
    if (!isDoctor()) {
        header("Location: ../index.php");
        exit();
    }
}

// Redirect if not patient
function requirePatient() {
    if (!isPatient()) {
        header("Location: ../index.php");
        exit();
    }
}
?>