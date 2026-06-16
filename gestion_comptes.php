
<?php
session_start();
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

$utilisateurId = $_SESSION['utilisateur_id'];
$roleActuel = $_SESSION['type_compte'] ?? 'employe';

/* =========================
   AJOUT UTILISATEUR (ADMIN)
   ========================= */
if ($roleActuel === 'admin' && isset($_POST['ajouter'])) {

    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $motdepasse = password_hash($_POST['motdepasse'], PASSWORD_DEFAULT);
    $role = $_POST['role'];

    $stmt = $conn->prepare("
        INSERT INTO utilisateurs (nom, email, motdepasse, role)
        VALUES (?, ?, ?, ?)
    ");
    $stmt->bind_param("ssss", $nom, $email, $motdepasse, $role);
    $stmt->execute();

$nouvelUtilisateurId = $conn->insert_id;

// Permissions par défaut
$pages = [
    'dashboard.php',
    'vente.php',
    'partenaires.php'
];

foreach($pages as $page){

    $stmtPerm = $conn->prepare("
        INSERT INTO permissions
        (utilisateur_id, page, autorise)
        VALUES (?, ?, 1)
    ");

    $stmtPerm->bind_param(
        "is",
        $nouvelUtilisateurId,
        $page
    );

    $stmtPerm->execute();
}

}

/* =========================
   MODIFICATION (ADMIN)
   ========================= */
if ($roleActuel === 'admin' && isset($_POST['modifier'])) {

    $id = intval($_POST['id']);
    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $role = $_POST['role'];

    if ($id !== $utilisateurId) { // sécurité
        $stmt = $conn->prepare("
            UPDATE utilisateurs 
            SET nom = ?, email = ?, role = ?
            WHERE id = ?
        ");
        $stmt->bind_param("sssi", $nom, $email, $role, $id);
        $stmt->execute();
    }
}

/* =========================
   SUPPRESSION (ADMIN)
   ========================= */
if ($roleActuel === 'admin' && isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    if ($id !== $utilisateurId) { // ne pas se supprimer
        $stmt = $conn->prepare("DELETE FROM utilisateurs WHERE id = ?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
    }
}

/* =========================
   RÉCUPÉRATION UTILISATEURS
   ========================= */
$liste = $conn->query("SELECT * FROM utilisateurs ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Gestion des comptes</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 min-h-screen p-4">

<div class="max-w-4xl mx-auto bg-white p-6 rounded shadow">

    <h1 class="text-2xl font-bold mb-4">Gestion des comptes utilisateurs</h1>

    <!-- AJOUT UTILISATEUR -->
    <?php if ($roleActuel === 'admin'): ?>
    <div class="bg-gray-50 p-4 mb-6 rounded border">

        <h2 class="text-lg font-semibold mb-2">Créer un nouvel utilisateur</h2>

        <form method="POST" class="grid grid-cols-1 gap-4">
            <input type="hidden" name="ajouter">

            <input type="text" name="nom" class="border p-2 rounded" placeholder="Nom complet" required>
            <input type="email" name="email" class="border p-2 rounded" placeholder="Email" required>
            <input type="password" name="motdepasse" class="border p-2 rounded" placeholder="Mot de passe" required>

            <select name="role" class="border p-2 rounded">
                <option value="employe">Employé</option>
                <option value="admin">Administrateur</option>
            </select>

            <button class="bg-blue-600 hover:bg-blue-700 text-white p-2 rounded">
                Ajouter
            </button>
        </form>
    </div>
    <?php endif; ?>

    <!-- LISTE UTILISATEURS -->
    <table class="w-full border text-sm">
        <thead class="bg-gray-200">
            <tr>
                <th class="border p-2">Nom</th>
                <th class="border p-2">Email</th>
                <th class="border p-2">Rôle</th>
                <th class="border p-2">Actions</th>
            </tr>
        </thead>

        <tbody>
        <?php while ($u = $liste->fetch_assoc()): ?>
            <tr>
                <td class="border p-2"><?= htmlspecialchars($u['nom']) ?></td>
                <td class="border p-2"><?= htmlspecialchars($u['email']) ?></td>
                <td class="border p-2"><?= htmlspecialchars($u['role']) ?></td>

                <td class="border p-2 text-center">

                <?php if ($roleActuel === 'admin' && $u['id'] !== $utilisateurId): ?>

                    <!-- FORM MODIFIER -->
                    <form method="POST" class="inline-block">
                        <input type="hidden" name="modifier">
                        <input type="hidden" name="id" value="<?= $u['id'] ?>">

                        <input type="hidden" name="nom" value="<?= htmlspecialchars($u['nom']) ?>">
                        <input type="hidden" name="email" value="<?= htmlspecialchars($u['email']) ?>">
                        <input type="hidden" name="role" value="<?= $u['role'] ?>">

                        <a href="modifier_utilisateur.php?id=<?= $u['id'] ?>" 
                           class="text-blue-600 hover:underline mr-2">
                            Modifier
                        </a>
                    </form>

                    <a href="?delete=<?= $u['id'] ?>"
                       class="text-red-600 hover:underline"
                       onclick="return confirm('Supprimer cet utilisateur ?');">
                        Supprimer
                    </a>

                <?php else: ?>
                    -
                <?php endif; ?>

                </td>
            </tr>
        <?php endwhile; ?>
        </tbody>
    </table>

    <a href="parametres.php" class="block text-center text-blue-600 mt-6">Retour</a>

</div>

</body>
</html>
