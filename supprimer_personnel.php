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

$type = $_GET['type'] ?? 'user';

$table = ($type === 'admin')
    ? 'administrateur'
    : 'utilisateurs';

$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur : ".$conn->connect_error);

/* 🔥 ICI : protection */
if ($id == $_SESSION['utilisateur_id']) {
    die("Vous ne pouvez pas supprimer votre propre compte.");
}

/* ✅ 1. RÉCUPÉRER LA PHOTO (ICI C'EST LE BON ENDROIT) */
$stmt = $conn->prepare("SELECT photo FROM $table WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$data = $result->fetch_assoc();
$photo = $photo = $data['photo'] ?? null;
$stmt->close();

/* 🗑️ 2. SUPPRESSION EN BASE */
$stmt = $conn->prepare("DELETE FROM $table WHERE id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$stmt->close();

$conn->close();

/* 🖼️ 3. SUPPRESSION IMAGE */
if ($photo && file_exists("uploads/".$photo)) {
    unlink("uploads/".$photo);
}

header("Location: personnels.php");
exit();
?>