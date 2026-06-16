<?php
session_start();
require_once 'verifier_permission.php';

require_once 'config_site.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur DB");

// =========================
// INFOS ENTREPRISE
// =========================

$nomEntreprise = "Diallo Store";
$logo = "assets/logo.png";

$resLogo = $conn->query("SELECT nom_entreprise, logo FROM parametres LIMIT 1");

if ($resLogo && $resLogo->num_rows > 0) {

    $data = $resLogo->fetch_assoc();

    if(!empty($data['nom_entreprise'])){
        $nomEntreprise = htmlspecialchars($data['nom_entreprise']);
    }

    if(!empty($data['logo'])){
        $logo = "uploads/".$data['logo'];
    }

}

// =========================
// INFOS UTILISATEUR CONNECTÉ
// =========================

$utilisateur_id = $_SESSION['utilisateur_id'];

$userNom = "Utilisateur";
$userRole = "Admin";
$userPhoto = $logo;

$stmt = $conn->prepare("SELECT nom, role, photo FROM utilisateurs WHERE id=?");
$stmt->bind_param("i",$utilisateur_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if($user){

    if(!empty($user['nom'])){
        $userNom = htmlspecialchars($user['nom']);
    }

    if(!empty($user['role'])){
        $userRole = htmlspecialchars($user['role']);
    }

    if(!empty($user['photo'])){
        $userPhoto = "uploads/".$user['photo'];
    }

}

// =========================
// RÉCUPÉRATION AGENTS (SORTANT)
// =========================
$agents_sortants = $conn->query("
    SELECT id, nom, prenom
    FROM partenaires
    WHERE LOWER(type_partenaire) = 'agents travailleurs'
    ORDER BY nom ASC
");

if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['edit_id'])) {

    $id        = (int)$_POST['edit_id'];
    $categorie = $_POST['edit_categorie'];
    $article   = $_POST['edit_article'];
    $quantite  = (int)$_POST['edit_quantite'];
    $sortant   = $_POST['edit_sortant'];
    $motif     = $_POST['edit_motif'];

    $stmt = $conn->prepare("
        UPDATE usages 
        SET categorie=?, article=?, quantite=?, sortant=?, motif=?
        WHERE id=?
    ");

    $stmt->bind_param("ssissi", $categorie, $article, $quantite, $sortant, $motif, $id);
    $stmt->execute();

    header("Location: usage.php?updated=1");
    exit;
}

// =========================
// AJOUT
// =========================
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $categorie = $_POST['categorie'] ?? '';
    $article   = $_POST['article'] ?? '';
    $quantite  = (int)($_POST['quantite'] ?? 0);
    $sortant   = $_POST['sortant'] ?? '';
    $motif     = $_POST['motif'] ?? '';

    // 🔍 1. Récupérer ID article
    $stmt = $conn->prepare("SELECT id FROM articles WHERE nom=? LIMIT 1");
    $stmt->bind_param("s", $article);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();

    if (!$res) {
        die("Article introuvable");
    }

    $article_id = $res['id'];

    // 🔍 2. Calcul stock réel (comme magasin.php)
    $sqlStock = "
        SELECT
        (
            COALESCE((SELECT SUM(e.quantite) FROM entrees e WHERE e.article_id=?),0)
            -
            COALESCE((SELECT SUM(s.quantite) FROM sorties s WHERE s.article_id=?),0)
            -
            COALESCE((SELECT SUM(v.quantite) FROM ventes v WHERE v.article=?),0)
            -
            COALESCE((SELECT SUM(u.quantite) FROM usages u WHERE u.article=?),0)
        ) AS stock
    ";

    $stmt = $conn->prepare($sqlStock);
    $stmt->bind_param("iiss", $article_id, $article_id, $article, $article);
    $stmt->execute();
    $stock = $stmt->get_result()->fetch_assoc()['stock'];

    // ❌ Vérification stock
    if ($quantite > $stock) {
        die("❌ Stock insuffisant. Disponible: " . $stock);
    }

    // ✅ 3. Enregistrer usage
    $stmt = $conn->prepare("
        INSERT INTO usages (categorie,article,quantite,sortant,motif)
        VALUES (?,?,?,?,?)
    ");

    $stmt->bind_param("ssiss", $categorie, $article, $quantite, $sortant, $motif);
    $stmt->execute();

    header("Location: usage.php?success=1");
    exit;
}

// =========================
// SUPPRESSION
// =========================
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $conn->query("DELETE FROM usages WHERE id=$id");
}

// =========================
// LISTE USAGES
// =========================
$usages = $conn->query("SELECT * FROM usages ORDER BY id DESC");

