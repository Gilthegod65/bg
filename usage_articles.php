<?php
$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur DB");

$cat = $_GET['cat'] ?? '';
$data = [];

switch ($cat) {

    case "matieres":
        // Matières Premières → récupérer depuis articles où categorie = 'Matières Premières'
        $q = $conn->query("SELECT nom FROM articles WHERE categorie='Matières Premières' ORDER BY nom");
        while($r = $q->fetch_assoc()){
            $data[] = $r['nom'];
        }
        break;

    case "produits":
        // Produits finis
        $q = $conn->query("SELECT nom FROM articles WHERE categorie='Produits finis' ORDER BY nom");
        while($r = $q->fetch_assoc()){
            $data[] = $r['nom'];
        }
        break;

    case "boutique":
        $q = $conn->query("SELECT nom FROM articles WHERE categorie='Boutique' ORDER BY nom");
        while($r = $q->fetch_assoc()){
            $data[] = $r['nom'];
        }
        break;

    case "autres":
        $q = $conn->query("SELECT nom FROM articles WHERE categorie='Autres' ORDER BY nom");
        while($r = $q->fetch_assoc()){
            $data[] = $r['nom'];
        }
        break;
}

echo json_encode($data);