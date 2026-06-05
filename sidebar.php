<?php 
$pageActive = basename($_SERVER['PHP_SELF']); // Exemple : "sortie.php"

// Connexion pour récupérer le nom de l'entreprise
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

$permissions = [];

if (isset($_SESSION['type_compte']) && $_SESSION['type_compte'] !== 'admin') {

    $user_id = $_SESSION['utilisateur_id'];

    $req = $conn->prepare("
        SELECT page
        FROM permissions
        WHERE utilisateur_id = ?
        AND autorise = 1
    ");

    $req->bind_param("i", $user_id);
    $req->execute();

    $res = $req->get_result();

    while($row = $res->fetch_assoc()){
        $permissions[] = $row['page'];
    }
}

// Récupération du nom de l'entreprise
$nomEntrepriseData = $conn->query("SELECT nom_entreprise FROM parametres WHERE id = 1")->fetch_assoc();
$nomEntreprise = $nomEntrepriseData && $nomEntrepriseData['nom_entreprise'] ? $nomEntrepriseData['nom_entreprise'] : "Boulangerie";

$conn->close();
?>

<aside class="w-64 bg-white p-4 border-r min-h-screen">
    <div class="flex items-center gap-3 mb-6">
        <div>
            <div class="font-bold"><?= htmlspecialchars($nomEntreprise) ?></div>
            <div class="text-sm text-gray-500"><?= isset($userRole) ? htmlspecialchars($userRole) : 'Admin'; ?></div>
        </div>
    </div>

    <nav class="space-y-2 text-sm">
        <a href="dashboard.php" class="block p-2 rounded <?= $pageActive === 'dashboard.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">🏠 Accueil</a>
<a href="partenaires.php" class="block p-2 rounded <?= $pageActive === 'partenaires.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">🤝 Nos Partenaires</a>
<a href="articles.php" class="block p-2 rounded <?= $pageActive === 'articles.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">📦 Nos Articles</a>
        <a href="entree.php" class="block p-2 rounded <?= $pageActive === 'entree.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">📥  Entrées vers le Magasin</a>
        <a href="sortie.php" class="block p-2 rounded <?= $pageActive === 'sortie.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">📤 Sorties vers le Fournil</a>
        <a href="produits.php" class="block p-2 rounded <?= $pageActive === 'produits.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">🍞 Nouvelles Productions</a>
        <a href="vente.php" class="block p-2 rounded <?= $pageActive === 'vente.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">💰 Ventes</a>
        <a href="personnels.php" class="block p-2 rounded <?= $pageActive === 'personnels.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">👥 Personnels</a>
<a href="usage.php" class="block p-2 rounded <?= $pageActive === 'usage.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">🎁 DONS et Usages internes</a>
<a href="corbeille.php" class="block p-2 rounded <?= $pageActive === 'corbeille.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">🗑 Articles gâtés / Corbeille</a>

        <a href="magasin.php" class="block p-2 rounded <?= $pageActive === 'magasin.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">🏪 Magasin stock</a>

<a href="unite.php" class="block p-2 rounded <?= $pageActive === 'unite.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">⚖️ Unité de mesure</a>
        <a href="rapport.php" class="block p-2 rounded <?= $pageActive === 'rapport.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">📄 Rapports</a>

<a href="bilan.php" class="block p-2 rounded <?= $pageActive === 'bilan.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">📊 Bilan Global</a>

        <a href="parametres.php" class="block p-2 rounded <?= $pageActive === 'parametre.php' ? 'bg-amber-600 text-white' : 'hover:bg-gray-100'; ?>">⚙️ Paramètre</a>
        <a href="logout.php" class="block p-2 rounded text-red-600 hover:bg-red-50">🚪 Déconnexion</a>
    </nav>
</aside>
