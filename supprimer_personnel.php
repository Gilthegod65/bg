<?php
session_start();
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

if (!isset($_GET['id'])) {
    header("Location: personnels.php");
    exit();
}

$id = intval($_GET['id']);
$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur : ".$conn->connect_error);

// Récupérer la photo pour suppression
$res = $conn->prepare("SELECT photo FROM utilisateurs WHERE id=?");
$res->bind_param("i", $id);
$res->execute();
$photo = $res->get_result()->fetch_assoc()['photo'];
$res->close();

// Supprimer le personnel
$stmt = $conn->prepare("DELETE FROM utilisateurs WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();
$conn->close();

// Supprimer l'image du serveur
if ($photo && file_exists("uploads/".$photo)) {
    unlink("uploads/".$photo);
}

header("Location: personnels.php");
exit();
?>
