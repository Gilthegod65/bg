<?php
session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}


$conn = new mysqli("localhost", "root", "", "boulangerie");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

if ($conn->connect_error) die("Erreur : " . $conn->connect_error);



// =====================
// 🔥 ALERTES RÉELLES PAR ARTICLE
// =====================
$alertes_seuil = [];

$sqlAlert = "
SELECT 
    a.id,
    a.nom,
    a.categorie,
    a.seuil_tolerance,
    (
        COALESCE(SUM(e.quantite),0)
        -
        COALESCE(SUM(s.quantite),0)
    ) AS stock_restant
FROM articles a
LEFT JOIN entrees e ON e.article_id = a.id
LEFT JOIN sorties s ON s.article_id = a.id
GROUP BY a.id, a.nom, a.categorie, a.seuil_tolerance
";

$resAlert = $conn->query($sqlAlert);

if ($resAlert) {
    while ($row = $resAlert->fetch_assoc()) {
        if ($row['stock_restant'] <= $row['seuil_tolerance']) {
            $alertes_seuil[$row['categorie']][] =
                $row['nom'] . " (reste: " . $row['stock_restant'] . ")";
        }
    }
}
// ================== STOCK MAGASIN ==================

// MATIÈRES PREMIÈRES = ce qui vient de entree.php
$matieres = $conn->query("
    SELECT 
        a.nom AS produit,
        COALESCE(SUM(e.quantite),0) AS total_entree,
        MAX(e.date_entree) AS derniere_entree
    FROM entrees e
    LEFT JOIN articles a ON e.article_id = a.id
    GROUP BY a.id, a.nom
");

// PRODUITS FINIS = ce qui vient de sortie.php
$produits = $conn->query("
    SELECT 
        a.nom AS produit,
        SUM(s.quantite) AS total_sortie,
        MAX(s.date_sortie) AS derniere_sortie,
        u.nom AS utilisateur
    FROM sorties s
    LEFT JOIN articles a ON s.article_id = a.id
    LEFT JOIN utilisateurs u ON u.id = s.cree_par
    GROUP BY a.id, a.nom, u.nom
");


// ✅ Récupération du logo
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

// ✅ Récupération des infos utilisateur
$utilisateur_id = $_SESSION['utilisateur_id'];

$user = null;

// Recherche dans utilisateurs
$stmt = $conn->prepare("
    SELECT nom, role, photo
    FROM utilisateurs
    WHERE id = ?
");
$stmt->bind_param("i", $utilisateur_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

// Si non trouvé → recherche dans administrateur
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

// ✅ Fonction pour récupérer les stocks
// // ✅ Fonction pour récupérer les stocks
function getStocks($conn, $type) {
    $sql = "
        SELECT 
            e.produit,
            COALESCE(SUM(e.quantite), 0) AS total_entree,
            COALESCE((
                SELECT SUM(s.quantite)
                FROM sorties s 
                WHERE s.produit = e.produit
            ), 0) AS total_sortie
        FROM entrees e
        WHERE e.type = ?
        GROUP BY e.produit
    ";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $type);
    $stmt->execute();
    $result = $stmt->get_result();

    $stocks = [];
    while ($row = $result->fetch_assoc()) {
        $row['stock_restant'] = $row['total_entree'] - $row['total_sortie'];
        $row['alerte'] = $row['stock_restant'] < 10;
        $stocks[] = $row;
    }

    return $stocks;
}

// ================== STOCK MAGASIN ==================

$sqlMatieres = "
SELECT 
    a.nom AS produit,
    COALESCE(SUM(e.quantite),0) AS total_entree,
    COALESCE(SUM(s.quantite),0) AS total_sortie,
    (COALESCE(SUM(e.quantite),0) - COALESCE(SUM(s.quantite),0)) AS stock_restant,
    MAX(e.date_entree) AS derniere_entree
FROM articles a
LEFT JOIN entrees e ON e.article_id = a.id
LEFT JOIN sorties s ON s.article_id = a.id
GROUP BY a.id, a.nom, a.categorie, a.seuil_tolerance
ORDER BY a.nom
";

// MATIÈRES PREMIÈRES
$resultMatieres = $conn->query("
SELECT 
    a.nom AS produit,

    COALESCE((
        SELECT SUM(e.quantite)
        FROM entrees e
        WHERE e.article_id = a.id
    ),0)

    -

    COALESCE((
        SELECT SUM(u.quantite)
        FROM usages u
        WHERE u.article = a.nom
    ),0)

    -

    COALESCE((
        SELECT SUM(v.quantite)
        FROM ventes v
        WHERE v.article = a.nom
    ),0)

    -

    COALESCE((
        SELECT SUM(c.quantite)
        FROM corbeille c
        WHERE c.article = a.nom
        AND c.categorie = 'matieres'
    ),0)

    AS stock_restant

FROM articles a
WHERE a.categorie='Matières Premières'
");

// PRODUITS FINIS
$resultProduits = $conn->query("
SELECT 
    a.nom AS produit,

    (
        COALESCE((
            SELECT SUM(e.quantite)
            FROM entrees e
            WHERE e.article_id = a.id
        ),0)

        +

        COALESCE((
            SELECT SUM(p.quantite)
            FROM produits p
            WHERE p.article_id = a.id
        ),0)

        -

        COALESCE((
            SELECT SUM(u.quantite)
            FROM usages u
            WHERE u.article = a.nom
        ),0)

        -

        COALESCE((
            SELECT SUM(v.quantite)
            FROM ventes v
            WHERE v.article = a.nom
        ),0)
    ) AS stock_restant

FROM articles a
WHERE a.categorie='Produits finis'
GROUP BY a.id, a.nom
ORDER BY a.nom
");

// BOUTIQUE
$resultBoutique = $conn->query("
SELECT 
    a.nom AS produit,

    COALESCE((
        SELECT SUM(e.quantite)
        FROM entrees e
        WHERE e.article_id = a.id
    ),0)

    -

    COALESCE((
        SELECT SUM(u.quantite)
        FROM usages u
        WHERE u.article = a.nom
    ),0)

    -

    COALESCE((
        SELECT SUM(v.quantite)
        FROM ventes v
        WHERE v.article = a.nom
    ),0)

    -

    COALESCE((
        SELECT SUM(c.quantite)
        FROM corbeille c
        WHERE c.article = a.nom
        AND c.categorie = 'boutique'
    ),0)

    AS stock_restant

FROM articles a
WHERE a.categorie='Boutique'
ORDER BY a.nom
");

// AUTRES
$resultAutres = $conn->query("
SELECT 
    a.nom AS produit,

    COALESCE((
        SELECT SUM(e.quantite)
        FROM entrees e
        WHERE e.article_id = a.id
    ),0)

    -

    COALESCE((
        SELECT SUM(u.quantite)
        FROM usages u
        WHERE u.article = a.nom
    ),0)

    -

    COALESCE((
        SELECT SUM(v.quantite)
        FROM ventes v
        WHERE v.article = a.nom
    ),0)

    -

    COALESCE((
        SELECT SUM(c.quantite)
        FROM corbeille c
        WHERE c.article = a.nom
        AND c.categorie = 'autres'
    ),0)

    AS stock_restant

FROM articles a
WHERE a.categorie='Autres'
ORDER BY a.nom
");


// ------------------ PRODUITS FINIS ------------------
$produits = $conn->query("
SELECT 
    a.nom AS produit,
    SUM(p.quantite) AS total_ajoute,
    COALESCE(SUM(v.quantite),0) AS total_vendu,
    (SUM(p.quantite) - COALESCE(SUM(v.quantite),0)) AS stock_restant,
    MAX(e.unite) AS unite
FROM articles a
LEFT JOIN produits p ON p.article_id = a.id
LEFT JOIN ventes v ON v.article = a.nom
LEFT JOIN entrees e ON e.article_id = a.id
WHERE a.categorie='fini'
GROUP BY a.nom
ORDER BY a.nom
");


$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Magasin - <?= htmlspecialchars($nomEntreprise) ?></title>
<script src="https://cdn.tailwindcss.com"></script>
<style>
    .tab-active { background-color: #2563eb; color: white; }
    .tab-inactive { background-color: #f3f4f6; color: #374151; }
</style>
</head>

<body class="bg-gray-50 min-h-screen flex">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">
    <!-- 🧭 En-tête -->
    <header class="flex items-center justify-between mb-6 bg-white p-3 rounded shadow-sm">
        <div class="flex items-center gap-2">
            <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded">
            <h2 class="text-xl font-semibold text-gray-800">
            🏪 <?= htmlspecialchars($nomEntreprise) ?> | Magasin stock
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

    <!-- 🔘 Onglets -->
    <div class="flex space-x-2 mb-6">
        <button id="btnMatieres" class="tab-active px-4 py-2 rounded font-medium">Matières Premières</button>
        <button id="btnProduits" class="tab-inactive px-4 py-2 rounded font-medium">Produits Finis</button>
        <button id="btnBoutique" class="tab-inactive px-4 py-2 rounded font-medium">Boutique</button>
        <button id="btnAutres" class="tab-inactive px-4 py-2 rounded font-medium">Autres</button>
          <!-- 🔥 Badge seuil -->
        <span id="seuilMagasin"
              class="ml-3 bg-red-100 text-red-700 text-sm font-semibold px-3 py-1 rounded-lg shadow-sm hidden">
        </span>
    </div>
<!-- 📍 Indicateur onglet actif -->
<div id="currentTabLabel" 
     class="mb-4 text-sm font-semibold text-gray-600 bg-white px-4 py-2 rounded shadow-sm">
    Vous êtes dans Matières Premières
</div>

<!-- 🧱 Matières Premières -->
<!-- 🧱 Matières Premières -->
<div id="tabMatieres">
    <section class="bg-white rounded shadow p-4">
        <h3 class="text-lg font-semibold mb-4 text-blue-600">Matières Premières</h3>
        <input 
            type="text" 
            id="searchMatieres"
            placeholder="Rechercher un produit..."
            class="mb-3 px-3 py-2 border rounded w-full text-sm">

        <table id="tableMatieres" class="w-full border-collapse text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left">Articles</th>
                    <th class="px-4 py-2 text-left">Stock Restant</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($m = $resultMatieres->fetch_assoc()): ?>
<tr class="border-t">
    <td class="px-4 py-2">
        <?= htmlspecialchars($m['produit'] ?? '') ?>
    </td>

    <td class="px-4 py-2 font-bold 
    <?= (($m['stock_restant'] ?? 0) <= 0 
        ? 'text-red-700' 
        : (($m['stock_restant'] ?? 0) < 10 
            ? 'text-orange-500' 
            : 'text-green-700')) ?>">
        
        <?= $m['stock_restant'] ?? 0 ?>
    </td>
</tr>
<?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>

<!-- 🍞 Produits Finis -->
<div id="tabProduits" style="display:none;">
    <section class="bg-white rounded shadow p-4">
        <h3 class="text-lg font-semibold mb-4 text-orange-600">Produits Finis</h3>

        <?php if(!empty($alertes_seuil['Produits finis'])): ?>
        <div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-800 rounded shadow-sm animate-pulse">
            ⚠️ Articles critiques :
            <?= implode(", ", array_map('htmlspecialchars', $alertes_seuil['Produits finis'])) ?>
        </div>
        <?php endif; ?>

        <input type="text" id="searchProduits" placeholder="Rechercher un produit..."
               class="mb-3 px-3 py-2 border rounded w-full text-sm">

        <table id="tableProduits" class="w-full border-collapse text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left">Produit</th>
                    <th class="px-4 py-2 text-left">Stock restant</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = $resultProduits->fetch_assoc()): ?>
                <tr class="border-t">
                    <td class="px-4 py-2"><?= htmlspecialchars($p['produit']) ?></td>
                    <td class="px-4 py-2 font-bold <?= ($p['stock_restant'] < 10 ? 'text-red-600' : 'text-green-700') ?>">
                        <?= $p['stock_restant'] ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>
<!-- 🛒 Boutique -->
<div id="tabBoutique" style="display:none;">
    <section class="bg-white rounded shadow p-4">
        <h3 class="text-lg font-semibold mb-4 text-green-600">Boutique</h3>
        <!-- Boutique -->
<?php if(!empty($alertes_seuil['Boutique'])): ?>
<div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-800 rounded shadow-sm animate-pulse">
    ⚠️ Articles critiques :
    <?= implode(", ", array_map('htmlspecialchars', $alertes_seuil['Boutique'])) ?>
</div>
<?php endif; ?>
        <input 
            type="text" 
            id="searchBoutique"
            placeholder="Rechercher un produit..."
            class="mb-3 px-3 py-2 border rounded w-full text-sm">

        <table id="tableBoutique" class="w-full border-collapse text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left">Produit</th>
                    <th class="px-4 py-2 text-left">Stock restant</th>
                </tr>
            </thead>
            <tbody>
               <?php while ($b = $resultBoutique->fetch_assoc()): ?>
                <tr class="border-t">
                    <td class="px-4 py-2"><?= htmlspecialchars($b['produit']) ?></td>
                    <td class="px-4 py-2 font-bold <?= ($b['stock_restant'] < 10 ? 'text-red-600' : 'text-green-700') ?>">
                        <?= $b['stock_restant'] ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>

<!-- ⚙️ Autres -->
<div id="tabAutres" style="display:none;">
    <section class="bg-white rounded shadow p-4">
        <h3 class="text-lg font-semibold mb-4 text-purple-600">Autres</h3>
        <!-- Autres -->
<?php if(!empty($alertes_seuil['Autres'])): ?>
<div class="mb-4 p-3 bg-red-100 border-l-4 border-red-600 text-red-800 rounded shadow-sm animate-pulse">
    ⚠️ Articles critiques :
    <?= implode(", ", array_map('htmlspecialchars', $alertes_seuil['Autres'])) ?>
</div>
<?php endif; ?>
        <input 
            type="text" 
            id="searchAutres"
            placeholder="Rechercher un produit..."
            class="mb-3 px-3 py-2 border rounded w-full text-sm">

        <table id="tableAutres" class="w-full border-collapse text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="px-4 py-2 text-left">Produit</th>
                    <th class="px-4 py-2 text-left">Stock restant</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($a = $resultAutres->fetch_assoc()): ?>
                <tr class="border-t">
                    <td class="px-4 py-2"><?= htmlspecialchars($a['produit']) ?></td>
                    <td class="px-4 py-2 font-bold <?= ($a['stock_restant'] < 10 ? 'text-red-600' : 'text-green-700') ?>">
                        <?= $a['stock_restant'] ?>
                    </td>
                </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </section>
</div>

<!-- 🧠 Script de bascule entre onglets -->
<script>
const tabs = [
    {
        btn:'btnMatieres',
        tab:'tabMatieres',
        message:'Vous êtes dans Matières Premières'
    },
    {
        btn:'btnProduits',
        tab:'tabProduits',
        message:'Vous êtes dans les production'
    },
    {
        btn:'btnBoutique',
        tab:'tabBoutique',
        message:'Vous êtes dans le domaine de la Boutique'
    },
    {
        btn:'btnAutres',
        tab:'tabAutres',
        message:'Vous êtes dans Autres types d\'articles'
    }
];

const currentTabLabel = document.getElementById('currentTabLabel');

function activateTab(targetBtnId, targetTabId, message) {

    tabs.forEach(t => {
        document.getElementById(t.tab).style.display = 'none';
        document.getElementById(t.btn).classList.remove('tab-active');
        document.getElementById(t.btn).classList.add('tab-inactive');
    });

    document.getElementById(targetTabId).style.display = 'block';

    const btn = document.getElementById(targetBtnId);
    btn.classList.remove('tab-inactive');
    btn.classList.add('tab-active');

    if(currentTabLabel){
        currentTabLabel.textContent = message;
    }
}

// événements
tabs.forEach(t => {
    document.getElementById(t.btn).addEventListener('click', () =>
        activateTab(t.btn, t.tab, t.message)
    );
});

// ✅ AU CHARGEMENT (UNE SEULE FOIS)
document.addEventListener("DOMContentLoaded", function(){

    // activer Matières Premières par défaut
    activateTab('btnMatieres', 'tabMatieres', 'Vous êtes dans Matières Premières');

    // seuil
    const seuil = localStorage.getItem("seuilTolerance");
    const badge = document.getElementById("seuilMagasin");

    if(seuil && badge){
        badge.textContent = "Seuil : " + seuil;
        badge.classList.remove("hidden");
    }

});
</script>

</body>
</html>