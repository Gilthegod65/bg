<?php
session_start();

$conn = new mysqli("localhost", "root", "", "boulangerie");
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("Erreur : " . $conn->connect_error);
}

// Vérifier si la table existe
$tableCheck = $conn->query("SHOW TABLES LIKE 'informations_entreprise'");
if ($tableCheck->num_rows === 0) {
    die("<h3 style='color:red;'>Erreur : La table 'informations_entreprise' n'existe pas.<br>
    Veuillez la créer dans phpMyAdmin.</h3>");
}

// Récupérer les infos actuelles
$sql = "SELECT * FROM informations_entreprise LIMIT 1";
$result = $conn->query($sql);
$info = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;

$message = "";

// Traitement formulaire
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = $_POST['nom'] ?? '';
    $email = $_POST['email'] ?? '';
    $telephone = $_POST['telephone'] ?? '';
    $adresse = $_POST['adresse'] ?? '';
    $description = $_POST['description'] ?? '';
    $ifu = $_POST['ifu'] ?? '';
    $rccm = $_POST['rccm'] ?? '';


    $logoName = $info['logo'] ?? null;

    // Upload logo
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {

        $allowed = ['image/png', 'image/jpeg', 'image/jpg', 'image/gif'];

        if (in_array($_FILES['logo']['type'], $allowed)) {

            $logoName = time() . "_" . basename($_FILES['logo']['name']);
            move_uploaded_file($_FILES['logo']['tmp_name'], "uploads/" . $logoName);
        }
    }

    // UPDATE ou INSERT
    if ($info) {
        $stmt = $conn->prepare("
            UPDATE informations_entreprise 
            SET nom=?, email=?, telephone=?, adresse=?, description=?, logo=?, ifu=?, rccm=?, date_ajout=NOW()
            WHERE id=?


        ");
        $stmt->bind_param("ssssssssi", $nom, $email, $telephone, $adresse, $description, $logoName, $ifu, $rccm, $info['id']);
        $stmt->execute();
    } 
    else {
        $stmt = $conn->prepare("
            INSERT INTO informations_entreprise (nom, email, telephone, adresse, description, logo, ifu, rccm, date_ajout)VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->bind_param("ssssssss", $nom, $email, $telephone, $adresse, $description, $logoName, $ifu, $rccm);
        $stmt->execute();
    }

    $message = "Informations mises à jour avec succès !";

    // Recharger données
    $result = $conn->query("SELECT * FROM informations_entreprise LIMIT 1");
    $info = $result->fetch_assoc();
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier informations entreprise</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen flex items-center justify-center p-6">

<div class="bg-white p-8 rounded-2xl shadow-lg w-full max-w-lg">

    <h2 class="text-2xl font-bold text-center mb-6">Modifier les informations de l'entreprise</h2>

    <?php if (!empty($message)) : ?>
        <div class="bg-green-100 text-green-700 p-3 rounded mb-4 text-center font-semibold">
            <?= $message ?>
        </div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="space-y-4">

        <!-- Nom -->
        <div>
            <label class="font-semibold">Nom de l'entreprise</label>
            <input type="text" name="nom" required
                   value="<?= htmlspecialchars($info['nom'] ?? '') ?>"
                   class="w-full border rounded p-2 focus:ring focus:ring-blue-300 outline-none">
        </div>

        <!-- Adresse -->
        <div>
            <label class="font-semibold">Adresse</label>
            <input type="text" name="adresse"
                   value="<?= htmlspecialchars($info['adresse'] ?? '') ?>"
                   class="w-full border rounded p-2 focus:ring focus:ring-blue-300 outline-none">
        </div>

        <!-- Téléphone -->
        <div>
            <label class="font-semibold">Téléphone</label>
            <input type="text" name="telephone"
                   value="<?= htmlspecialchars($info['telephone'] ?? '') ?>"
                   class="w-full border rounded p-2 focus:ring focus:ring-blue-300 outline-none">
        </div>

        <!-- Email -->
        <div>
            <label class="font-semibold">Email</label>
            <input type="email" name="email"
                   value="<?= htmlspecialchars($info['email'] ?? '') ?>"
                   class="w-full border rounded p-2 focus:ring focus:ring-blue-300 outline-none">
        </div>

        <!-- IFU -->
<div>
    <label class="font-semibold">IFU</label>
    <input type="text" name="ifu"
           value="<?= htmlspecialchars($info['ifu'] ?? '') ?>"
           class="w-full border rounded p-2">
</div>

<!-- RCCM -->
<div>
    <label class="font-semibold">RCCM</label>
    <input type="text" name="rccm"
           value="<?= htmlspecialchars($info['rccm'] ?? '') ?>"
           class="w-full border rounded p-2">
</div>


        <!-- Description -->
        <div>
            <label class="font-semibold">Description</label>
            <textarea name="description" rows="4"
                      class="w-full border rounded p-2 focus:ring focus:ring-blue-300 outline-none"><?= htmlspecialchars($info['description'] ?? '') ?></textarea>
        </div>

        <!-- Logo actuel -->
        <?php if (!empty($info['logo'])) : ?>
            <div class="text-center">
                <p class="font-semibold">Logo actuel</p>
                <img src="uploads/<?= htmlspecialchars($info['logo']) ?>" class="w-32 mx-auto rounded border mt-2">
            </div>
        <?php endif; ?>

        <!-- Nouveau logo -->
        <div>
            <label class="font-semibold">Nouveau logo</label>
            <input type="file" name="logo" accept="image/*"
                   class="w-full border rounded p-2 bg-gray-50">
        </div>

        <!-- Boutons -->
        <div class="flex justify-between mt-6">
            <a href="parametres.php"
               class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded">
                Retour
            </a>

            <button type="submit"
                    class="bg-blue-600 hover:bg-blue-700 text-white px-5 py-2 rounded font-semibold">
                Enregistrer
            </button>
        </div>

    </form>

</div>

</body>
</html>
