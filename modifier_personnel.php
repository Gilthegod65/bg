<?php
session_start();
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur : ".$conn->connect_error);

$message = "";

// Récupérer l'id du personnel à modifier
if (!isset($_GET['id'])) {
    header("Location: personnels.php");
    exit();
}

$id = intval($_GET['id']);

$type = $_GET['type'] ?? 'user';

$table = ($type === 'admin')
    ? 'administrateur'
    : 'utilisateurs';

$res = $conn->prepare("SELECT nom, email, role, photo FROM $table WHERE id=?");
$res->bind_param("i", $id);
$res->execute();
$personnel = $res->get_result()->fetch_assoc();
$res->close();

if (!$personnel) {
    header("Location: personnels.php");
    exit();
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === "POST") {

    $nom = trim($_POST['nom'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $role = trim($_POST['role'] ?? '');

    if (!empty($nom) && !empty($email) && !empty($role)) {

        $photo = $personnel['photo'];

        if (!empty($_FILES['photo']['name']) && $_FILES['photo']['error'] === 0) {

            $ext = strtolower(pathinfo($_FILES['photo']['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg','jpeg','png','webp'];

            if (in_array($ext, $allowedExt)) {

                $nouveauNom = "personnel_".$id."_".time().".".$ext;
                move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/".$nouveauNom);

                // supprimer ancienne photo
                if ($photo && file_exists("uploads/".$photo)) {
                    unlink("uploads/".$photo);
                }

                $photo = $nouveauNom;
            }
        }
echo "<pre>";
echo "Nom : ".$nom."<br>";
echo "Email : ".$email."<br>";
echo "Role : ".$role."<br>";
echo "Table : ".$table."<br>";
echo "ID : ".$id."<br>";
echo "</pre>";

        $stmt = $conn->prepare("UPDATE $table SET nom=?, email=?, role=?, photo=? WHERE id=?");
        $stmt->bind_param("ssssi", $nom, $email, $role, $photo, $id);
        if ($stmt->execute()) {

    $message = "<p class='text-green-600'>Personnel modifié avec succès !</p>";

    // Recharger les nouvelles données
    $res = $conn->prepare("SELECT nom, email, role, photo FROM $table WHERE id=?");
    $res->bind_param("i", $id);
    $res->execute();
    $personnel = $res->get_result()->fetch_assoc();
    $res->close();

} else {

    echo "Erreur SQL : " . $stmt->error;

}

$stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Modifier Personnel</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 flex items-center justify-center min-h-screen">

<div class="bg-white p-6 rounded shadow w-full max-w-md">
<h2 class="text-2xl font-semibold mb-4">Modifier le personnel</h2>
<pre>
ID : <?= $id ?>
TYPE : <?= $type ?>
TABLE : <?= $table ?>
ROLE ACTUEL : <?= htmlspecialchars($personnel['role']) ?>
</pre>
<form method="POST" enctype="multipart/form-data" class="space-y-4">
    <div>
        <label class="block text-sm font-medium">Nom</label>
        <input type="text" name="nom" value="<?= htmlspecialchars($personnel['nom']) ?>" class="w-full border px-3 py-2 rounded" required>
    </div>
    <div>
        <label class="block text-sm font-medium">Email</label>
        <input type="email" name="email" value="<?= htmlspecialchars($personnel['email']) ?>" class="w-full border px-3 py-2 rounded" required>
    </div>
    <div>
    <label class="block text-sm font-medium">Rôle</label>

    <input type="text"
        value="<?= htmlspecialchars($personnel['role']) ?>"
        class="w-full border px-3 py-2 rounded bg-gray-100 text-gray-600 cursor-not-allowed"
        readonly>

    <input type="hidden"
        name="role"
        value="<?= htmlspecialchars($personnel['role']) ?>">
</div>
    <div>
        <label class="block text-sm font-medium">Photo</label>
        <input type="file" name="photo" class="w-full border px-3 py-2 rounded">
        <?php if ($personnel['photo']): ?>
            <img src="uploads/<?= $personnel['photo'] ?>" alt="photo" class="w-20 h-20 rounded mt-2 object-cover">
        <?php endif; ?>
    </div>
    <button type="submit" class="w-full bg-blue-600 text-white py-2 rounded hover:bg-blue-700 transition">Modifier</button>
</form>

<?= $message ?>
<a href="personnels.php" class="block mt-4 text-center text-gray-600 underline">Retour à la liste</a>
</div>

</body>
</html>
