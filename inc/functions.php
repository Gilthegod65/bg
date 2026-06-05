<?php
// inc/functions.php
require_once __DIR__ . '/config.php';


function getUserById($id) {
global $pdo;
$stmt = $pdo->prepare('SELECT id, nom, email, role, photo FROM utilisateurs WHERE id = ?');
$stmt->execute([$id]);
return $stmt->fetch();
}