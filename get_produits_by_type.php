<?php
header('Content-Type: application/json');

$conn = new mysqli("localhost", "root", "", "boulangerie");
$conn->set_charset("utf8");

$type = $_GET['type'] ?? '';

$data = [];

if ($type == 'Matières Premières' || $type == 'Boutique' || $type == 'Autres') {

    $stmt = $conn->prepare("
        SELECT 
            a.nom,
            IFNULL(SUM(e.stock),0) AS stock
        FROM articles a
        LEFT JOIN entrees e ON e.article_id = a.id
        WHERE a.categorie = ?
        GROUP BY a.id
        HAVING stock > 0
    ");

    $stmt->bind_param("s", $type);
    $stmt->execute();
    $res = $stmt->get_result();

    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }

} elseif ($type == 'Produits finis') {

    $res = $conn->query("
        SELECT nom, SUM(quantite) AS stock
        FROM produits
        WHERE categorie='fini'
        GROUP BY nom
        HAVING stock > 0
    ");

    while ($row = $res->fetch_assoc()) {
        $data[] = $row;
    }
}

echo json_encode($data);