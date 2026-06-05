<?php
session_start();
require_once 'verifier_permission.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// ✅ Connexion DB
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_modifier'])) {
    $id = (int)$_POST['id_modifier'];
    $categorie = $_POST['categorie'] ?? '';
    $produit = $_POST['produit'] ?? '';
    $quantite = (int)($_POST['quantite'] ?? 0);
    $nom_sortant = trim($_POST['nom_sortant'] ?? '');
    $unite = $_POST['unite'] ?? '';

    if ($quantite > 0 && !empty($produit) && !empty($nom_sortant)) {
        $stmt = $conn->prepare("
            UPDATE sorties 
            SET categorie=?, article=?, quantite=?, unite=?, nom_sortant=?, date_sortie=NOW()
            WHERE id=?
        ");
        $stmt->bind_param("ssissi", $categorie, $produit, $quantite, $unite, $nom_sortant, $id);
        $stmt->execute();
        header("Location: sortie.php");
        exit();
    } else {
        $message = "<p class='text-red-600 mt-2'>❌ Tous les champs sont obligatoires pour modifier.</p>";
    }
}

// ================== ACTIONS MODIFIER / SUPPRIMER ==================
if (isset($_GET['action'], $_GET['id'])) {
    $action = $_GET['action'];
    $id = (int)$_GET['id'];

    if ($action === 'supprimer') {
        // Suppression
        $stmt = $conn->prepare("DELETE FROM sorties WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        header("Location: sortie.php");
        exit();
    }

    if ($action === 'modifier') {
        // Récupérer la sortie pour préremplir le formulaire
        $stmt = $conn->prepare("SELECT * FROM sorties WHERE id=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $sortieAModifier = $stmt->get_result()->fetch_assoc();
    }
}

// ================== LISTE AGENTS TRAVAILLEURS ==================
$agents = $conn->query("
    SELECT id, nom, prenom 
    FROM partenaires 
    WHERE type_partenaire = 'Agents travailleurs'
    ORDER BY nom
");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// ================== LISTE DES UNITÉS ==================
$unites = $conn->query("SELECT nom_unite FROM unites ORDER BY nom_unite ASC");

// ================== ARTICLES PAR CATEGORIE ==================
$articlesByCat = [];

$res = $conn->query("SELECT nom, categorie FROM articles ORDER BY nom");

while ($a = $res->fetch_assoc()) {
    $articlesByCat[$a['categorie']][] = $a['nom'];
}


// Sécurisation affichage
function safe($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

// ✅ Logo
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = (!empty($logoData['logo'])) ? "uploads/".$logoData['logo'] : "assets/2.jpg";

// ✅ Utilisateur connecté
$utilisateur_id = $_SESSION['utilisateur_id'];

$table_source = $_SESSION['table_source'] ?? 'utilisateurs';

if ($table_source === 'administrateur') {

    $stmtUser = $conn->prepare("
        SELECT nom, role, photo
        FROM administrateur
        WHERE id=?
    ");

} else {

    $stmtUser = $conn->prepare("
        SELECT nom, role, photo
        FROM utilisateurs
        WHERE id=?
    ");

}

$stmtUser->bind_param("i", $utilisateur_id);
$stmtUser->execute();

$user = $stmtUser->get_result()->fetch_assoc();


// Sécurité si aucun utilisateur trouvé
if (!$user) {
    $user = [
        'nom' => $_SESSION['utilisateur_nom'] ?? 'Inconnu',
        'role' => $_SESSION['utilisateur_role'] ?? 'Inconnu',
        'photo' => ''
    ];
}

$userPhoto = !empty($user['photo'])
    ? "uploads/" . $user['photo']
    : "assets/logo.png";

// ================== AJOUT SORTIE ==================
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['ajouter'])) {
    $categorie = $_POST['categorie'] ?? '';
    $produit = $_POST['produit'] ?? '';
    $quantite = (int)($_POST['quantite'] ?? 0);
    $nom_sortant = trim($_POST['nom_sortant'] ?? '');
    $unite = $_POST['unite'] ?? '';

    if (empty($produit) || $quantite <= 0 || empty($nom_sortant)) {
        $message = "<p class='text-red-600'>❌ Champs obligatoires</p>";
    } else {

        // 🔍 récupérer article_id
        $stmtArticle = $conn->prepare("SELECT id FROM articles WHERE nom=?");
        $stmtArticle->bind_param("s", $produit);
        $stmtArticle->execute();
        $resArticle = $stmtArticle->get_result()->fetch_assoc();

        if ($resArticle) {
            $article_id = $resArticle['id'];

            // 🔍 Vérifier stock disponible
$stmtStock = $conn->prepare("
    SELECT 
    (
        (SELECT COALESCE(SUM(e.quantite),0) FROM entrees e WHERE e.article_id = a.id)
        -
        (SELECT COALESCE(SUM(s.quantite),0) FROM sorties s WHERE s.article_id = a.id)
    ) AS stock_restant
FROM articles a
WHERE a.id = ?
");

$stmtStock->bind_param("i", $article_id);
$stmtStock->execute();
$resStock = $stmtStock->get_result()->fetch_assoc();

$stock = (int)$resStock['stock_restant'];

if ($quantite > $stock) {
    die("❌ Stock insuffisant ($stock disponible)");
}

            // ✅ INSERT (CORRECT)
            $stmt = $conn->prepare("
                INSERT INTO sorties (categorie, article_id, quantite, unite, nom_sortant, date_sortie)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");

            $stmt->bind_param("siiss", $categorie, $article_id, $quantite, $unite, $nom_sortant);
            $stmt->execute();

            header("Location: sortie.php");
            exit();

        } else {
            $message = "<p class='text-red-600'>❌ Article introuvable</p>";
        }
    }
} // ✅ FERMETURE MANQUANTE


// ================== LISTE PRODUITS + STOCK ==================
$produits = $conn->query("
    SELECT 
        a.nom AS article,
        COALESCE(SUM(e.quantite),0) -
        COALESCE((
            SELECT SUM(s.quantite)
            FROM sorties s
            WHERE s.article_id = a.id
        ),0) AS stock_restant
    FROM articles a
    LEFT JOIN entrees e ON a.id = e.article_id
    GROUP BY a.id, a.nom
    ORDER BY a.nom
");

// ================== LISTE SORTIES ==================
$sorties = $conn->query("
    SELECT s.*, a.nom AS article_nom
    FROM sorties s
    LEFT JOIN articles a ON a.id = s.article_id
    ORDER BY s.date_sortie DESC
");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sorties - Boulangerie</title>
<script src="https://cdn.tailwindcss.com"></script>
<!-- FontAwesome pour les icônes -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>

</head>

<body class="bg-gray-50 min-h-screen flex">



<?php include 'sidebar.php'; ?>

<main class="flex-1 p-4 md:p-6">

<header class="flex items-center justify-between mb-6 bg-white p-3 rounded shadow-sm">
        <div class="flex items-center gap-2">
            <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded">
            <h2 class="text-xl font-semibold text-gray-800">
           <?= htmlspecialchars($nomEntreprise) ?> | Sortir pour la fabrication (le four)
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

<!-- FORMULAIRE -->
<div class="bg-white p-6 rounded shadow mb-6">
<h3 class="text-lg font-semibold mb-4 text-amber-700">Ajouter une sortie</h3>

<form method="POST" class="grid md:grid-cols-4 gap-4">
<?php if(isset($sortieAModifier)): ?>
    <input type="hidden" name="id_modifier" value="<?= $sortieAModifier['id'] ?>">
<?php endif; ?>
<!-- CATEGORIE -->
<select name="categorie" id="categorie" required class="border p-2 rounded">
<option value="">-- Choisir catégorie --</option>
<option value="Matières Premières" <?= (isset($sortieAModifier) && $sortieAModifier['categorie'] == 'Matières Premières') ? 'selected' : '' ?>>Matières Premières</option>
<option value="Produits finis" <?= (isset($sortieAModifier) && $sortieAModifier['categorie'] == 'Produits finis') ? 'selected' : '' ?>>Produits finis</option>
<option value="Boutique" <?= (isset($sortieAModifier) && $sortieAModifier['categorie'] == 'Boutique') ? 'selected' : '' ?>>Boutique</option>
<option value="Autres" <?= (isset($sortieAModifier) && $sortieAModifier['categorie'] == 'Autres') ? 'selected' : '' ?>>Autres</option>
</select>

<!-- ARTICLE -->
<select name="produit" id="article" required class="border p-2 rounded">
<option value="">-- Choisir l'article --</option>
</select>


<input type="number" name="quantite" min="1" required class="border p-2 rounded" placeholder="Quantité">
<select name="unite" required class="border p-2 rounded">
<option value="">-- Unité de mesure --</option>

<?php if($unites && $unites->num_rows): ?>
    <?php while($u = $unites->fetch_assoc()): ?>
        <option value="<?= htmlspecialchars($u['nom_unite']) ?>">
            <?= htmlspecialchars($u['nom_unite']) ?>
        </option>
    <?php endwhile; ?>
<?php endif; ?>

</select>
<select name="nom_sortant" required class="border p-2 rounded">
    <option value="">-- Qui veux prendre ? --</option>

    <?php if($agents && $agents->num_rows): ?>
        <?php while($ag = $agents->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($ag['nom'].' '.$ag['prenom']) ?>">
                <?= htmlspecialchars($ag['nom'].' '.$ag['prenom']) ?>
            </option>
        <?php endwhile; ?>
    <?php endif; ?>

</select>

<button name="ajouter" class="bg-amber-600 text-white px-4 py-2 rounded hover:bg-amber-700">
➕ Ajouter
</button>

</form>

<?= $message ?>
</div>

<!-- TABLEAU -->
<div class="bg-white rounded shadow p-4 overflow-x-auto">
<table class="min-w-full border text-sm">
<thead class="bg-gray-100">
<tr>
<th class="border p-2">Catégorie</th>   
<th class="border p-2">Aricle</th>
<th class="border p-2">Unité</th>
<th class="border p-2">Quantité</th>
<th class="border p-2">Sortant</th>
<th class="border p-2">Date</th>
<th class="border p-2">Actions</th>
</tr>
</thead>

<tbody>
<?php while($row = $sorties->fetch_assoc()): ?>
<tr class="hover:bg-gray-50">
<td class="border p-2"><?= safe($row['categorie']) ?></td>
<td class="border p-2"><?= safe($row['article_nom']) ?></td>
<td class="border p-2"><?= safe($row['unite']) ?></td>
<td class="border p-2"><?= safe($row['quantite']) ?></td>
<td class="border p-2"><?= safe($row['nom_sortant']) ?></td>
<td class="border p-2"><?= safe($row['date_sortie']) ?></td>
<td class="border p-2 flex gap-2">
    <!-- Modifier -->
    <a href="sortie.php?action=modifier&id=<?= $row['id'] ?>" class="text-blue-600 hover:text-blue-800" title="Modifier">
    <i class="fas fa-edit"></i>
</a>

    <!-- Supprimer -->
<a href="sortie.php?action=supprimer&id=<?= $row['id'] ?>" class="text-red-600 hover:text-red-800" title="Supprimer"
   onclick="return confirm('❌ Confirmer la suppression ?');">
   <i class="fas fa-trash-alt"></i>
</a>
</td>
</tr>
<?php endwhile; ?>
    

</tbody>
</table>
</div>

<!-- MODALE DE MODIFICATION -->
<div id="modalModifier" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden z-50">
  <div class="bg-white rounded shadow-lg p-6 w-full max-w-md relative">
    <button id="closeModal" class="absolute top-2 right-2 text-gray-500 hover:text-gray-800">
      <i class="fas fa-times"></i>
    </button>
    <h3 class="text-lg font-semibold mb-4 text-amber-700">Modifier la sortie</h3>

    <form id="formModifier" method="POST" class="grid gap-4">
      <input type="hidden" name="id_modifier" id="id_modifier">

      <select name="categorie" id="categorie_mod" required class="border p-2 rounded">
        <option value="">-- Choisir catégorie --</option>
        <option value="Matières Premières">Matières Premières</option>
        <option value="Produits finis">Produits finis</option>
        <option value="Boutique">Boutique</option>
        <option value="Autres">Autres</option>
      </select>

      <select name="produit" id="article_mod" required class="border p-2 rounded">
        <option value="">-- Choisir l'article --</option>
      </select>

      <input type="number" name="quantite" id="quantite_mod" min="1" required class="border p-2 rounded" placeholder="Quantité">

      <select name="unite" id="unite_mod" required class="border p-2 rounded">
        <option value="">-- Unité de mesure --</option>
        <?php
        // Recharger les unités
        if($unites && $unites->num_rows){
            $unites->data_seek(0);
            while($u = $unites->fetch_assoc()){
                echo '<option value="'.htmlspecialchars($u['nom_unite']).'">'.htmlspecialchars($u['nom_unite']).'</option>';
            }
        }
        ?>
      </select>

      <select name="nom_sortant" id="sortant_mod" required class="border p-2 rounded">
        <option value="">-- Qui prends ? --</option>
        <?php
        if($agents && $agents->num_rows){
            $agents->data_seek(0);
            while($ag = $agents->fetch_assoc()){
                echo '<option value="'.htmlspecialchars($ag['nom'].' '.$ag['prenom']).'">'.htmlspecialchars($ag['nom'].' '.$ag['prenom']).'</option>';
            }
        }
        ?>
      </select>

      <button type="submit" class="bg-amber-600 text-white px-4 py-2 rounded hover:bg-amber-700">
        💾 Enregistrer
      </button>
    </form>
  </div>
</div>

</main>

<script>
const data = <?= json_encode($articlesByCat) ?>;

// ================= FORMULAIRE PRINCIPAL =================
document.getElementById("categorie").addEventListener("change", function() {
    const cat = this.value;
    const articleSelect = document.getElementById("article");
    articleSelect.innerHTML = '<option value="">-- Choisir l\'article --</option>';
    if(data[cat]) {
        data[cat].forEach(function(nom){
            const opt = document.createElement("option");
            opt.value = nom;
            opt.textContent = nom;
            articleSelect.appendChild(opt);
        });
    }
});

// ================= MODALE DE MODIFICATION =================
// ouverture de la modale au clic sur modifier
document.querySelectorAll('a[title="Modifier"]').forEach(btn => {
    btn.addEventListener('click', function(e){
        e.preventDefault();
        const row = this.closest('tr');
        const id = this.href.split('id=')[1];

        document.getElementById('id_modifier').value = id;
        document.getElementById('categorie_mod').value = row.children[0].textContent.trim();
        document.getElementById('quantite_mod').value = row.children[3].textContent.trim();
        document.getElementById('unite_mod').value = row.children[2].textContent.trim();
        document.getElementById('sortant_mod').value = row.children[4].textContent.trim();

        // remplir articles selon la catégorie
        const cat = row.children[0].textContent.trim();
        const articleSelect = document.getElementById("article_mod");
        articleSelect.innerHTML = '<option value="">-- Choisir l\'article --</option>';
        if(data[cat]){
            data[cat].forEach(function(nom){
                const opt = document.createElement("option");
                opt.value = nom;
                opt.textContent = nom;
                articleSelect.appendChild(opt);
            });
            articleSelect.value = row.children[1].textContent.trim();
        }

        // afficher la modale
        document.getElementById('modalModifier').classList.remove('hidden');
    });
});

// fermeture de la modale
document.getElementById('closeModal').addEventListener('click', function(){
    document.getElementById('modalModifier').classList.add('hidden');
});

// changer la catégorie dans la modale
document.getElementById("categorie_mod").addEventListener("change", function() {
    const cat = this.value;
    const articleSelect = document.getElementById("article_mod");
    articleSelect.innerHTML = '<option value="">-- Choisir l\'article --</option>';
    if(data[cat]){
        data[cat].forEach(function(nom){
            const opt = document.createElement("option");
            opt.value = nom;
            opt.textContent = nom;
            articleSelect.appendChild(opt);
        });
    }
});
</script>


</body>
</html>
