<?php
session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// ✅ Connexion à la base
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

// ✅ Récupérer les Agents travailleurs pour le select
$agentsTravailleurs = $conn->query("
    SELECT nom, prenom 
    FROM partenaires 
    WHERE type_partenaire = 'Agents travailleurs'
    ORDER BY nom ASC
");

// ✅ SUPPRESSION PRODUIT
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {

    $id = intval($_POST['delete_id']);

    $stmt = $conn->prepare("DELETE FROM produits WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();

    header("Location: produits.php");
    exit();
}


// ✅ Charger articles = Produits finis
$articlesFinis = $conn->query("
    SELECT id, nom, categorie 
    FROM articles 
    WHERE categorie = 'Produits finis'
    ORDER BY nom ASC
");

// ✅ Logo du site
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

// ✅ Infos utilisateur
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

/* Valeurs par défaut */
if (!$user) {
    $user = [
        'nom' => 'Inconnu',
        'role' => 'Utilisateur',
        'photo' => ''
    ];
}

$userPhoto = !empty($user['photo'])
    ? "uploads/" . $user['photo']
    : "assets/logo.png";


  // ✅ MODIFICATION PRODUIT (MODAL)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {

    $id = intval($_POST['edit_id']);
    $article_id = intval($_POST['edit_article']);
    $responsable = $_POST['edit_responsable'];
    $quantite = intval($_POST['edit_quantite']);

    $stmt = $conn->prepare("
        UPDATE produits
        SET article_id=?, responsable_production=?, quantite=?
        WHERE id=?
    ");

    $stmt->bind_param("isii", $article_id, $responsable, $quantite, $id);
    $stmt->execute();

    header("Location: produits.php");
    exit();
}


// ✅ Insertion d’un produit
if (isset($_POST['ajouter'])) {

    $article_id = $_POST['article_id'];
    $responsable = $_POST['responsable'];
    $categorie = 'fini';
    $quantite = $_POST['quantite'];
    $prix_vente = 0; // gardé pour compatibilité système
    $unite = '';     // gardé pour compatibilité système
    $date = date('Y-m-d H:i:s');

    $stmt = $conn->prepare("
INSERT INTO produits
(article_id, responsable_production, categorie, quantite, unite, prix_vente, date_ajout)
VALUES (?, ?, ?, ?, ?, ?, ?)
");



$stmt->bind_param(
    "issdsss",
    $article_id,
    $responsable,
    $categorie,
    $quantite,
    $unite,
    $prix_vente,
    $date
);

    $stmt->execute();
    $stmt->close();

    header("Location: produits.php");
    exit();
}




// ✅ Récupération des produits
$result = $conn->query("
SELECT 
    p.*,
    a.nom AS article_nom,
    a.categorie AS categorie_article
FROM produits p
JOIN articles a ON a.id = p.article_id
ORDER BY p.id DESC
");

// ✅ Calcul des totaux
$totalProduitsFinis = $conn->query("SELECT SUM(quantite) AS total FROM produits WHERE categorie='fini'")->fetch_assoc()['total'] ?? 0;
$totalProduitsSortis = $conn->query("SELECT SUM(quantite) AS total FROM produits WHERE categorie='matiere'")->fetch_assoc()['total'] ?? 0;

$conn->close();
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Productions - <?= htmlspecialchars($nomEntreprise) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 min-h-screen flex">
    <!-- 🧭 Menu latéral -->
    <aside class="w-64 bg-white p-4 border-r min-h-screen shadow-sm">
        <div class="flex items-center gap-3 mb-6">
            <img src="<?= htmlspecialchars($siteLogo); ?>" alt="logo" class="w-10 h-10 object-cover rounded">
            <div>
                <div class="font-bold text-sm"><?= htmlspecialchars($nomEntreprise) ?></div>
                <div class="text-xs text-gray-500">Admin</div>
            </div>
        </div>
        <nav class="space-y-2 text-sm">
            <a href="dashboard.php" class="block p-2 rounded hover:bg-gray-100">🏠 Accueil</a>
            <a href="partenaires.php" class="block p-2 rounded hover:bg-gray-100">🤝 Nos Partenaires</a>
            <a href="articles.php" class="block p-2 rounded hover:bg-gray-100">📦 Nos Articles</a>
            <a href="entree.php" class="block p-2 rounded hover:bg-gray-100">📥 Entrées vers le Magasin</a>
            <a href="sortie.php" class="block p-2 rounded hover:bg-gray-100">📤 Sorties vers le Fournil</a>
            <a href="produits.php" class="block p-2 rounded bg-gray-100">🍞 Nouvelles Productions</a>
            <a href="vente.php" class="block p-2 rounded hover:bg-gray-100">💰 Ventes</a>
            <a href="personnels.php" class="block p-2 rounded hover:bg-gray-100">👥 Personnels</a>
            <a href="usage.php" class="block p-2 rounded hover:bg-gray-100">🎁 DONS et Usages internes</a>
            <a href="corbeille.php" class="block p-2 rounded hover:bg-gray-100">🗑 Articles gâtés / Corbeille</a>
            <a href="magasin.php" class="block p-2 rounded hover:bg-gray-100"> 🏪 Magasin stock</a>
            <a href="unite.php" class="block p-2 rounded hover:bg-gray-100"> ⚖️ Unité de mesure</a>
            <a href="rapport.php" class="block p-2 rounded hover:bg-gray-100"> 📄 Rapports</a>
            <a href="bilan.php" class="block p-2 rounded hover:bg-gray-100"> 📊 Bilan Global</a>

            <a href="parametres.php" class="block p-2 rounded hover:bg-gray-100">⚙️ Paramètres</a>
            <a href="logout.php" class="block p-2 rounded text-red-600">🚪 Déconnexion</a>
        </nav>
    </aside>

    <!-- 🧩 Contenu principal -->
    <main class="flex-1 p-4 md:p-6">
        <!-- 🔹 Header -->
        <header class="flex items-center justify-between mb-4 bg-white p-3 rounded shadow-sm">
            <div class="flex items-center gap-2">
                <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded">
                <h2 class="text-xl font-semibold text-gray-800">🍞 <?= htmlspecialchars($nomEntreprise) ?> | Produits (à vendre)</h2>
            </div>
            <div class="flex items-center gap-2">
                <div class="text-right">
                    <div class="font-medium text-sm"><?= htmlspecialchars($user['nom']); ?></div>
                    <div class="text-xs text-gray-500"><?= htmlspecialchars($user['role']); ?></div>
                </div>
                <img src="<?= htmlspecialchars($userPhoto); ?>" alt="user" class="w-8 h-8 rounded-full object-cover">
            </div>
        </header>

        <!-- 🧾 Formulaire d’ajout -->
        <div class="bg-white p-6 rounded shadow mb-6">
            <h3 class="text-lg font-semibold mb-4">Ajouter une production</h3>
            <form method="POST" action="">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
<label class="block text-sm font-medium mb-1">
Produit Fini
</label>

<select name="article_id" required class="w-full p-2 border rounded">

<option value="">-- Choisir l'article --</option>

<?php while($a = $articlesFinis->fetch_assoc()): ?>
<option value="<?= $a['id'] ?>">
    <?= htmlspecialchars($a['nom']) ?> — <?= htmlspecialchars($a['categorie']) ?>
</option>
<?php endwhile; ?>

</select>
</div>
                    <div>
                        <label class="block text-sm font-medium mb-1">
                        Responsable de production
                        </label>

                    <div>
   
    <select name="responsable" required class="w-full p-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500">
        <option value="">-- Choisir un responsable --</option>
        <?php while($agent = $agentsTravailleurs->fetch_assoc()): ?>
            <option value="<?= htmlspecialchars($agent['nom'] . ' ' . $agent['prenom']) ?>">
                <?= htmlspecialchars($agent['nom'] . ' ' . $agent['prenom']) ?>
            </option>
        <?php endwhile; ?>
    </select>
</div></div>
                    <div>
                        <label class="block text-sm font-medium mb-1" for="quantite">Quantité (bonne à vendre)</label>
                        <input type="number" step="1" min="1" name="quantite" id="quantite" inputmode="numeric" required class="w-full p-2 border border-gray-300 rounded focus:ring-2 focus:ring-green-500">
                    </div>
                </div>

                <button type="submit" name="ajouter" class="mt-4 bg-green-600 text-white px-4 py-2 rounded hover:bg-green-700 transition">
                    Ajouter
                </button>
            </form>
        </div>


        <!-- 📋 Tableau des productions -->
        <div class="bg-white p-4 rounded shadow">
            <h3 class="text-lg font-semibold mb-4">Liste des productions</h3>
            <table class="min-w-full text-sm text-left border">
                <thead>
                <tr>
                    <th class="p-2 border">Articles</th>
                    <th class="p-2 border">Catégorie</th>
                    <th class="p-2 border">Responsable</th>
                    <th class="p-2 border">Quantité prête</th>
                    <th class="p-2 border">Date</th>
                    <th class="p-2 border text-center">Action</th>
                </tr>
                </thead>
                <tbody>
                <?php while ($row = $result->fetch_assoc()): ?>
                    <tr class="hover:bg-gray-50">

                        <td class="p-2 border">
                            <?= htmlspecialchars($row['article_nom']); ?>
                        </td>

                        <td class="p-2 border">
                            <?= htmlspecialchars($row['categorie_article']); ?>
                        </td>

                        <td class="p-2 border">
                            <?= htmlspecialchars($row['responsable_production']); ?></td>
                            <td class="p-2 border"><?= htmlspecialchars($row['quantite']); ?></td>
                            <td class="p-2 border"><?= htmlspecialchars($row['date_ajout']); ?></td>
                            <td class="p-2 border text-center">
    <div class="flex items-center justify-center gap-2">

        <button onclick="openEditProduit(
    '<?= $row['id'] ?>',
    '<?= $row['article_id'] ?>',
    '<?= htmlspecialchars($row['responsable_production']) ?>',
    '<?= $row['quantite'] ?>'
)"
class="text-blue-600 hover:text-blue-800"
title="Modifier">

            <svg xmlns="http://www.w3.org/2000/svg"
                 class="w-5 h-5"
                 fill="none"
                 viewBox="0 0 24 24"
                 stroke="currentColor">
                <path stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M11 5h2M5 21h14M7 17l10-10a2.828 2.828 0 114 4L11 21H7v-4z"/>
            </svg>
        </button>

        <form method="POST" onsubmit="return confirm('Supprimer cette production ?')">
    <input type="hidden" name="delete_id" value="<?= $row['id'] ?>">

    <button type="submit"
        class="text-red-600 hover:text-red-800"
        title="Supprimer">

        <svg xmlns="http://www.w3.org/2000/svg"
             class="w-5 h-5"
             fill="none"
             viewBox="0 0 24 24"
             stroke="currentColor">
            <path stroke-linecap="round"
                  stroke-linejoin="round"
                  stroke-width="2"
                  d="M6 7h12M9 7V4h6v3m-8 0v13h10V7"/>
        </svg>
    </button>
</form>

    </div>
</td>
                    </tr>
                <?php endwhile; ?>
                </tbody>

            </table>
        </div>
    </main>


    <!-- ================= MODAL MODIFIER PRODUIT ================= -->
<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">

<div class="bg-white rounded-xl p-6 w-full max-w-md shadow-lg">

<h4 class="text-lg font-bold mb-4">Modifier Production</h4>

<form method="POST" class="space-y-3">

<input type="hidden" name="edit_id" id="edit_id">

<!-- PRODUIT -->
<select name="edit_article" id="edit_article"
class="w-full border rounded-lg px-3 py-2">
<?php
$articlesFinis->data_seek(0); // reset curseur
while($a = $articlesFinis->fetch_assoc()):
?>
<option value="<?= $a['id'] ?>">
    <?= htmlspecialchars($a['nom']) ?>
</option>
<?php endwhile; ?>
</select>

<!-- RESPONSABLE -->
<input type="text" name="edit_responsable" id="edit_responsable"
class="w-full border rounded-lg px-3 py-2">

<!-- QUANTITE -->
<input type="number" name="edit_quantite" id="edit_quantite"
class="w-full border rounded-lg px-3 py-2">

<div class="flex justify-end gap-2 pt-3">
<button type="button" onclick="closeEditProduit()"
class="px-4 py-2 border rounded-lg">Annuler</button>

<button class="px-4 py-2 bg-green-600 text-white rounded-lg">
Enregistrer
</button>
</div>

</form>

</div>
</div>


<script>
function openEditProduit(id, article, responsable, quantite){

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_article").value = article;
    document.getElementById("edit_responsable").value = responsable;
    document.getElementById("edit_quantite").value = quantite;

    document.getElementById("editModal").classList.remove("hidden");
}

function closeEditProduit(){
    document.getElementById("editModal").classList.add("hidden");
}
</script>

</body>
</html>
