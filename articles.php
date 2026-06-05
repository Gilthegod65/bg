<?php

session_start();
require_once 'verifier_permission.php';

// 🔹 Connexion base de données (TON système conservé)
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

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

    $utilisateur_id = $_SESSION['utilisateur_id'];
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

    $stmt->bind_param("i", $utilisateur_id);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $user = $res->fetch_assoc();

        if (!empty($user['photo'])) {
            $path = "uploads/" . $user['photo'];
            if (file_exists($path)) {
                $userPhoto = $path;
            }
        }
    }
}

$message = "";
$articles = [];

// =====================
// 🔥 ALERTES PAR ARTICLE (NOUVEAU)
// =====================

$alertes_seuil = [];

/*
⚠️ IMPORTANT :
On suppose que tu as une table stock ou magasin
avec la quantité actuelle de chaque article.

ADAPTE seulement le nom du champ si besoin.
*/

$sql = "
SELECT 
    a.id,
    a.nom,
    a.categorie,
    a.seuil_tolerance,
    IFNULL(SUM(m.quantite),0) AS stock_restant
FROM articles a
LEFT JOIN magasin m ON m.article_id = a.id
GROUP BY a.id
";

$res_alert = $conn->query($sql);

if ($res_alert) {
    while ($row = $res_alert->fetch_assoc()) {

        if ($row['stock_restant'] <= $row['seuil_tolerance']) {

            $alertes_seuil[$row['categorie']][] =
                $row['nom'] . " (reste: " . $row['stock_restant'] . ")";
        }
    }
}

// =====================
// Vérification des seuils par catégorie
// =====================

/* =======================
   AJOUT ARTICLE
======================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["nom"])) {

    $nom = trim($_POST["nom"]);

    // 🔹 Vérifier si le nom existe déjà (toutes catégories confondues)
    $check = $conn->prepare("SELECT id FROM articles WHERE nom = ?");
    $check->bind_param("s", $nom);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "❌ Cet article existe déjà — nom en doublon interdit";
    } else {

        $stmt = $conn->prepare("
    INSERT INTO articles(nom,categorie,seuil_tolerance,prix_achat,prix_vente,date_ajout)
    VALUES(?,?,?,?,?,NOW())
");

        $prixAchat = $_POST["prix_achat"] ?? 0;
        $prixVente = $_POST["prix_vente"] ?? 0;

        $stmt->bind_param(
            "ssiii",
            $nom,
            $_POST["categorie"],
            $_POST["seuil"],
            $prixAchat,
            $prixVente
        );

        $stmt->execute();
        $message = "✅ Article ajouté avec succès";
    }
}

/* =======================
   MODIFICATION ARTICLE
======================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["edit_id"])) {

    $nom = trim($_POST["edit_nom"]);
    $id  = (int)$_POST["edit_id"];

    // 🔹 Vérifie doublon sauf lui-même
    $check = $conn->prepare("
        SELECT id FROM articles
        WHERE nom = ?
        AND id != ?
    ");
    $check->bind_param("si", $nom, $id);
    $check->execute();
    $check->store_result();

    if ($check->num_rows > 0) {
        $message = "❌ Nom déjà utilisé par un autre article";
    } else {

        $stmt = $conn->prepare("
            UPDATE articles
            SET nom=?, categorie=?, seuil_tolerance=?, prix_achat=?, prix_vente=?
            WHERE id=?
        ");

        $stmt->bind_param(
            "ssiiii",
            $nom,
            $_POST["edit_categorie"],
            $_POST["edit_seuil"],
            $_POST["edit_prix_achat"],
            $_POST["edit_prix_vente"],
            $id
        );

        $stmt->execute();
        $message = "✅ Article modifié";
    }
}

/* =======================
   SUPPRESSION
======================= */
if (isset($_GET["delete"])) {
    $stmt = $conn->prepare("DELETE FROM articles WHERE id=?");
    $stmt->bind_param("i", $_GET["delete"]);
    $stmt->execute();
    $message = "Article supprimé";
}

/* =======================
   LECTURE LISTE + FILTRE
======================= */

$categorie_filtre = $_GET['cat'] ?? '';

