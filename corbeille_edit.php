<?php
$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur DB");
function h($v){ return htmlspecialchars($v); }

if(!isset($_GET['id'])){
    die("ID manquant");
}

$id = (int)$_GET['id'];

/* récupérer les données */
$stmt = $conn->prepare("SELECT * FROM corbeille WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$res = $stmt->get_result();
$data = $res->fetch_assoc();

if(!$data){
    die("Article introuvable");
}

/* UPDATE */
if($_SERVER['REQUEST_METHOD']=="POST"){

$stmt = $conn->prepare("
UPDATE corbeille 
SET categorie=?, article=?, auteur=?, commentaire=?
WHERE id=?
");

$stmt->bind_param(
"ssssi",
$_POST['categorie'],
$_POST['article'],
$_POST['auteur'],
$_POST['commentaire'],
$id
);

$stmt->execute();

header("Location: corbeille.php");
exit;
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<script src="https://cdn.tailwindcss.com"></script>
<title>Modifier</title>
</head>

<body class="bg-gray-100 p-10">

<div class="bg-white p-6 rounded shadow w-96">

<h2 class="text-lg font-bold mb-4">Modifier l'article</h2>

<form method="post" class="space-y-3">

<input type="text" name="categorie"
value="<?=h($data['categorie'])?>"
class="border p-2 w-full">

<input type="text" name="article"
value="<?=h($data['article'])?>"
class="border p-2 w-full">

<input type="text" name="auteur"
value="<?=h($data['auteur'])?>"
class="border p-2 w-full">

<textarea name="commentaire"
class="border p-2 w-full"><?=h($data['commentaire'])?></textarea>

<button class="bg-blue-600 text-white px-4 py-2 rounded">
Modifier
</button>

</form>

</div>

</body>
</html>