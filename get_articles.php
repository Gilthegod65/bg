<?php
$conn = new mysqli("localhost", "root", "", "boulangerie");
if($conn->connect_error) die("Erreur connexion DB");

$categorie = $_GET['categorie'] ?? '';
$categorie = $conn->real_escape_string($categorie);

$res = $conn->query("
    SELECT a.nom, a.prix_vente, IFNULL(SUM(e.stock),0) AS stock_total
    FROM articles a
    LEFT JOIN entrees e ON e.article_id = a.id
    WHERE a.categorie='$categorie'
    GROUP BY a.id
");

$articles = [];
while($row = $res->fetch_assoc()){
    $articles[] = $row;
}

header('Content-Type: application/json');
echo json_encode($articles);