if ($categorie_filtre && $categorie_filtre !== 'all') {
    $stmt = $conn->prepare("
        SELECT * FROM articles
        WHERE categorie = ?
        ORDER BY id DESC
    ");
    $stmt->bind_param("s", $categorie_filtre);
    $stmt->execute();
    $articles = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
} else {
    $res = $conn->query("SELECT * FROM articles ORDER BY id DESC");
    if ($res) {
        $articles = $res->fetch_all(MYSQLI_ASSOC);
    }
}

// 🔹 FERME LE PHP ICI
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <title>Articles</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex">

    <!-- Sidebar -->
    <?php include "sidebar.php"; ?>

    <div class="flex-1 p-6">

        <!-- Header + Retour -->
        <header class="flex items-center justify-between mb-4 bg-white p-3 rounded shadow-sm">

            <div class="flex items-center gap-3">

                <img src="<?= htmlspecialchars($siteLogo ?? '') ?>"
                    alt="Logo"
                    class="w-10 h-10 object-contain rounded">

                <h2 class="text-xl font-semibold text-gray-800">
                    <?= htmlspecialchars($nomEntreprise) ?> | 📦 Nos Articles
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

        <!-- Message -->
        <?php if ($message): ?>
            <div class="mb-4 p-4 rounded-lg bg-green-100 text-green-800 border border-green-200">
                <?= htmlspecialchars($message) ?>
            </div>
        <?php endif; ?>

        <!-- Formulaire -->
        <!-- Ligne filtre seuil -->
        <div class="bg-white p-4 rounded-xl shadow mb-4">
            <div id="seuilBox" class="flex gap-3 items-end">

                <div>
                    <label class="text-sm text-gray-600">Seuil de tolérance</label>
                    <input type="number"
                        id="seuilInput"
                        placeholder="Minimum restant"
                        class="border rounded-lg px-3 py-2 w-40">
                </div>

                <button type="button"
                    id="okBtn"
                    onclick="handleSeuil(this)"
                    class="bg-green-600 hover:bg-green-700 active:bg-green-800 
               text-white px-4 py-2 rounded-lg font-semibold
               transition duration-200 hover:scale-105 shadow hover:shadow-lg
               flex items-center gap-2">

                    <span class="btn-text">OK</span>

                    <svg class="loader hidden animate-spin h-4 w-4 text-white"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                    </svg>
                </button>

                <!-- ✅ Petit cadre -->
                <span id="seuilBadge"
                    class="hidden bg-blue-100 text-blue-800 text-sm font-semibold px-3 py-2 rounded-lg shadow-sm">
                </span>

            </div>
        </div>


        <!-- Ligne ajout article -->
        <form method="post" class="bg-white p-4 rounded-xl shadow mb-6">

            <div class="grid grid-cols-1 md:grid-cols-5 gap-3">

                <select name="categorie" required class="border rounded-lg px-3 py-2">
                    <option value="">Catégories</option>
                    <option>Matières Premières</option>
                    <option>Produits finis</option>
                    <option>Boutique</option>
                    <option value="Autres">Autres</option>
                </select>

                <input type="text" name="nom" placeholder="Nouvel article" required
                    class="border rounded-lg px-3 py-2">

                <!-- 🔥 Prix Achat -->
                <input type="number" step="1" min="0" name="prix_achat"
                    placeholder="Prix achat"
                    class="border rounded-lg px-3 py-2">

                <!-- 🔥 Prix Vente (0 par défaut) -->
                <input type="number" step="1" min="0" name="prix_vente"
                    value="0"
                    class="border rounded-lg px-3 py-2 bg-gray-100">

                <button class="bg-amber-600 hover:bg-amber-700 text-white rounded-lg px-4 py-2 font-semibold">
                    Ajouter
                </button>

            </div>

            <!-- seuil caché mais toujours envoyé au système -->
            <input type="hidden" name="seuil" value="5">

        </form>

        <!-- Filtre Catégorie -->
        <div class="bg-white p-4 rounded-xl shadow mb-4">
            <form method="get" class="flex gap-3 items-end">

                <div>
                    <label class="text-sm text-gray-600">Filtrer par catégorie</label>

                    <select name="cat"
                        onchange="this.form.submit()"
                        class="border rounded-lg px-3 py-2">

                        <option value="all">Toutes les catégories</option>

                        <option value="Matières Premières"
                            <?= ($categorie_filtre == "Matières Premières") ? 'selected' : '' ?>>
                            Matières Premières
                        </option>

                        <option value="Produits finis"
                            <?= ($categorie_filtre == "Produits finis") ? 'selected' : '' ?>>
                            Produits finis
                        </option>

                        <option value="Boutique"
                            <?= ($categorie_filtre == "Boutique") ? 'selected' : '' ?>>
                            Boutique
                        </option>

                        <option value="Autres"
                            <?= ($categorie_filtre == "Autres") ? 'selected' : '' ?>>
                            Autres
                        </option>

                    </select>
                </div>

            </form>
        </div>


        <!-- Tableau -->
        <div class="bg-white rounded-xl shadow overflow-x-auto">

            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-700">
                    <tr>
                        <th class="px-4 py-3 text-left">Catégorie</th>
                        <th class="px-4 py-3 text-left">Nom</th>
                        <th>Prix Achat</th>
                        <th>Prix Vente</th>
                        <th class="px-4 py-3 text-left">Date</th>
                        <th class="px-4 py-3 text-left">Action</th>
                    </tr>
                </thead>

                <tbody class="divide-y">

                    <?php foreach ($articles as $a): ?>
                        <tr class="hover:bg-gray-50">

                            <!-- Catégorie -->
                            <td class="px-4 py-3">
                                <span class="px-2 py-1 rounded text-xs bg-amber-100 text-amber-800">
                                    <?= htmlspecialchars($a['categorie']) ?>
                                </span>
                            </td>

                            <!-- Nom -->
                            <td class="px-4 py-3 font-medium">
                                <?= htmlspecialchars($a['nom']) ?>
                            </td>

                            <!-- Prix Achat -->
                            <td class="px-4 py-3">
                                <?= number_format((int)$a['prix_achat'], 0, ',', ' ') ?> FCFA
                            </td>

                            <!-- Prix Vente -->
                            <td class="px-4 py-3">
                                <?= number_format((int)$a['prix_vente'], 0, ',', ' ') ?> FCFA
                            </td>

                            <!-- Date -->
                            <td class="px-4 py-3">
                                <?= $a['date_ajout'] ?>
                            </td>

                            <!-- Action -->
                            <td class="px-4 py-3 flex gap-2">

                                <button onclick="openEdit(
                    '<?= $a['id'] ?>',
                    '<?= htmlspecialchars($a['nom']) ?>',
                    '<?= $a['categorie'] ?>',
                    '<?= $a['seuil_tolerance'] ?>',
                    '<?= $a['prix_achat'] ?? 0 ?>',
                    '<?= $a['prix_vente'] ?? 0 ?>'
                )"
                                    class="bg-blue-600 hover:bg-blue-700 text-white px-3 py-1 rounded-lg text-xs">
                                    Modifier
                                </button>

                                <a href="?delete=<?= $a['id'] ?>"
                                    onclick="return confirm('Supprimer ?')"
                                    class="bg-red-600 hover:bg-red-700 text-white px-3 py-1 rounded-lg text-xs">
                                    Supprimer
                                </a>

                            </td>

                        </tr>
                    <?php endforeach; ?>

                </tbody>

            </table>

        </div>


    </div>

    </div>

    <!-- Modal Tailwind -->
    <div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center">

        <div class="bg-white rounded-xl p-6 w-full max-w-md shadow-lg">

            <h4 class="text-lg font-bold mb-4">Modifier Article</h4>

            <form method="post" class="space-y-3">

                <input type="hidden" name="edit_id" id="edit_id">

                <input type="text" name="edit_nom" id="edit_nom"
                    class="w-full border rounded-lg px-3 py-2">

                <select name="edit_categorie" id="edit_categorie"
                    class="w-full border rounded-lg px-3 py-2">
                    <option>Matières Premières</option>
                    <option>Produits finis</option>
                    <option>Boutique</option>
                    <option>Autres</option>
                </select>

                <input type="number" name="edit_seuil" id="edit_seuil"
                    class="w-full border rounded-lg px-3 py-2">

                <input type="number" step="1" name="edit_prix_achat" id="edit_prix_achat"
                    class="w-full border rounded-lg px-3 py-2"
                    placeholder="Prix achat">

                <input type="number" step="1" min="1" name="edit_prix_vente" id="edit_prix_vente"
                    class="w-full border rounded-lg px-3 py-2"
                    placeholder="Prix vente">

                <div class="flex justify-end gap-2 pt-3">
                    <button type="button"
                        onclick="closeEdit()"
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

    <script>
        function cleanNumber(val) {
            if (val === null || val === undefined) return 0;

            // Convertir en nombre
            let num = parseFloat(val);

            // Si NaN → retourner 0
            if (isNaN(num)) return 0;

            // Supprimer les décimales inutiles
            return Math.floor(num);
        }

        function openEdit(id, nom, cat, seuil, prixAchat, prixVente) {

            edit_id.value = id;
            edit_nom.value = nom;
            edit_categorie.value = cat;
            edit_seuil.value = cleanNumber(seuil);

            edit_prix_achat.value = cleanNumber(prixAchat);
            edit_prix_vente.value = cleanNumber(prixVente);

            editModal.classList.remove("hidden");
        }

        function closeEdit() {
            editModal.classList.add("hidden")
        }

        function showLoader(btn) {
            const text = btn.querySelector(".btn-text");
            const loader = btn.querySelector(".loader");

            text.classList.add("opacity-50");
            loader.classList.remove("hidden");

            btn.disabled = true;

            // si tu veux réactiver après 2 secondes (optionnel)
            setTimeout(() => {
                loader.classList.add("hidden");
                text.classList.remove("opacity-50");
                btn.disabled = false;
            }, 2000);
        }

        function handleSeuil(btn) {

            const input = document.getElementById("seuilInput");
            const badge = document.getElementById("seuilBadge");

            const valeur = input.value.trim();

            if (valeur === "") {
                alert("Veuillez entrer un seuil");
                return;
            }

            // sauvegarde
            localStorage.setItem("seuilTolerance", valeur);

            // affichage badge
            badge.textContent = "Seuil: " + valeur;
            badge.classList.remove("hidden");

            // ✅ vider le champ input
            input.value = "";

            showLoader(btn);
        }

        // ===============================
        // 🔹 RESTAURATION AU RECHARGEMENT
        // ===============================
        document.addEventListener("DOMContentLoaded", function() {

            const saved = localStorage.getItem("seuilTolerance");
            const cache = localStorage.getItem("seuilCache");

            const badge = document.getElementById("seuilBadge");
            const box = document.getElementById("seuilBox");

            if (saved) {
                badge.textContent = "Seuil: " + saved;
                badge.classList.remove("hidden");
            }

            // cacher si déjà validé
            if (cache === "oui") {
                box.style.display = "none";
            }

        });
    </script>

</body>

</html>