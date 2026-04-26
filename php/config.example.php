<?php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_username');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'uber-ceuillette');

function getConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        die("Connexion échouée: " . $conn->connect_error);
    }
    $conn->set_charset("utf8");
    return $conn;
}

session_start();

function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_type']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../index.php");
        exit();
    }
}

function requireAgriculteur() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'agriculteur') {
        header("Location: ../index.php");
        exit();
    }
}

function requireOuvrier() {
    requireLogin();
    if ($_SESSION['user_type'] !== 'ouvrier') {
        header("Location: ../index.php");
        exit();
    }
}

function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}
?>