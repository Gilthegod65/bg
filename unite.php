<?php

session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';
// Connexion DB
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// ✅ Récupération du logo
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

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



// Supprimer une unité
if(isset($_GET['supprimer'])){
    $id = intval($_GET['supprimer']);
    $stmt = $conn->prepare("DELETE FROM unites WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $message = "Unité supprimée avec succès!";
}

// Modifier une unité
if(isset($_POST['modifier'])){
    $id = intval($_POST['id']);
    $nom_unite = htmlspecialchars(trim($_POST['nom_unite']));
    if(!empty($nom_unite)){
        $stmt = $conn->prepare("UPDATE unites SET nom_unite=? WHERE id=?");
        $stmt->bind_param("si", $nom_unite, $id);
        $stmt->execute();
        $message = "Unité modifiée avec succès!";
    } else {
        $error = "Veuillez entrer une unité valide.";
    }
}

// Pré-remplissage lors de modification
$unite_edit = "";
if(isset($_GET['modifier'])){
    $id_edit = intval($_GET['modifier']);
    $result_edit = $conn->query("SELECT * FROM unites WHERE id = $id_edit");
    if($result_edit->num_rows > 0){
        $row_edit = $result_edit->fetch_assoc();
        $unite_edit = $row_edit['nom_unite'];
    }
}

// Récupérer toutes les unités
$result = $conn->query("SELECT * FROM unites ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Unité de mesure - Dashboard</title>
<script src="https://cdn.tailwindcss.com"></script>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body class="bg-gray-100">



<div class="flex">
  <!-- Sidebar -->
  <?php include 'sidebar.php'; ?>

  <!-- Contenu principal -->
  <div class="flex-1 p-6">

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


    <!-- Messages -->
    <?php if(isset($message)): ?>
      <div class="bg-green-100 text-green-800 p-3 rounded mb-4"><?= $message ?></div>
    <?php endif; ?>
    <?php if(isset($error)): ?>
      <div class="bg-red-100 text-red-800 p-3 rounded mb-4"><?= $error ?></div>
    <?php endif; ?>

    <!-- Formulaire d'ajout / modification -->
    <div class="bg-white p-4 rounded shadow mb-6">
      <form method="POST" class="flex gap-2">
        <input type="text" name="nom_unite"
value="<?= htmlspecialchars($unite_edit) ?>"
placeholder="Ex: Kg, L, g..."
class="border p-2 rounded flex-1">
        <input type="hidden" name="id" value="<?= isset($_GET['modifier']) ? intval($_GET['modifier']) : '' ?>">
        <button type="submit" name="<?= isset($_GET['modifier']) ? 'modifier' : 'ajouter' ?>" class="bg-blue-500 text-white px-4 py-2 rounded hover:bg-blue-600">
          <?= isset($_GET['modifier']) ? 'Modifier' : 'Ajouter' ?>
        </button>
      </form>
    </div>

    <!-- Tableau des unités -->
    <div class="bg-white p-4 rounded shadow">
      <table class="min-w-full table-auto border-collapse">
        <thead class="bg-gray-200">
          <tr>
            <th class="border px-4 py-2">ID</th>
            <th class="border px-4 py-2">Nom de l'unité</th>
            <th class="border px-4 py-2">Action</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $result->fetch_assoc()): ?>
          <tr class="text-center">
            <td class="border px-4 py-2"><?= $row['id'] ?></td>
            <td class="border px-4 py-2"><?= $row['nom_unite'] ?></td>
            <td class="border px-4 py-2 flex justify-center gap-2">
              <a href="?modifier=<?= $row['id'] ?>" class="text-yellow-500 hover:text-yellow-700"><i class="fa-solid fa-pen-to-square"></i></a>
              <a href="?supprimer=<?= $row['id'] ?>" onclick="return confirm('Voulez-vous vraiment supprimer ?')" class="text-red-500 hover:text-red-700"><i class="fa-solid fa-trash"></i></a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

</body>
</html>