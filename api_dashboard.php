<?php
session_start();

$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) {
    die(json_encode(["error" => "DB error"]));
}

// ================= STATS =================
$totalProduits = $conn->query("SELECT SUM(quantite) total FROM produits")->fetch_assoc()['total'] ?? 0;
$totalVentes   = $conn->query("SELECT SUM(prix * quantite) AS chiffre FROM ventes")->fetch_assoc()['chiffre'] ?? 0;

$beneficeTotal = $conn->query("
    SELECT SUM((v.prix_vente - e.prix_achat) * v.quantite) AS benefice
    FROM ventes v
    JOIN articles a 
        ON a.nom COLLATE utf8mb4_unicode_ci = v.produit COLLATE utf8mb4_unicode_ci
    JOIN entrees e 
        ON e.article_id = a.id
")->fetch_assoc()['benefice'] ?? 0;

// ================= PRODUITS RÉCENTS =================
$produits = [];
$res = $conn->query("
    SELECT 
        a.nom AS produit,
        e.quantite,
        e.prix_achat,
        e.prix_vente,
        COALESCE(e.stock, e.quantite) AS stock,  -- Si stock null, utiliser quantité
        COALESCE(e.stock_min, 0) AS stock_min
    FROM entrees e
    JOIN articles a ON e.article_id = a.id
    ORDER BY e.date_entree DESC
    LIMIT 5
");

while ($r = $res->fetch_assoc()) {
    $produits[] = $r;
}

// ================= VENTES RÉCENTES =================
$ventes = [];
$res = $conn->query("
    SELECT produit, quantite, (prix * quantite) AS total, date_vente
    FROM ventes
    ORDER BY date_vente DESC
    LIMIT 5
");

while ($r = $res->fetch_assoc()) {
    $ventes[] = $r;
}

echo json_encode([
    "totalProduits" => $totalProduits,
    "totalVentes"   => $totalVentes,
    "beneficeTotal" => $beneficeTotal,
    "produits"      => $produits,
    "ventes"        => $ventes
]);