<?php
session_start();
require_once 'verifier_permission.php';
function h($val, $default = "") {
    return htmlspecialchars($val ?? $default, ENT_QUOTES | ENT_SUBSTITUTE, "UTF-8");
}
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur DB");

// ✅ Récupération du logo
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

// ✅ Récupération des infos utilisateur
$utilisateur_id = $_SESSION['utilisateur_id'];

$user = null;

/* Recherche dans utilisateurs */
$stmt = $conn->prepare("
    SELECT nom, role, photo
    FROM utilisateurs
    WHERE id = ?
");
$stmt->bind_param("i", $utilisateur_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

/* Si non trouvé, recherche dans administrateur */
if (!$user) {

    $stmt = $conn->prepare("
        SELECT nom, role, photo
        FROM administrateur
        WHERE id = ?
    ");

    $stmt->bind_param("i", $utilisateur_id);
    $stmt->execute();
    $user = $stmt->get_result()->fetch_assoc();
}

/* Valeurs par défaut */
if (!$user) {
    $user = [
        'nom' => 'Utilisateur',
        'role' => 'Inconnu',
        'photo' => ''
    ];
}

$userPhoto = !empty($user['photo'])
    ? "uploads/" . $user['photo']
    : "assets/logo.png";


// 🔹 Liste des agents
$agents = $conn->query("
    SELECT id, nom, prenom
    FROM partenaires
    WHERE type_partenaire = 'Agents travailleurs'
    ORDER BY nom ASC
");

// ================= UPDATE =================
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_id"])) {

    $stmt = $conn->prepare("
        UPDATE corbeille 
        SET categorie=?, article=?, auteur=?, commentaire=?, quantite=?
        WHERE id=?
    ");

        $stmt->bind_param(
        "ssssii",
        $_POST['edit_categorie'],
        $_POST['edit_article'],
        $_POST['edit_auteur'],
        $_POST['edit_commentaire'],
        $_POST['edit_quantite'],
        $_POST['edit_id']
    );

    $stmt->execute();
}


// ================= AJOUT =================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $stmt = $conn->prepare("
        INSERT INTO corbeille (categorie,article,auteur,commentaire,quantite)
        VALUES (?,?,?,?,?)
    ");

       $stmt->bind_param(
        "ssssi",
        $_POST['categorie'],
        $_POST['article'],
        $_POST['auteur'],
        $_POST['commentaire'],
        $_POST['quantite']
    );
    $stmt->execute();
}

// ================= DELETE =================
if (isset($_GET['delete'])) {
    $id=(int)$_GET['delete'];
    $conn->query("DELETE FROM corbeille WHERE id=$id");
}

// ================= FILTRE =================
$filtre = $_GET['auteur'] ?? '';

if($filtre){
    $stmt = $conn->prepare("SELECT * FROM corbeille WHERE auteur=? ORDER BY id DESC");
    $stmt->bind_param("s",$filtre);
    $stmt->execute();
    $rows = $stmt->get_result();
} else {
    $rows = $conn->query("
SELECT 
corbeille.*,
partenaires.type_partenaire
FROM corbeille
LEFT JOIN partenaires
ON corbeille.auteur = CONCAT(partenaires.nom,' ',partenaires.prenom)
ORDER BY corbeille.id DESC
");
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<script src="https://cdn.tailwindcss.com"></script>
<title>Corbeille </title>
</head>

<body class="bg-gray-50">
<div class="flex">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">

<header class="flex items-center justify-between mb-6 bg-white p-3 rounded shadow-sm">
        <div class="flex items-center gap-2">
            <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded">
            <h2 class="text-xl font-semibold text-gray-800">
           <?= htmlspecialchars($nomEntreprise) ?> — 🗑 Articles gatés / CorbeilleCorbeille
            </h2>
        </div>
        <div class="flex items-center gap-2">


            <div class="text-right">
                <div class="font-medium text-sm"><?= htmlspecialchars($user['nom']); ?></div>
                <div class="text-xs text-gray-500"><?= htmlspecialchars($user['role']); ?></div>
            </div>
            <img src="<?= htmlspecialchars($userPhoto); ?>" alt="user" class="w-8 h-8 rounded-full object-cover">
        </div>
     
    </header>

<!-- <h2 class="text-xl font-bold mb-4">Article / Corbeille</h2> -->

<!-- ================= FORM ================= -->
<div class="bg-white p-4 rounded shadow mb-6">
<form method="post" class="grid md:grid-cols-4 gap-3">

<select name="categorie" id="categorie"
class="border p-2 rounded" required>
<option value="">Catégorie</option>
<option value="matieres">Matières Premières</option>
<option value="produits">Produits finis</option>
<option value="boutique">Boutique</option>
<option value="autres">Autres</option>
</select>

<select name="article" id="articleSelect"
class="border p-2 rounded" required>
<option value="">-- Choisir Article --</option>
</select>

<!-- TYPE -->
<select id="typeAuteur" class="border p-2 rounded">
    <option value="">-- Gâté par qui ? --</option>
    <option value="Agents travailleurs">Agents travailleurs</option>
    <option value="Fournisseurs">Fournisseurs</option>
</select>

<!-- NOM -->
<select name="auteur" id="nomAuteur"
class="border p-2 rounded" required>
<option value="">Nom et prénom</option>
</select>

<input type="number" name="quantite"
placeholder="Quantité"
class="border p-2 rounded" min="1" required>

<input type="text" name="commentaire"
placeholder="Commentaire"
class="border p-2 rounded" required>

<button class="bg-red-600 text-white px-4 rounded">
Ajouter
</button>

</form>
</div>

<!-- ================= TABLE ================= -->
<div class="bg-white p-4 rounded shadow">

    <!-- FILTRE -->
<div class="bg-white p-3 rounded shadow mb-3">

<form method="get" class="flex gap-2">

<select name="auteur" class="border p-2 rounded">
<option value="">Filtrer par : Par qui ?</option>

<option value="Agents travailleurs"
<?= ($filtre=="Agents travailleurs")?'selected':'' ?>>
Agents travailleurs
</option>

<option value="Fournisseurs"
<?= ($filtre=="Fournisseurs")?'selected':'' ?>>
Fournisseurs
</option>

</select>

<button class="bg-blue-600 text-white px-4 rounded">
Filtrer
</button>


</form>

</div>

<table class="w-full text-sm border border-gray-200">

<thead class="bg-gray-100">
<tr class="text-left">

<th class="p-3 border">Catégorie</th>
<th class="p-3 border">Article</th>
<th class="p-3 border">Gâté par qui ?</th>
<th class="p-3 border">Nom et prénom</th>
<th class="p-3 border">Quantité</th>
<th class="p-3 border">Commentaire</th>
<th class="p-3 border">Date</th>
<th class="p-3 border text-center">Action</th>

</tr>
</thead>

<tbody>
<?php while($r=$rows->fetch_assoc()): 

$typeAuteur = $r['type_partenaire'] ?? '';

?>

<tr class="border-t hover:bg-gray-50">

<td class="p-3"><?= h($r['categorie']) ?></td>

<td class="p-3"><?= h($r['article']) ?></td>

<td class="p-3"><?= h($typeAuteur) ?></td>

<td class="p-3"><?= h($r['auteur']) ?></td>

<td class="p-3"><?= h($r['quantite']) ?></td>

<td class="p-3"><?= h($r['commentaire']) ?></td>

<td class="p-3"><?= h($r['date_ajout']) ?></td>

<td class="p-3 text-center">
<div class="flex justify-center gap-2">
<a href="?delete=<?= (int)$r['id'] ?>" 
onclick="return confirm('Supprimer cet article ?')"
class="text-red-600">🗑</a>

<button onclick="openEditModal(
'<?= $r['id'] ?>',
'<?= h($r['categorie']) ?>',
'<?= h($r['article']) ?>',
'<?= h($r['auteur']) ?>',
'<?= h($r['commentaire']) ?>',
'<?= h($r['quantite']) ?>'
)" class="text-blue-600">✏️</button>

</div>
</td>

</tr>

<?php endwhile; ?>
</tbody>

</table>
</div>

</main>
</div>

<!-- MODAL EDIT -->
<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">

    <div class="bg-white p-6 rounded-xl shadow w-full max-w-md">

        <h3 class="text-lg font-bold mb-4">Modifier Corbeille</h3>

        <form method="post" class="space-y-3">

            <input type="hidden" name="edit_id" id="edit_id">

            <select name="edit_categorie" id="edit_categorie"
                class="w-full border p-2 rounded">
                <option value="matieres">Matières Premières</option>
                <option value="produits">Produits finis</option>
                <option value="boutique">Boutique</option>
                <option value="autres">Autres</option>
            </select>

            <input type="text" name="edit_article" id="edit_article"
                class="w-full border p-2 rounded">

            <input type="text" name="edit_auteur" id="edit_auteur"
                class="w-full border p-2 rounded">

            <input type="number" name="edit_quantite" id="edit_quantite"
                class="w-full border p-2 rounded" min="1">

            <input type="text" name="edit_commentaire" id="edit_commentaire"
                class="w-full border p-2 rounded">

            <div class="flex justify-end gap-2">
                <button type="button" onclick="closeModal()"
                    class="px-3 py-2 border rounded">
                    Annuler
                </button>

                <button class="px-3 py-2 bg-blue-600 text-white rounded">
                    Enregistrer
                </button>
            </div>

        </form>

    </div>

</div>

<!-- ================= SELECT DYNAMIQUE ================= -->
<script>
document.getElementById("categorie").addEventListener("change", e=>{
let cat=e.target.value;
let sel=document.getElementById("articleSelect");
sel.innerHTML="<option>-- Choisir Article --</option>";

fetch("usage_articles.php?cat="+cat)
.then(r=>r.json())
.then(list=>{
list.forEach(a=>{
let opt=document.createElement("option");
opt.value=a;
opt.text=a;
sel.appendChild(opt);
});
});
});

document.getElementById("typeAuteur").addEventListener("change", function(){

let type = this.value;
let selectNom = document.getElementById("nomAuteur");

selectNom.innerHTML = "<option>Chargement...</option>";

fetch("get_partenaires.php?type="+type)

.then(res => res.json())

.then(data => {

selectNom.innerHTML = "<option value=''>Nom et prénom</option>";

data.forEach(p => {

let nom = p.nom + (p.prenom ? " " + p.prenom : "");

let option = document.createElement("option");

option.value = nom;
option.text = nom;

selectNom.appendChild(option);

});

});

});


function openEditModal(id, categorie, article, auteur, commentaire, quantite){

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_categorie").value = categorie;
    document.getElementById("edit_article").value = article;
    document.getElementById("edit_auteur").value = auteur;
    document.getElementById("edit_quantite").value = quantite;
    document.getElementById("edit_commentaire").value = commentaire;

    document.getElementById("editModal").classList.remove("hidden");
}

function closeModal(){
    document.getElementById("editModal").classList.add("hidden");
}

</script>

</body>
</html>