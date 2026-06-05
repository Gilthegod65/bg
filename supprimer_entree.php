<?php
session_start();
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// Connexion à la base
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// Vérifier l’ID
if (!isset($_GET['id']) || empty($_GET['id'])) {
    die("ID invalide.");
}

$id = intval($_GET['id']);

// Supprimer l'entrée
$sql = $conn->prepare("DELETE FROM entrees WHERE id = ?");
$sql->bind_param("i", $id);
$sql->execute();

$conn->close();

// Retour à la liste
header("Location: entree.php?msg=supprime");
exit();
?>
