<?php
session_start();
require_once 'verifier_permission.php';

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// Onglet actif (pour menu)
$tab = $_GET['tab'] ?? 'logo';

// Connexion
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);
$nomEntreprise = $conn->query("SELECT nom_entreprise FROM parametres WHERE id=1")
                     ->fetch_assoc()['nom_entreprise'] ?? '';
// Récupération du titre actuel
$titreActuel = $conn->query("SELECT titre_accueil FROM parametres WHERE id=1")->fetch_assoc()['titre_accueil'] ?? "Bienvenue chez Diallo Store";

// Traitement POST du titre défilant
if(isset($_POST['submit_titre'])){
    $nouveauTitre = trim($_POST['titre_accueil']);
    if($nouveauTitre !== ""){
        $stmt = $conn->prepare("UPDATE parametres SET titre_accueil=? WHERE id=1");
        $stmt->bind_param("s",$nouveauTitre);
        $stmt->execute();
        $titreActuel = $nouveauTitre; // mettre à jour la variable
        $success = true;
    } else {
        $error = "Le titre ne peut pas être vide.";
    }
}

// Vérifier si la ligne id=1 existe
$conn->query("INSERT INTO parametres (id, logo) 
              SELECT 1, NULL WHERE NOT EXISTS (SELECT 1 FROM parametres WHERE id=1)");

// Récupération du logo actuel
$param = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$logoActuel = ($param && $param['logo']) ? "uploads/" . $param['logo'] : "assets/logo-default.png";



$error = '';
$success = false;

// Upload du logo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ================= LOGO =================
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $fichier = $_FILES['logo'];

        $ext = strtolower(pathinfo($fichier['name'], PATHINFO_EXTENSION));
        $allowed_ext = ['jpg','jpeg','png','gif','webp','bmp'];

        if (in_array($ext, $allowed_ext)) {

            $nomFichier = time().'_logo.'.$ext;
            $chemin = 'uploads/'.$nomFichier;

            if (move_uploaded_file($fichier['tmp_name'], $chemin)) {

                $stmt = $conn->prepare("UPDATE parametres SET logo = ? WHERE id = 1");
                $stmt->bind_param("s", $nomFichier);
                $stmt->execute();

                $logoActuel = "uploads/".$nomFichier;
                $success = true;
            }

        } else {
            $error = "Format logo non supporté.";
        }
    }