// =========================
// DONNÉES POUR SELECT
// =========================
$matieres = $conn->query("
    SELECT DISTINCT e.article_id, a.nom AS produit
    FROM entrees e
    JOIN articles a ON e.article_id = a.id
");
$produits = $conn->query("SELECT nom FROM produits");
$boutique = $conn->query("SELECT nom FROM articles"); // ta table boutique

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<script src="https://cdn.tailwindcss.com"></script>
<title>Usage / Dons</title>
</head>

<body class="bg-gray-50">
<div class="flex">
<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">

    <header class="flex items-center justify-between mb-6 bg-white p-3 rounded shadow">

<div class="flex items-center gap-3">

<img src="<?= $logo ?>"
class="w-10 h-10 object-contain rounded">

<h2 class="text-lg font-semibold">
<?= $nomEntreprise ?> | DONS et Usages internes

</h2>

</div>

<div class="flex items-center gap-3">

<div class="text-right">

<div class="font-medium text-sm">
<?= $userNom ?>
</div>

<div class="text-xs text-gray-500">
<?= $userRole ?>
</div>

</div>

<img src="<?= $userPhoto ?>"
class="w-9 h-9 rounded-full object-cover">

</div>

</header>

<!-- <h2 class="text-xl font-bold mb-4">DONS et Usages internes</h2> -->

<!-- ================= FORM ================= -->
<div class="bg-white p-4 rounded shadow mb-6">
<form method="post" class="grid md:grid-cols-5 gap-3">

<select name="categorie" id="categorie" class="border p-2 rounded" required>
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

<input type="number" step="1" min="1" name="quantite"
placeholder="Quantité"
class="border p-2 rounded" required>

<select name="sortant" class="border p-2 rounded" required>
<option value="">-- Choisir agent sortant --</option>

<?php while($ag = $agents_sortants->fetch_assoc()): ?>
    <option value="<?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenom']) ?>">
        <?= htmlspecialchars($ag['nom'] . ' ' . $ag['prenom']) ?>
    </option>
<?php endwhile; ?>

</select>

<input type="text" name="motif"
placeholder="Motif"
class="border p-2 rounded" required>

<button class="bg-blue-600 text-white rounded px-4">
Ajouter
</button>

</form>
</div>

<!-- ✅ MESSAGE DE MODIFICATION -->
<?php if (isset($_GET['updated'])): ?>
<div class="bg-green-100 text-green-700 p-3 rounded mb-3">
✅ Modification réussie
</div>
<?php endif; ?>

<!-- ================= TABLE ================= -->
<div class="bg-white p-4 rounded shadow">
<table class="w-full text-sm table-auto border-collapse">
<thead class="bg-gray-100">
<tr>
<th class="px-2 py-2 text-left">Catégorie</th>
<th class="px-2 py-2 text-left">Article</th>
<th class="px-2 py-2 text-left">Qté</th>
<th class="px-2 py-2 text-left">Sortant</th>
<th class="px-2 py-2 text-left">Motif</th>
<th class="px-2 py-2 text-left">Date</th>
<th class="px-2 py-2 text-left">Action</th>
</tr>
</thead>


<tbody>
<?php while($u=$usages->fetch_assoc()): ?>
<tr class="border-t">
<td class="px-2 py-1"><?= $u['categorie'] ?></td>
<td class="px-2 py-1"><?= $u['article'] ?></td>
<td class="px-2 py-1"><?= $u['quantite'] ?></td>
<td class="px-2 py-1"><?= $u['sortant'] ?></td>
<td class="px-2 py-1"><?= $u['motif'] ?></td>
<td class="px-2 py-1"><?= $u['date_ajout'] ?></td>
<td class="px-2 py-1">
    <div class="flex gap-2">
        <a href="?delete=<?= $u['id'] ?>" class="text-red-600">🗑</a>
        <button onclick="openEditUsage(
'<?= $u['id'] ?>',
'<?= htmlspecialchars($u['categorie'], ENT_QUOTES) ?>',
'<?= htmlspecialchars($u['article'], ENT_QUOTES) ?>',
'<?= $u['quantite'] ?>',
'<?= htmlspecialchars($u['sortant'], ENT_QUOTES) ?>',
'<?= htmlspecialchars($u['motif'], ENT_QUOTES) ?>'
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

<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">

<div class="bg-white rounded-xl p-6 w-full max-w-md shadow-lg">

<h4 class="text-lg font-bold mb-4">Modifier Usage</h4>

<form method="POST" class="space-y-3">

<input type="hidden" name="edit_id" id="edit_id">

<select name="edit_categorie" id="edit_categorie" class="w-full border rounded-lg px-3 py-2">
<option>matieres</option>
<option>produits</option>
<option>boutique</option>
<option>autres</option>
</select>

<input type="text" name="edit_article" id="edit_article"
class="w-full border rounded-lg px-3 py-2">

<input type="number" name="edit_quantite" id="edit_quantite"
class="w-full border rounded-lg px-3 py-2">

<input type="text" name="edit_sortant" id="edit_sortant"
class="w-full border rounded-lg px-3 py-2">

<input type="text" name="edit_motif" id="edit_motif"
class="w-full border rounded-lg px-3 py-2">

<div class="flex justify-end gap-2 pt-3">
<button type="button" onclick="closeEditUsage()" class="px-4 py-2 border rounded-lg">
Annuler
</button>

<button class="px-4 py-2 bg-green-600 text-white rounded-lg">
Enregistrer
</button>
</div>

</form>

</div>
</div>

<!-- ================= JS DYNAMIQUE ================= -->
<script>
document.getElementById("categorie").addEventListener("change", e => {
    let cat = e.target.value;
    let sel = document.getElementById("articleSelect");

    sel.innerHTML = "<option>Chargement...</option>";

    // Fetch articles selon la catégorie
    fetch("usage_articles.php?cat=" + encodeURIComponent(cat))
    .then(r => r.json())
    .then(list => {
        sel.innerHTML = '<option value="">-- Choisir Article --</option>';
        list.forEach(a => {
            let opt = document.createElement("option");
            opt.value = a;
            opt.textContent = a;
            sel.appendChild(opt);
        });
    })
    .catch(err => {
        sel.innerHTML = '<option value="">Erreur chargement</option>';
        console.error(err);
    });
});

function openEditUsage(id, categorie, article, quantite, sortant, motif){

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_categorie").value = categorie;
    document.getElementById("edit_article").value = article;
    document.getElementById("edit_quantite").value = quantite;
    document.getElementById("edit_sortant").value = sortant;
    document.getElementById("edit_motif").value = motif;

    document.getElementById("editModal").classList.remove("hidden");
}

function closeEditUsage(){
    document.getElementById("editModal").classList.add("hidden");
}

</script>


</body>
</html>