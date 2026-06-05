<?php
// inc/config.php
session_start();


$DB_HOST = '127.0.0.1';
$DB_NAME = 'boulangerie';
$DB_USER = 'root';
$DB_PASS = '';


try {
$pdo = new PDO("mysql:host=$DB_HOST;dbname=$DB_NAME;charset=utf8mb4", $DB_USER, $DB_PASS, [
PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
} catch (Exception $e) {
die('Erreur BD : ' . $e->getMessage());
}


function isLogged() {
return !empty($_SESSION['user_id']);
}


function requireLogin() {
if (!isLogged()) {
header('Location: index.php');
exit;
}
}