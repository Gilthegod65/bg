<?php

$conn = new mysqli("localhost","root","","boulangerie");

if ($conn->connect_error) {
    die("Erreur connexion");
}

$conn->set_charset("utf8");

/* 🔹 récupérer uniquement les clients */
$sql = "SELECT nom, prenom, telephone1, telephone2 
        FROM partenaires 
        WHERE type_partenaire='Clients'
        ORDER BY nom ASC";

$result = $conn->query($sql);

$clients = [];

while($row = $result->fetch_assoc()){
    $clients[] = $row;
}

header('Content-Type: application/json');
echo json_encode($clients);

?>