$paramData = $conn->query("SELECT * FROM parametres WHERE id=1")->fetch_assoc();
    // ================= SLIDER =================
    if(isset($_POST['submit_slider'])){

        for($i=1;$i<=6;$i++){

            if(isset($_FILES['slider'.$i]) && $_FILES['slider'.$i]['error'] === UPLOAD_ERR_OK){

                $file = $_FILES['slider'.$i];

                // Extension
                $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

                // Formats autorisés
                $allowed_ext = ['jpg','jpeg','png','gif','webp','bmp'];

                if(in_array($ext, $allowed_ext)){

                    // Nom unique
                    $newName = time().'_slide'.$i.'.'.$ext;
                    $path = 'uploads/'.$newName;

                    if(move_uploaded_file($file['tmp_name'], $path)){

    $colonne = "slider" . $i;

    // Vérifie si la colonne existe
    $check = $conn->query("SHOW COLUMNS FROM parametres LIKE '$colonne'");

    if ($check->num_rows > 0) {

        $stmt = $conn->prepare("UPDATE parametres SET $colonne=? WHERE id=1");
        $stmt->bind_param("s", $newName);
        $stmt->execute();

    } else {

        $error = "La colonne $colonne n'existe pas dans la table parametres.";

    }

}

                } else {
                    $error = "Format non supporté pour le slide $i";
                }
            }
        }

        $success = true;
    }


    // ================= NOM ENTREPRISE =================
    if (!empty($_POST['nom_entreprise'])) {

        $nomEntreprise = trim($_POST['nom_entreprise']);

        $stmt = $conn->prepare("UPDATE parametres SET nom_entreprise = ? WHERE id = 1");
        $stmt->bind_param("s", $nomEntreprise);
        $stmt->execute();

        $success = true;
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paramètres du système </title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen p-4">

<div class="max-w-3xl mx-auto bg-white rounded-lg shadow p-6">

    <!-- BOUTON RETOUR -->
    <a href="dashboard.php" 
       class="inline-block mb-4 px-4 py-2 bg-gray-700 hover:bg-gray-800 text-white rounded">
        Retour vers Accueil
    </a>

    <h1 class="text-2xl font-bold mb-4">Paramètres du système</h1>

  
    <!-- MENU DES ONGLETS -->
<div class="flex border-b mb-6">
    <a href="parametres.php?tab=logo" class="px-4 py-2 <?= $tab=='logo'?'border-b-2 border-blue-600 font-semibold':'' ?>">Logo du site</a>
    <a href="informations_entreprise.php" class="px-4 py-2">Informations de l'entreprise</a>
    <a href="gestion_comptes.php" class="px-4 py-2">Comptes utilisateurs</a>
    <a href="parametres.php?tab=accueil_anime" class="px-4 py-2 <?= $tab=='accueil_anime'?'border-b-2 border-blue-600 font-semibold':'' ?>">Accueil anime</a>
</div>

    <!-- ONGLET CHANGEMENT DE LOGO -->
    <?php if ($tab == 'logo'): ?>

        <h2 class="text-xl font-semibold mb-4">Changer le logo du site</h2>

        <?php if ($success): ?>
            <div class="bg-green-100 text-green-700 p-3 mb-4 rounded">
                Logo mis à jour avec succès.
            </div>
        <?php elseif ($error): ?>
            <div class="bg-red-100 text-red-700 p-3 mb-4 rounded">
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="mb-6 flex flex-col items-center">
            <img src="<?= $logoActuel ?>" class="w-32 h-32 object-cover rounded border mb-2">
            <p class="text-xs text-gray-500">Logo actuel</p>
        </div>
<form method="POST" enctype="multipart/form-data">
    <input type="file" name="logo" class="border p-2 rounded w-full mb-4">
    <input type="text" name="nom_entreprise" value="<?= htmlspecialchars($nomEntreprise ?? '') ?>"
           placeholder="Nom de l'entreprise" class="border p-2 rounded w-full mb-4">
    <button class="w-full bg-blue-600 hover:bg-blue-700 text-white p-2 rounded">
        Mettre à jour
    </button>
</form>

    <?php endif; ?>


    <?php if ($tab == 'accueil_anime'): ?>

<h2 class="text-xl font-semibold mb-4">Modifier le slider d'accueil</h2>

<?php if ($success): ?>
    <div class="bg-green-100 text-green-700 p-3 mb-4 rounded">
        Opération réussie.
    </div>
<?php elseif ($error): ?>
    <div class="bg-red-100 text-red-700 p-3 mb-4 rounded">
        <?= htmlspecialchars($error) ?>
    </div>
<?php endif; ?>

<!-- Formulaire Slider -->
<form method="POST" enctype="multipart/form-data" class="grid grid-cols-1 md:grid-cols-2 gap-4">
<?php
for($i=1;$i<=6;$i++){
    $slide = $paramData['slider'.$i] ?? null;
    $paramData = $conn->query("SELECT * FROM parametres WHERE id=1")->fetch_assoc();
    $imagePath = $slide ? "uploads/$slide" : "assets/b$i.jpg";
    echo '<div class="flex flex-col items-center bg-gray-50 p-2 rounded shadow">';
    echo "<img src='$imagePath' class='w-40 h-24 object-cover mb-2 border'>";
    echo "<input type='file' name='slider$i' class='border p-2 rounded w-full mb-2'>";
    echo "<p class='text-sm text-gray-500'>Image $i</p>";
    echo '</div>';
}
?>
<div class="md:col-span-2">
    <button name="submit_slider" class="w-full bg-blue-600 hover:bg-blue-700 text-white p-3 rounded">
        Modifier l'image
    </button>
</div>
</form>

<!-- Formulaire Titre Défilant -->
<h2 class="text-xl font-semibold mb-4 mt-6">Modifier le titre défilant</h2>
<form method="POST" class="mb-6 flex flex-col md:flex-row gap-2 items-center">
    <input type="text" name="titre_accueil" value="<?= htmlspecialchars($titreActuel) ?>" 
           placeholder="Titre défilant" class="border p-2 rounded w-full md:flex-1">
    <button type="submit" name="submit_titre" 
            class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded">
        Modifier
    </button>
</form>

<?php endif; ?>

</div>

</body>
</html>
