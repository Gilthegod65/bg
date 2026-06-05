<?php

session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);


/* ===== Liste unités ===== */
$unites = $conn->query("
    SELECT id, nom_unite
    FROM unites
    ORDER BY nom_unite
");

/* ===== Liste fournisseurs ===== */
$fournisseurs = $conn->query("
    SELECT id, nom 
    FROM partenaires 
    WHERE TRIM(type_partenaire) = 'Fournisseurs'
    ORDER BY nom
");

/* ===== Liste articles ===== */
$articles = $conn->query("
    SELECT id, nom, categorie 
    FROM articles 
    ORDER BY categorie, nom
");



/* ===== Logo ===== */
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

/* ===== Utilisateur ===== */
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

/* Si non trouvé, rechercher dans administrateur */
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
$userPhoto = !empty($user['photo'])
    ? "uploads/" . $user['photo']
    : "assets/logo.png";

$message = "";

/* ===== AJOUT ENTREE ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {

    $article_id = intval($_POST['article'] ?? 0);
    $quantite = intval($_POST['quantite'] ?? 0);
    $fournisseur = trim($_POST['fournisseur'] ?? '');
    $unite = trim($_POST['unite'] ?? '');

    $commentaire = trim($_POST['commentaire'] ?? '');
   

    // ✅ sécurité produit obligatoire
if ($article_id <= 0) {
    $message = "<p class='text-red-600 mt-2'>❌ Veuillez choisir un produit.</p>";
} else {

    $stmtCat = $conn->prepare("SELECT categorie FROM articles WHERE id=?");
$stmtCat->bind_param("i", $article_id);
$stmtCat->execute();
$resCat = $stmtCat->get_result()->fetch_assoc();
$categorie = $resCat['categorie'];

    $sql = $conn->prepare("
        INSERT INTO entrees (
            article_id, quantite, unite, fournisseur, cree_par, date_entree,
            commentaire, prix_achat, prix_vente
        ) VALUES (?, ?, ?, ?, ?, NOW(), ?, ?, ?)
    ");

    if (!$sql) {
        die("Erreur préparation SQL : " . $conn->error);
    }

    $prix_achat = 0;
$prix_vente = 0;

$sql->bind_param(
    "iissisdd",
    $article_id,
    $quantite,
    $unite,
    $fournisseur,
    $utilisateur_id,
    $commentaire,
    $prix_achat,
    $prix_vente
);

    if ($sql->execute()) {
        $message = "<p class='text-green-600 mt-2'>✅ Entrée ajoutée avec succès !</p>";
    } else {
        $message = "<p class='text-red-600 mt-2'>❌ Erreur lors de l'ajout.</p>";
    }
}
} // ← ICI tu fermes le if ($_SERVER...)
/* ===== MODIFICATION ENTREE ===== */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_entree'])) {

    $id = intval($_POST['edit_id']);
    $article_id = intval($_POST['article']);
    $quantite = intval($_POST['quantite']);
    $unite = trim($_POST['unite']);
    $fournisseur = trim($_POST['fournisseur']);
    $commentaire = trim($_POST['commentaire']);

    $stmt = $conn->prepare("
        UPDATE entrees
        SET article_id=?, quantite=?, unite=?, fournisseur=?, commentaire=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "iisssi",
        $article_id,
        $quantite,
        $unite,
        $fournisseur,
        $commentaire,
        $id
    );

    if ($stmt->execute()) {
        $message = "<p class='text-green-600 mt-2'>✅ Entrée modifiée avec succès !</p>";
    } else {
        $message = "<p class='text-red-600 mt-2'>❌ Erreur modification.</p>";
    }

    $stmt->close();
}


$entrees = $conn->query("
    SELECT e.*, a.categorie, a.nom AS produit_nom
    FROM entrees e
    LEFT JOIN articles a 
        ON e.article_id = a.id
    ORDER BY e.date_entree DESC
");

/* ===== DATA JS ===== */
$articlesData = $conn->query("
    SELECT id, nom, categorie 
    FROM articles 
    ORDER BY categorie, nom
")->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Entrées Produits - <?= htmlspecialchars($nomEntreprise) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
</head>

<body class="bg-gray-50 min-h-screen flex">
<?php include 'sidebar.php'; ?>

<main class="flex-1 p-4 md:p-6">

<header class="flex items-center justify-between mb-6 bg-white p-3 rounded shadow-sm">
        <div class="flex items-center gap-2">
            <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded">
            <h2 class="text-xl font-semibold text-gray-800">
           <?= htmlspecialchars($nomEntreprise) ?> | Unité de mesure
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

<!-- ================= FORMULAIRE ================= -->
<div class="bg-white p-6 rounded shadow mb-6">
<h3 class="text-lg font-semibold mb-4 text-amber-700">Ajouter une entrée</h3>

<form method="POST" class="grid grid-cols-1 md:grid-cols-3 gap-4">

<!-- CATEGORIE -->
<div>
<label class="text-sm font-medium">Catégorie</label>
<select id="categorieSelect"
        onchange="chargerProduits()"
        class="w-full border p-2 rounded"
        required>
<option value="">-- Choisir catégorie --</option>
<option>Matières Premières</option>
<option>Produits finis</option>
<option>Boutique</option>
<option>Autres</option>d
</select> 
</div>

<!-- PRODUIT -->
<div>
<label class="text-sm font-medium">Produit</label>
<select name="article" id="produitSelect"
        class="w-full border p-2 rounded"
        required>
<option value="">-- Choisir l'article --</option>
</select>
</div>

<div>
<label class="text-sm font-medium">Quantité</label>
<input type="number" name="quantite" step="1" min="1" class="w-full border p-2 rounded" inputmode="numeric" required>
</div>

<div>
<label class="text-sm font-medium">Unité</label>
<select name="unite" class="w-full border p-2 rounded" >
<option value="">-- faire un choix --</option>

<?php if($unites && $unites->num_rows): ?>
    <?php while($u = $unites->fetch_assoc()): ?>
        <option value="<?= htmlspecialchars($u['nom_unite']) ?>">
            <?= htmlspecialchars($u['nom_unite']) ?>
        </option>
    <?php endwhile; ?>
<?php endif; ?>

</select>
</div>

<div>
<label class="text-sm font-medium">Fournisseur</label>
<select name="fournisseur" class="w-full border p-2 rounded" required>
    <option value="">-- Choisir fournisseur --</option>

    <?php if($fournisseurs && $fournisseurs->num_rows): ?>
        <?php while($f = $fournisseurs->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($f['nom']) ?>">
                <?= htmlspecialchars($f['nom']) ?>
            </option>
        <?php endwhile; ?>
    <?php endif; ?>

</select>
</div>

<div>
<label class="text-sm font-medium">Commentaire</label>
<textarea name="commentaire" class="w-full border p-2 rounded"></textarea>
</div>



<div class="flex items-end">
<button type="submit" name="ajouter"
class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded">
➕ Ajouter
</button>
</div>

</form>

<?= $message ?>
</div>

<!-- ================= TABLE ================= -->
<div class="bg-white rounded shadow p-4 overflow-x-auto">
<table class="min-w-full text-sm border">
<thead class="bg-gray-100">
<tr>
<th class="border p-2">Catégorie</th>
<th class="border p-2">Articles</th>
<th class="border p-2">Qté</th>
<th class="border p-2">Unité</th>
<th class="border p-2">Fournisseur</th>
<th class="border p-2">Commentaire</th>
<th class="border p-2">Date</th>
<th class="border p-2">Actions</th>


</tr>
</thead>
<tbody>
<?php while ($row = $entrees->fetch_assoc()): ?>
<tr class="text-center hover:bg-gray-50">
<td class="border p-2"><?= htmlspecialchars($row['categorie'] ?? '-') ?></td>
<td class="border p-2"><?= htmlspecialchars($row['produit_nom'] ?? '-') ?></td>
<td class="border p-2"><?= $row['quantite'] ?></td>
<td class="border p-2"><?= $row['unite'] ?></td>
<td class="border p-2"><?= $row['fournisseur'] ?></td>
<td class="border p-2"><?= htmlspecialchars($row['commentaire'] ?? '-') ?></td>
<td class="border p-2"><?= $row['date_entree'] ?></td>

<!-- ✅ Actions -->
<td class="border p-2 flex justify-center gap-2">
    <!-- Bouton Modifier -->
    <button onclick="openEditEntree(
    '<?= $row['id'] ?>',
    '<?= $row['article_id'] ?>',
    '<?= $row['quantite'] ?>',
    '<?= htmlspecialchars($row['unite']) ?>',
    '<?= htmlspecialchars($row['fournisseur']) ?>',
    '<?= htmlspecialchars($row['commentaire']) ?>'
)"
class="text-blue-600 hover:text-blue-800">
<i class="fas fa-edit"></i>
</button>

    <!-- Bouton Supprimer -->
    <a href="supprimer_entree.php?id=<?= $row['id'] ?>" 
       class="text-red-600 hover:text-red-800" 
       title="Supprimer"
       onclick="return confirm('Voulez-vous vraiment supprimer cette entrée ?');">
       <i class="fas fa-trash-alt"></i>
    </a>
</td>
</tr>

<?php endwhile; ?>
</tbody>
</table>
</div>

</main>

<!-- ================= MODAL MODIFIER ENTREE ================= -->
<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">

<div class="bg-white rounded-xl p-6 w-full max-w-lg shadow-lg">

<h4 class="text-lg font-bold mb-4">Modifier Entrée</h4>

<form method="POST" class="grid grid-cols-1 md:grid-cols-2 gap-3">

<input type="hidden" name="update_entree" value="1">
<input type="hidden" name="edit_id" id="edit_id">

<input type="hidden" name="id" id="edit_id">

<!-- PRODUIT -->
<div>
<label>Produit</label>
<select name="article" id="edit_article" class="w-full border p-2 rounded"></select>
</div>

<!-- QUANTITE -->
<div>
<label>Quantité</label>
<input type="number" name="quantite" id="edit_quantite"
class="w-full border p-2 rounded">
</div>

<!-- UNITE -->
<div>
<label>Unité</label>
<input type="text" name="unite" id="edit_unite"
class="w-full border p-2 rounded">
</div>

<!-- FOURNISSEUR -->
<div>
<label>Fournisseur</label>
<input type="text" name="fournisseur" id="edit_fournisseur"
class="w-full border p-2 rounded">
</div>

<!-- COMMENTAIRE -->
<div class="md:col-span-2">
<label>Commentaire</label>
<textarea name="commentaire" id="edit_commentaire"
class="w-full border p-2 rounded"></textarea>
</div>

<div class="flex justify-end gap-2 md:col-span-2">
<button type="button" onclick="closeEditEntree()"
class="px-4 py-2 border rounded">Annuler</button>

<button class="px-4 py-2 bg-amber-600 text-white rounded">
Enregistrer
</button>
</div>

</form>

</div>
</div>

<!-- ================= JS FILTRE PRODUITS ================= -->
<script>
const ARTICLES = <?= json_encode($articlesData) ?>;

function chargerProduits(){
    const cat = document.getElementById("categorieSelect").value;
    const prod = document.getElementById("produitSelect");
    prod.innerHTML = '<option value="">-- Choisir produit --</option>';

    ARTICLES
        .filter(a => a.categorie === cat)
        .forEach(a => {
            let o = document.createElement("option");
            o.value = a.id; // ✅ envoyer l’ID réel
            o.textContent = a.nom;
            prod.appendChild(o);
        });
}

/* =========================
   🔥 MODAL MODIFICATION ENTREE
========================= */

function openEditEntree(id, article, quantite, unite, fournisseur, commentaire){

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_quantite").value = quantite;
    document.getElementById("edit_unite").value = unite;
    document.getElementById("edit_fournisseur").value = fournisseur;
    document.getElementById("edit_commentaire").value = commentaire;

    // remplir select produit
    const select = document.getElementById("edit_article");
    select.innerHTML = '';

    ARTICLES.forEach(a => {
        let opt = document.createElement("option");
        opt.value = a.id;
        opt.textContent = a.nom;

        if(a.id == article){
            opt.selected = true;
        }

        select.appendChild(opt);
    });

    document.getElementById("editModal").classList.remove("hidden");
}

function closeEditEntree(){
    document.getElementById("editModal").classList.add("hidden");
}
</script>

</body>
</html>
