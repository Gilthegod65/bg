<?php
session_start();
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// 🔹 Connexion base de données
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// 🔹 Récupération du logo du site
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = ($logoData && $logoData['logo']) ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

// 🔹 Récupération des infos utilisateur
$utilisateur_id = $_SESSION['utilisateur_id'];
$table = $_SESSION['table_source'] ?? 'utilisateurs';

if($table == 'administrateur'){

    $res = $conn->prepare("
        SELECT nom, role, photo
        FROM administrateur
        WHERE id = ?
    ");

}else{

    $res = $conn->prepare("
        SELECT nom, role, photo
        FROM utilisateurs
        WHERE id = ?
    ");

}

$res->bind_param("i", $utilisateur_id);
$res->execute();
$user = $res->get_result()->fetch_assoc();
$res->bind_param("i", $utilisateur_id);
$res->execute();
$user = $res->get_result()->fetch_assoc();

// 🔹 Photo utilisateur
$userPhoto = (!empty($user['photo']) && file_exists("uploads/".$user['photo']))
    ? "uploads/".$user['photo']
    : "assets/logo.png";
?>

<!-- 🔸 Header global -->
<header class="flex flex-col md:flex-row items-center justify-between mb-4 bg-white p-3 rounded shadow-sm gap-3">
    
    <!-- 🔹 Partie gauche : Logo + Nom du site -->
    <div class="flex items-center gap-3">
        <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded-full">

        <img src="<?= htmlspecialchars($siteLogo); ?>" class="h-10">

        <span class="font-bold text-xl"><?= htmlspecialchars($nomEntreprise ?? 'Boulangerie'); ?></span>

        <div>
            <h2 class="text-base font-semibold text-gray-800 leading-tight">Boulangerie</h2>
            <p class="text-xs text-gray-500">Espace admin</p>
        </div>
    </div>

    <!-- 🔹 Barre de recherche -->
    <form method="GET" class="flex items-center w-full md:w-1/3 border rounded overflow-hidden">
        <input type="text" 
               name="search" 
               value="<?= isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>" 
               placeholder="🔍 Rechercher un produit ou une vente..." 
               class="flex-1 px-3 py-2 text-sm outline-none">

        <button type="submit" class="bg-amber-600 text-white px-3 hover:bg-amber-700 text-sm">
            OK
        </button>
    </form>

    <!-- 🔹 Partie droite : utilisateur -->
    <div class="flex items-center gap-2">
        <div class="text-right">
            <div class="font-medium text-sm text-gray-800">
                <?= htmlspecialchars($user['nom'] ?? 'Utilisateur'); ?>
            </div>

            <div class="text-xs text-gray-500">
                <?= htmlspecialchars($user['role'] ?? ''); ?>
            </div>
        </div>

        <img src="<?= htmlspecialchars($userPhoto); ?>" class="w-8 h-8 rounded-full object-cover">
    </div>
</header>