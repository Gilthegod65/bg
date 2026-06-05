<?php

$conn = new mysqli("localhost","root","","boulangerie");

$type = $_GET['type'] ?? '';

$stmt = $conn->prepare("
SELECT nom, prenom
FROM partenaires
WHERE type_partenaire=?
ORDER BY nom ASC
");

$stmt->bind_param("s",$type);

$stmt->execute();

$res = $stmt->get_result();

$data = [];

while($row = $res->fetch_assoc()){
$data[] = $row;
}

echo json_encode($data);