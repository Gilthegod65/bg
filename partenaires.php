<?php
session_start();
require_once 'verifier_permission.php';

/* =========================
   CONNEXION BASE DE DONNÉES
=========================*/
$conn = new mysqli("localhost","root","","boulangerie");
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("Erreur connexion : " . $conn->connect_error);
}

/* =========================
   INFOS ENTREPRISE
=========================*/
$nomEntreprise = "Diallo Store";
$siteLogo = "assets/logo.png";

$resLogo = $conn->query("SELECT logo, nom_entreprise FROM parametres LIMIT 1");

if ($resLogo && $resLogo->num_rows > 0) {
    $data = $resLogo->fetch_assoc();

    if (!empty($data['logo'])) {
        $siteLogo = "uploads/" . $data['logo'];
    }

    if (!empty($data['nom_entreprise'])) {
        $nomEntreprise = $data['nom_entreprise'];
    }
}

/* =========================
   UTILISATEUR CONNECTÉ
=========================*/
$user = [
    "nom" => "Admin",
    "role" => "Administrateur"
];

$userPhoto = "assets/user.png";

if (isset($_SESSION['utilisateur_id'])) {

    $id = $_SESSION['utilisateur_id'];
    $table_source = $_SESSION['table_source'] ?? 'utilisateurs';

    if ($table_source === 'administrateur') {

        $stmt = $conn->prepare("
            SELECT nom, role, photo
            FROM administrateur
            WHERE id=?
        ");

    } else {

        $stmt = $conn->prepare("
            SELECT nom, role, photo
            FROM utilisateurs
            WHERE id=?
        ");

    }

    $stmt->bind_param("i", $id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res && $res->num_rows > 0) {

        $user = $res->fetch_assoc();

        if (!empty($user['photo'])) {

            $chemin = "uploads/" . $user['photo'];

            if (file_exists($chemin)) {
                $userPhoto = "/bg/uploads/" . $user['photo'];
            }
        }
    }
} 

$conn = new mysqli("localhost","root","","boulangerie");
$conn->set_charset("utf8");

$message = "";

// =================== SUPPRIMER =================== 
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']); // Sécurise l'ID
    $stmt = $conn->prepare("DELETE FROM partenaires WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    header("Location: partenaires.php"); // Recharge la page après suppression               
    exit;                        
}



// =================== UPDATE ===================
if ($_SERVER['REQUEST_METHOD'] === 'POST' 
    && isset($_POST['edit_id']) 
    && !empty($_POST['edit_id'])) {

    $id = intval($_POST['edit_id']);
    $type = $_POST['type_partenaire'];
    $nom  = trim($_POST['nom']);
    $prenom = trim($_POST['prenom'] ?? '');
    $tel1 = trim($_POST['telephone1']);
    $tel2 = trim($_POST['telephone2'] ?? '');

    $stmt = $conn->prepare("
        UPDATE partenaires 
        SET type_partenaire=?, nom=?, prenom=?, telephone1=?, telephone2=?
        WHERE id=?
    ");
    $stmt->bind_param("sssssi", $type, $nom, $prenom, $tel1, $tel2, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: partenaires.php");
    exit;
}

/* =========================
   AJOUT PARTENAIRE
=========================*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['type_partenaire']) && empty($_POST['edit_id'])) {
    $type = $_POST['type_partenaire'];
    $nom  = trim($_POST['nom']);
    $prenom = trim($_POST['prenom'] ?? '');
    $tel1 = trim($_POST['telephone1']);
    $tel2 = trim($_POST['telephone2'] ?? '');

    $stmt = $conn->prepare("
        INSERT INTO partenaires
        (type_partenaire, nom, prenom, telephone1, telephone2)
        VALUES (?,?,?,?,?)
    ");

    $stmt->bind_param("sssss",$type,$nom,$prenom,$tel1,$tel2);
    $stmt->execute();
    $stmt->close();

    $message = "✅ Partenaire ajouté avec succès";
}

/* =========================
   FILTRE
=========================*/
$filtre = $_GET['type'] ?? 'all';

if ($filtre !== 'all') {
    $stmt = $conn->prepare("
        SELECT * FROM partenaires
        WHERE type_partenaire=?
        ORDER BY id DESC
    ");
    $stmt->bind_param("s",$filtre);
    $stmt->execute();
    $liste = $stmt->get_result();
} else {
    $liste = $conn->query("SELECT * FROM partenaires ORDER BY id DESC");
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Nos Partenaires</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex">

<?php include "sidebar.php"; ?>

<div class="flex-1 p-6">


    <!-- HEADER -->
    <header class="flex items-center justify-between mb-4 bg-white p-3 rounded shadow-sm">

<div class="flex items-center gap-3">

    <img src="<?= htmlspecialchars($siteLogo ?? '') ?>" 
         alt="Logo"
         class="w-10 h-10 object-contain rounded">

    <h2 class="text-xl font-semibold text-gray-800">
       <?= htmlspecialchars($nomEntreprise) ?> | 🤝 Partenaires
    </h2>

</div>

<div class="flex items-center gap-2">

    <div class="text-right">
        <div class="font-medium text-sm">
            <?= htmlspecialchars($user['nom'] ?? '') ?>
        </div>

        <div class="text-xs text-gray-500">
            <?= htmlspecialchars($user['role'] ?? '') ?>
        </div>
    </div>

    <img src="<?= htmlspecialchars($userPhoto ?? '') ?>" 
         alt="user"
         class="w-8 h-8 rounded-full object-cover">

</div>

</header>

    <?php if($message): ?>
        <div class="bg-green-100 border border-green-200 text-green-800 p-3 rounded-lg mb-4">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- ================= FORMULAIRE ================= -->
    <form method="post" class="bg-white p-5 rounded-xl shadow mb-6">
    <input type="hidden" name="edit_id" value="<?= $edit['id'] ?? '' ?>">

    <div class="grid md:grid-cols-4 gap-3">
        <select name="type_partenaire" id="type_partenaire"
                class="border rounded-lg px-3 py-2" required>
            <option value="">Types de partenaire</option>
            <option value="Agents travailleurs" <?= isset($edit) && $edit['type_partenaire']=='Agents travailleurs'?'selected':'' ?>>Agents travailleurs</option>
            <option value="Fournisseurs" <?= isset($edit) && $edit['type_partenaire']=='Fournisseurs'?'selected':'' ?>>Fournisseurs</option>
            <option value="Clients" <?= isset($edit) && $edit['type_partenaire']=='Clients'?'selected':'' ?>>Clients</option>
        </select>

        <input type="text" name="nom" id="nom"
               placeholder="Nom"
               class="border rounded-lg px-3 py-2"
               value="<?= htmlspecialchars($edit['nom'] ?? '') ?>" required>

        <input type="text" name="prenom" id="prenom"
               placeholder="Prénom"
               class="border rounded-lg px-3 py-2"
               value="<?= htmlspecialchars($edit['prenom'] ?? '') ?>">

        <input type="text" name="telephone1"
               placeholder="Téléphone 1"
               class="border rounded-lg px-3 py-2"
               value="<?= htmlspecialchars($edit['telephone1'] ?? '') ?>" required>

        <input type="text" name="telephone2"
               placeholder="Téléphone 2"
               class="border rounded-lg px-3 py-2"
               value="<?= htmlspecialchars($edit['telephone2'] ?? '') ?>">

        <button class="bg-amber-600 hover:bg-amber-700 text-white rounded-lg px-4 py-2 font-semibold w-full md:w-auto">
            <?= isset($edit) ? '✏️ Modifier' : '➕ Ajouter' ?>
        </button>
    </div>
</form>

    <!-- ================= FILTRE ================= -->
    <div class="bg-white p-4 rounded-xl shadow mb-4">
        <form method="get">
            <select name="type" onchange="this.form.submit()"
                    class="border rounded-lg px-3 py-2">
                <option value="all">Tous les partenaires</option>
                <option value="Agents travailleurs" <?=($filtre=="Agents travailleurs")?'selected':''?>>
                    Agents travailleurs
                </option>
                <option value="Fournisseurs" <?=($filtre=="Fournisseurs")?'selected':''?>>
                    Fournisseurs
                </option>
                <option value="Clients" <?=($filtre=="Clients")?'selected':''?>>
                    Clients
                </option>
            </select>
        </form>
    </div>

    <!-- ================= TABLE ================= -->
    <div class="bg-white rounded-xl shadow overflow-x-auto">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50">
    <tr>
        <th class="px-4 py-3 text-left">Type</th>

        <?php if($filtre === 'Fournisseurs'): ?>
            <th class="px-4 py-3 text-left">Nom (Identité)</th>
            <th class="px-4 py-3 text-left">Téléphone 1</th>
            <th class="px-4 py-3 text-left">Téléphone 2</th>
        <?php else: ?>
            <th class="px-4 py-3 text-left">Nom</th>
            <th class="px-4 py-3 text-left">Prénom</th>
            <th class="px-4 py-3 text-left">Téléphone 1</th>
            <th class="px-4 py-3 text-left">Téléphone 2</th>
        <?php endif; ?>

        <th class="px-4 py-3 text-left">Date</th>
        <th class="px-4 py-3 text-left">Action</th>
    </tr>
</thead>

            <tbody class="divide-y">
                <?php if($liste && $liste->num_rows): ?>
                    <?php while($row = $liste->fetch_assoc()): ?>
                        <tr class="hover:bg-gray-50">
    <td class="px-4 py-3"><?= htmlspecialchars($row['type_partenaire']) ?></td>

    <?php if($filtre === 'Fournisseurs'): ?>
        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($row['nom']) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($row['telephone1']) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($row['telephone2']) ?></td>
    <?php else: ?>
        <td class="px-4 py-3 font-medium"><?= htmlspecialchars($row['nom']) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($row['prenom']) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($row['telephone1']) ?></td>
        <td class="px-4 py-3"><?= htmlspecialchars($row['telephone2']) ?></td>
    <?php endif; ?>

    <td class="px-4 py-3"><?= $row['date_ajout'] ?></td>
    <td class="px-4 py-3 space-x-2">
        <button onclick="openEditPartenaire(
    '<?= $row['id'] ?>',
    '<?= htmlspecialchars($row['type_partenaire']) ?>',
    '<?= htmlspecialchars($row['nom']) ?>',
    '<?= htmlspecialchars($row['prenom']) ?>',
    '<?= htmlspecialchars($row['telephone1']) ?>',
    '<?= htmlspecialchars($row['telephone2']) ?>'
)"
class="text-blue-600 hover:underline">
Modifier
</button>
        <a href="partenaires.php?delete=<?= $row['id'] ?>"
           onclick="return confirm('Voulez-vous vraiment supprimer ce partenaire ?');"
           class="text-red-500 hover:underline">Supprimer</a>
    </td>
</tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" class="text-center py-6 text-gray-500">
                            Aucun partenaire
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<!-- ================= MODAL MODIFICATION ================= -->
<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">

    <div class="bg-white rounded-xl p-6 w-full max-w-md shadow-lg">

        <h4 class="text-lg font-bold mb-4">Modifier Partenaire</h4>

        <form method="post" class="space-y-3">

            <input type="hidden" name="edit_id" id="edit_id">

            <select name="type_partenaire" id="edit_type"
                    class="w-full border rounded-lg px-3 py-2" required>
                <option>Agents travailleurs</option>
                <option>Fournisseurs</option>
                <option>Clients</option>
            </select>

            <input type="text" name="nom" id="edit_nom"
                   placeholder="Nom"
                   class="w-full border rounded-lg px-3 py-2" required>

            <input type="text" name="prenom" id="edit_prenom"
                   placeholder="Prénom"
                   class="w-full border rounded-lg px-3 py-2">

            <input type="text" name="telephone1" id="edit_tel1"
                   placeholder="Téléphone 1"
                   class="w-full border rounded-lg px-3 py-2" required>

            <input type="text" name="telephone2" id="edit_tel2"
                   placeholder="Téléphone 2"
                   class="w-full border rounded-lg px-3 py-2">

            <div class="flex justify-end gap-2 pt-3">
                <button type="button"
                        onclick="closeEditPartenaire()"
                        class="px-4 py-2 border rounded-lg">
                    Annuler
                </button>

                <button class="px-4 py-2 bg-amber-600 text-white rounded-lg">
                    Enregistrer
                </button>
            </div>

        </form>

    </div>
</div>

<!-- ================= JS DYNAMIQUE ================= -->
<script>
function updatePrenomDisplay() {
    const type = document.getElementById('type_partenaire').value;
    const prenom = document.getElementById('prenom');
    const nom = document.getElementById('nom');

    if(type === 'Fournisseurs'){
        prenom.style.display = 'none';
        prenom.required = false;
        nom.placeholder = "Nom (Identité)";
    } else {
        prenom.style.display = 'block';
        prenom.required = false;
        nom.placeholder = "Nom";
    }
}

// Met à jour au changement
document.getElementById('type_partenaire').addEventListener('change', updatePrenomDisplay);

// Met à jour au chargement pour l'édition
updatePrenomDisplay();



function openEditPartenaire(id, type, nom, prenom, tel1, tel2){
    document.getElementById("edit_id").value = id;
    document.getElementById("edit_type").value = type;
    document.getElementById("edit_nom").value = nom;
    document.getElementById("edit_prenom").value = prenom;
    document.getElementById("edit_tel1").value = tel1;
    document.getElementById("edit_tel2").value = tel2;

    document.getElementById("editModal").classList.remove("hidden");
}

function closeEditPartenaire(){
    document.getElementById("editModal").classList.add("hidden");
}

</script>

</body>
</html>