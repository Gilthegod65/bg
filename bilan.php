<?php  
session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// ✅ Connexion
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// ✅ Logo
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/".$logoData['logo'] : "assets/2.jpg";
$paramData = $conn->query("SELECT logo, nom_entreprise FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $paramData['logo'] ? "uploads/".$paramData['logo'] : "assets/2.jpg";
$nomEntreprise = $paramData['nom_entreprise'] ?? "Ma Boulangerie";

// ✅ Utilisateur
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

// ✅ Recherche
$search = $_GET['search'] ?? "";

// =======================
// 📊 STATISTIQUES GLOBALES
// =======================
$totalProduits = $conn->query("SELECT SUM(quantite) total FROM produits")->fetch_assoc()['total'] ?? 0;
$totalVentes   = $conn->query("SELECT SUM(prix * quantite) AS chiffre FROM ventes")->fetch_assoc()['chiffre'] ?? 0;
$nbTypes       = $conn->query("SELECT COUNT(*) nb FROM produits")->fetch_assoc()['nb'] ?? 0;

// =======================
// 💰 BÉNÉFICES
// =======================
$sqlBenefice = $conn->query("
    SELECT 
        SUM((v.prix_vente - e.prix_achat) * v.quantite) AS benefice
    FROM ventes v
    JOIN articles a 
        ON a.nom COLLATE utf8mb4_unicode_ci 
        = v.article COLLATE utf8mb4_unicode_ci
    JOIN entrees e 
        ON e.article_id = a.id
");
$beneficeTotal = $sqlBenefice->fetch_assoc()['benefice'] ?? 0;

// Bénéfice du jour
$beneficeJour = $conn->query("
    SELECT 
        SUM((v.prix_vente - e.prix_achat) * v.quantite) AS benefice_jour
    FROM ventes v
    JOIN articles a 
    ON a.nom COLLATE utf8mb4_unicode_ci 
    = v.article COLLATE utf8mb4_unicode_ci
JOIN entrees e 
    ON e.article_id = a.id
")->fetch_assoc()['benefice_jour'] ?? 0;



// =======================
// 📦 PRODUITdaS RÉCENTS
// =======================
$produitsRecents = $conn->query("
    SELECT 
        a.nom AS produit,
        e.quantite,
        e.prix_achat,
        e.prix_vente,
        IFNULL(e.stock,0) AS stock,
        IFNULL(e.stock_min,0) AS stock_min
    FROM entrees e
    JOIN articles a ON e.article_id = a.id
    ORDER BY e.date_entree DESC
    LIMIT 5
");



// =======================
// 📊 BÉNÉFICE PAR JOUR
// =======================
$beneficeLabels = [];
$beneficeData = [];

$result = $conn->query("
    SELECT 
        DATE(v.date_vente) AS jour,
        SUM((v.prix_vente - e.prix_achat) * v.quantite) AS benefice
    FROM ventes v
    JOIN articles a 
        ON a.nom COLLATE utf8mb4_unicode_ci 
        = v.article COLLATE utf8mb4_unicode_ci
    JOIN entrees e 
        ON e.article_id = a.id
    GROUP BY DATE(v.date_vente)
    ORDER BY jour ASC
");


$conn->close();
?>

<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Bilan Global- <?= htmlspecialchars($nomEntreprise) ?></title>
<meta name="viewport" content="width=device-width,initial-scale=1">
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body class="bg-gray-50 min-h-screen">
<div class="flex">

<?php include 'sidebar.php'; ?>

<main class="flex-1 p-6">

<header class="flex justify-between items-center bg-white p-4 rounded shadow mb-4">

    <!-- Partie gauche -->
    <div class="flex items-center gap-3">
        <img src="<?= $siteLogo ?>" class="w-10 h-10 rounded">

        <span class="font-bold text-lg">
            <?= htmlspecialchars($nomEntreprise) ?>
        </span>

        <span class="text-gray-400">|</span>

        <h1 class="text-xl font-semibold">Bilan Global</h1>
    </div>

    <!-- Partie droite : UTILISATEUR CONNECTÉ -->
    <div class="flex items-center gap-3">
        <div class="text-right">
            <div class="font-semibold text-sm">
                <?= htmlspecialchars($user['nom']) ?>
            </div>
            <div class="text-xs text-gray-500">
                <?= htmlspecialchars($user['role']) ?>
            </div>
        </div>

        <img src="<?= $userPhoto ?>" 
             class="w-10 h-10 rounded-full object-cover border">
    </div>

</header>


<!-- STATS HORIZONTALES -->
<div class="flex flex-wrap justify-between gap-4 mb-6">

    
    

    <!-- Chiffre d'affaires -->
    <div class="flex-1 min-w-[180px] bg-white p-4 rounded shadow text-center">
        <p>Chiffre d'Affaires</p>
        <div class="text-xs text-gray-500">Explication</div>
        <p>C'est la somme totale de vos ventes</p>
        <div class="text-xs text-gray-400 mt-1" style="color: red;">
            CA = Prix Unitaire x (Quantité en stock + Quantité vendue)
        </div>
       <div class="text-2xl font-bold text-green-600" id="statVentes">
    <?= number_format($totalVentes,0,',',' ') ?> FCFA
</div>
    </div>

    <!-- Charges Opérationnelles -->
     <div class="flex-1 min-w-[180px] bg-white p-4 rounded shadow text-center">
        <p>Charges Opérationnelles</p>
        <div class="text-xs text-gray-500">Explication</div>
        <p>C'est la somme des Charges directes et Charges indirectes</p>
        <div class="text-xs text-gray-400 mt-1" style="color: red;">
            CO = Charges directes + indirectes
        </div>
       <div class="text-2xl font-bold text-green-600" id="statVentes">
    <?= number_format($totalVentes,0,',',' ') ?> FCFA
</div>
    </div>

<!-- Charges comprises -->
     <div class="flex-1 min-w-[180px] bg-white p-4 rounded shadow text-center">
        <p>Charges Comprises</p>
        <div class="text-xs text-gray-500">Explication</div>
        <p>C'est la somme des Charges Opérationnelles, Armortissements et Impôts</p>
        <div class="text-xs text-gray-400 mt-1" style="color: red;">
            CC = Charges Opérationnelles + Armortissements + Impôts
        </div>
       <div class="text-2xl font-bold text-green-600" id="statVentes">
    <?= number_format($totalVentes,0,',',' ') ?> FCFA
</div>
    </div>



</div>



</main>
</div>

<script>
function chargerDashboard() {
    fetch("api_dashboard.php")
        .then(r => r.json())
        .then(data => {

            // ===== STATS =====
            document.getElementById("statProduits").textContent = data.totalProduits;
            document.getElementById("statVentes").textContent =
                Number(data.totalVentes).toLocaleString('fr-FR') + " FCFA";
            document.getElementById("statBenefice").textContent =
                Number(data.beneficeTotal).toLocaleString('fr-FR') + " FCFA";

            // ===== PRODUITS =====
            let htmlProd = "";

            if (data.produits && data.produits.length) {

                data.produits.forEach(p => {
    htmlProd += `
        <tr class="border-t text-sm">
            <td class="px-2 py-2">${p.produit}</td>
            <td class="px-2 py-2 text-center">${p.quantite}</td>
            <td class="px-2 py-2 text-center">${Number(p.prix_achat).toLocaleString('fr-FR')}</td>
            <td class="px-2 py-2 text-center">${Number(p.prix_vente).toLocaleString('fr-FR')}</td>
            <td class="px-2 py-2 text-center ${p.stock <= p.stock_min ? 'text-red-600':''}">
                ${p.stock}
            </td>
        </tr>
    `;
});

            } else {
                htmlProd = `
                    <tr>
                        <td colspan="5" class="text-center py-3 text-gray-400">
                            Aucun produit récent
                        </td>
                    </tr>
                `;
            }

            document.getElementById("tbodyProduits").innerHTML = htmlProd;

            // ===== VENTES =====
            let htmlVentes = "";

            if (data.ventes && data.ventes.length) {

                data.ventes.forEach(v => {
                    let d = new Date(v.date_vente);
                    htmlVentes += `
                        <tr class="border-t text-sm">
                            <td class="px-2 py-2">${v.produit}</td>
                            <td class="px-2 py-2 text-center">${v.quantite}</td>
                            <td class="px-2 py-2 text-center">${Number(v.total).toLocaleString('fr-FR')} FCFA</td>
                            <td class="px-2 py-2 text-center">
                                ${d.toLocaleDateString('fr-FR')} ${d.toLocaleTimeString('fr-FR')}
                            </td>
                        </tr>
                    `;
                });

            } else {
                htmlVentes = `
                    <tr>
                        <td colspan="4" class="text-center py-3 text-gray-400">
                            Aucune vente récente
                        </td>
                    </tr>
                `;
            }

            document.getElementById("tbodyVentes").innerHTML = htmlVentes;

        })
        .catch(err => console.error("Erreur AJAX:", err));
}

// ⚡ rafraîchissement toutes les 5 secondes
setInterval(chargerDashboard, 5000);

// ⚡ premier chargement
chargerDashboard();
</script>


</body>
</html>
