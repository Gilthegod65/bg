<?php
session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

/* =========================
   INFOS ENTREPRISE
=========================*/

$nomEntreprise = "Diallo Store";
$logo = "assets/logo.png";

$resLogo = $conn->query("SELECT logo, nom_entreprise FROM parametres LIMIT 1");

if ($resLogo && $resLogo->num_rows > 0) {

    $data = $resLogo->fetch_assoc();

    if (!empty($data['logo']) && file_exists("uploads/" . $data['logo'])) {
        $logo = "uploads/" . $data['logo'];
    }

    if (!empty($data['nom_entreprise'])) {
        $nomEntreprise = $data['nom_entreprise'];
    }
}

// ✅ Récupération du logo
$logoData = $conn->query("SELECT logo FROM parametres WHERE id = 1")->fetch_assoc();
$siteLogo = $logoData && $logoData['logo'] ? "uploads/" . $logoData['logo'] : "assets/2.jpg";

// ✅ Récupération des infos utilisateur
$userId = $_SESSION['utilisateur_id'];
$type = $_SESSION['type_compte'] ?? 'user';

if ($type === 'admin') {
    $stmt = $conn->prepare("SELECT nom, role, photo FROM administrateur WHERE id = ?");
} else {
    $stmt = $conn->prepare("SELECT nom, role, photo FROM utilisateurs WHERE id = ?");
}

$stmt->bind_param("i", $userId);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$userPhoto = $user['photo'] ? "uploads/" . $user['photo'] : "assets/logo.png";


// Liste personnels
$administrateurs = $conn->query("
    SELECT id, nom, email, role, photo
    FROM administrateur
    ORDER BY nom ASC
");

$utilisateurs = $conn->query("
    SELECT id, nom, email, role, photo
    FROM utilisateurs
    ORDER BY nom ASC
");

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Personnels</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-50 min-h-screen flex">

    <?php include 'sidebar.php'; ?>

    <main class="flex-1 p-6">

        <header class="flex items-center justify-between mb-6 bg-white p-3 rounded shadow-sm">
            <div class="flex items-center gap-2">
                <img src="<?= htmlspecialchars($siteLogo); ?>" alt="Logo" class="w-10 h-10 object-contain rounded">
                <h2 class="text-xl font-semibold text-gray-800">
                    <?= htmlspecialchars($nomEntreprise) ?> | 👨‍🍳 Personnels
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

        <div class="bg-white rounded shadow p-4 overflow-x-auto">

            <div class="flex justify-between items-center mb-4">
                <h3 class="text-lg font-semibold text-gray-700">
                    Liste des personnels
                </h3>

                <button onclick="openModal()"
                    class="bg-amber-600 hover:bg-amber-700 text-white px-4 py-2 rounded-lg shadow">
                    ➕ Ajouter utilisateur
                </button>
            </div>

            <table class="table-auto w-full text-left border-collapse">
                <thead>
                    <tr class="bg-gray-200">
                        <th class="px-4 py-2">Type</th>
                        <th class="px-4 py-2">Nom</th>
                        <th class="px-4 py-2">Email</th>
                        <th class="px-4 py-2">Rôle</th>
                        <th class="px-4 py-2">Photo</th>
                        <th class="px-4 py-2">Actions</th>
                    </tr>
                </thead>
                <tbody>

                    <!-- Administrateurs -->
                    <?php while ($row = $administrateurs->fetch_assoc()): ?>

                        <tr class="border-t">
                            <td class="px-4 py-2">
                                <span class="bg-red-100 text-red-700 px-2 py-1 rounded">
                                    Administrateur
                                </span>
                            </td>
                            <td class="px-4 py-2"><?= htmlspecialchars($row['nom']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($row['email']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($row['role']) ?></td>

                            <td class="px-4 py-2">
                                <?php
                                $photo = "assets/logo.png";

                                if (!empty($row['photo']) && file_exists("uploads/" . $row['photo'])) {
                                    $photo = "uploads/" . $row['photo'];
                                }
                                ?>

                                <img src="<?= $photo ?>" class="w-10 h-10 rounded-full object-cover">
                            </td>

                            <td class="px-4 py-2 flex gap-2">
                                <a href="modifier_personnel.php?id=<?= $row['id'] ?>&type=admin"
                                    class="px-2 py-1 bg-blue-600 text-white rounded">
                                    Modifier
                                </a>

                                <a href="supprimer_personnel.php?id=<?= $row['id'] ?>&type=admin"
                                    class="px-2 py-1 bg-red-600 text-white rounded"
                                    onclick="return confirm('Voulez-vous vraiment supprimer ce personnel ?');">
                                    Supprimer
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                    <!-- Trait de séparation -->
                    <tr>
                        <td colspan="6" class="py-4">
                            <hr class="border-2 border-amber-500">
                        </td>
                    </tr>

                    <!-- Utilisateurs -->
                    <?php while ($row = $utilisateurs->fetch_assoc()): ?>

                        <tr class="border-t">
                            <td class="px-4 py-2">
                                <span class="bg-green-100 text-green-700 px-2 py-1 rounded">
                                    Utilisateur
                                </span>
                            </td>
                            <td class="px-4 py-2"><?= htmlspecialchars($row['nom']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($row['email']) ?></td>
                            <td class="px-4 py-2"><?= htmlspecialchars($row['role']) ?></td>

                            <td class="px-4 py-2">
                                <?php
                                $photo = "assets/logo.png";

                                if (!empty($row['photo']) && file_exists("uploads/" . $row['photo'])) {
                                    $photo = "uploads/" . $row['photo'];
                                }
                                ?>

                                <img src="<?= $photo ?>" class="w-10 h-10 rounded-full object-cover">
                            </td>

                            <td class="px-4 py-2 flex gap-2">
                                <a href="modifier_personnel.php?id=<?= $row['id'] ?>&type=user"
                                    class="px-2 py-1 bg-blue-600 text-white rounded">
                                    Modifier
                                </a>

                                <a href="supprimer_personnel.php?id=<?= $row['id'] ?>&type=user"
                                    class="px-2 py-1 bg-red-600 text-white rounded"
                                    onclick="return confirm('Voulez-vous vraiment supprimer ce personnel ?');">
                                    Supprimer
                                </a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                </tbody>
            </table>
        </div>
    </main>

    <!-- MODAL RESPONSIVE -->
    <div id="userModal"
        class="fixed inset-0 bg-black/60 hidden items-center justify-center z-50 p-2 sm:p-4">

        <!-- CONTENU MODAL -->
        <div class="bg-white w-full max-w-2xl rounded-2xl shadow-2xl relative
overflow-hidden max-h-[92vh] flex flex-col">

            <!-- HEADER -->
            <div class="flex items-center justify-between
border-b px-4 py-3 bg-amber-50">

                <h2 class="text-lg font-bold text-amber-700">
                    ➕ Ajouter un utilisateur
                </h2>

                <button onclick="closeModal()"
                    class="text-gray-400 hover:text-red-500 text-2xl leading-none transition">
                    ×
                </button>

            </div>

            <!-- BODY -->
            <div class="overflow-y-auto p-4">

                <form action="ajouter_utilisateur.php"
                    method="POST"
                    enctype="multipart/form-data"
                    class="space-y-3"
                    id="userForm"
                    onsubmit="if(verifierMotsDePasse()){ 
    setTimeout(() => {
        document.getElementById('userForm').reset();
    }, 100);
    return true;
} 
return false;">

                    <!-- EMAIL -->
                    <div>
                        <label class="block mb-1 text-sm font-semibold text-gray-700">
                            Email
                        </label>

                        <input type="email"
                            name="email"
                            placeholder="Entrer l'adresse email"
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm
focus:ring-2 focus:ring-amber-400 focus:border-amber-400 outline-none transition"
                            required>
                    </div>

                    <!-- NOM + PRENOM -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                        <div>
                            <label class="block mb-1 text-sm font-semibold text-gray-700">
                                Nom
                            </label>

                            <input type="text"
                                name="nom"
                                placeholder="Nom"
                                class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm
focus:ring-2 focus:ring-amber-400 focus:border-amber-400 outline-none transition"
                                required>
                        </div>

                        <div>
                            <label class="block mb-1 text-sm font-semibold text-gray-700">
                                Prénom
                            </label>

                            <input type="text"
                                name="prenom"
                                placeholder="Prénom"
                                class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm
focus:ring-2 focus:ring-amber-400 focus:border-amber-400 outline-none transition"
                                required>
                        </div>

                    </div>

                    <!-- MOT DE PASSE -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">

                        <div>
                            <label class="block mb-1 text-sm font-semibold text-gray-700">
                                Mot de passe
                            </label>

                            <input type="password"
                                name="motdepasse"
                                id="motdepasse"
                                onkeyup="verifierForceMotDePasse()"
                                placeholder="********"
                                class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm
focus:ring-2 focus:ring-amber-400 focus:border-amber-400 outline-none transition"
                                required>
                        </div>

                        <div>
                            <label class="block mb-1 text-sm font-semibold text-gray-700">
                                Confirmer mot de passe
                            </label>

                            <input type="password"
                                name="confirm"
                                id="confirm"
                                onkeyup="verifierMotsDePasse()"
                                placeholder="********"
                                class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm
focus:ring-2 focus:ring-amber-400 focus:border-amber-400 outline-none transition"
                                required>
                        </div>
                        <div class="col-span-2 space-y-1">

                            <p id="passwordStrength"
                                class="text-sm font-medium hidden">
                            </p>

                            <p id="passwordError"
                                class="text-red-500 text-sm hidden">
                                Les mots de passe ne correspondent pas
                            </p>

                        </div>

                    </div>

                    <!-- PHOTO -->
                    <div>
                        <label class="block mb-1 text-sm font-semibold text-gray-700">
                            Photo
                        </label>

                        <input type="file"
                            name="photo"
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-white" required>
                    </div>

                    <!-- ROLE -->
                    <div>
                        <label class="block mb-1 text-sm font-semibold text-gray-700">
                            Rôle
                        </label>

                        <input type="text"
                            name="role"
                            value="Utilisateur"
                            readonly
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm bg-gray-100 cursor-not-allowed text-gray-600">
                    </div>

                    <!-- PERMISSIONS -->
                    <div>

                        <h3 class="font-semibold mb-2 text-gray-700 text-sm">
                            Permissions d'accès
                        </h3>

                        <div class="mb-3 p-3 bg-blue-50 border border-blue-200 rounded-lg">
                            <p class="text-sm text-gray-700">
                                ✅ L'utilisateur aura accès aux pages que vous cocherez.
                                <br>
                                ❌ Si une page n'est pas cochée, l'utilisateur ne pourra pas l'ouvrir ni la consulter.
                                <br>
                                🔒 Chaque case cochée, accorde l'autorisation complète à l'utilisateur.
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">

                            <?php
                            $pages = [
                                "dashboard.php"   => "🏠 Accueil",
                                "partenaires.php" => "🤝 Nos Partenaires",
                                "vente.php"       => "💰 Ventes",
                                "personnels.php"  => "👥 Personnels",
                                "rapport.php"     => "📄 Rapports",
                                "sortie.php"      => "📤 Sorties vers le Fournil",
                                "produits.php"    => "🍞 Nouvelles Productions",
                                "parametres.php"  => "⚙️ Paramètre",
                                "usage.php"       => "🎁 DONS et Usages internes",
                                "unite.php"       => "⚖️ Unité de mesure",
                                "articles.php"    => "📦 Nos Articles",
                                "magasin.php"     => "🏪 Magasin stock",
                                "corbeille.php"   => "🗑 Articles gâtés / Corbeille",
                                "bilan.php"      => "📊 Bilan Global",
                                "entree.php"      => "📥  Entrées vers le Magasin"
                            ];

                            foreach ($pages as $fichier => $nom):
                            ?>

                                <label class="flex items-center gap-2 bg-gray-100 hover:bg-amber-50 transition p-2 rounded-lg cursor-pointer">

                                    <input type="checkbox"
                                        name="permissions[]"
                                        value="<?= $fichier ?>"
                                        class="w-4 h-4 accent-amber-600">

                                    <span class="text-xs">
                                        <?= $nom ?>
                                    </span>

                                </label>

                            <?php endforeach; ?>

                        </div>

                    </div>

                    <!-- ACCÈS TOTAL -->
                    <div class="bg-yellow-50 p-3 rounded-xl border border-yellow-200">

                        <label class="flex items-center gap-2 cursor-pointer">

                            <input type="checkbox"
                                name="full_access"
                                value="1"
                                class="w-4 h-4 accent-amber-600">

                            <span class="text-sm font-medium text-gray-700">
                                Donner accès total
                            </span>

                        </label>

                    </div>

                    <!-- CODE ADMIN -->
                    <div id="codeSection" class="hidden">

                        <label class="block mb-1 text-sm font-semibold text-gray-700">
                            Code administrateur
                        </label>

                        <input type="text"
                            name="code_admin"
                            id="code_admin"
                            placeholder="Entrer le code"
                            class="w-full border border-gray-300 rounded-xl px-3 py-2 text-sm
focus:ring-2 focus:ring-amber-400 focus:border-amber-400 outline-none">

                        <p class="text-xs text-gray-500 mt-1">
                            Contactez votre fournisseur :
                            <b>ETIM-Bénin</b> pour recevoir le code.
                        </p>

                    </div>

                    <!-- BOUTONS -->
                    <div class="flex justify-end gap-2 pt-2">

                        <button type="button"
                            onclick="envoyerCode()"
                            id="sendCodeBtn"
                            class="bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-lg text-sm font-medium transition">

                            Envoyer

                        </button>

                        <button type="submit"
                            id="confirmBtn"
                            disabled
                            class="bg-gray-400 text-white px-4 py-2 rounded-lg text-sm font-medium cursor-not-allowed transition">

                            Confirmer

                        </button>

                    </div>

                </form>

            </div>

        </div>
    </div>

    <script>
        function openModal() {
            document.getElementById('userModal')
                .classList.remove('hidden');

            document.getElementById('userModal')
                .classList.add('flex');
        }

        function closeModal() {

            // ✅ vider tous les champs du formulaire
            document.getElementById("userForm").reset();

            // ✅ cacher les messages d'erreur
            document.getElementById("passwordError")
                .classList.add("hidden");

            document.getElementById("passwordStrength")
                .classList.add("hidden");

            // ✅ cacher section code admin
            document.getElementById("codeSection")
                .classList.add("hidden");

            // ✅ désactiver bouton confirmer
            const confirmBtn = document.getElementById("confirmBtn");

            confirmBtn.disabled = true;

            confirmBtn.classList.remove(
                "bg-amber-600",
                "hover:bg-amber-700"
            );

            confirmBtn.classList.add(
                "bg-gray-400",
                "cursor-not-allowed"
            );

            // ✅ fermer modal
            document.getElementById('userModal')
                .classList.remove('flex');

            document.getElementById('userModal')
                .classList.add('hidden');
        }

        async function envoyerCode() {

            const btn = document.getElementById("sendCodeBtn");

            btn.innerHTML = "Envoi...";
            btn.disabled = true;

            try {

                const response = await fetch("envoyer_code_admin.php");

                const data = await response.text();

                if (data.trim() === "success") {

                    document
                        .getElementById("codeSection")
                        .classList.remove("hidden");

                    document
                        .getElementById("confirmBtn")
                        .disabled = false;

                    document
                        .getElementById("confirmBtn")
                        .classList.remove(
                            "bg-gray-400",
                            "cursor-not-allowed"
                        );

                    document
                        .getElementById("confirmBtn")
                        .classList.add(
                            "bg-amber-600",
                            "hover:bg-amber-700"
                        );

                    alert("Code envoyé à votre fournisseur : ETIM-Bénin");

                } else {

                    alert("Erreur lors de l'envoi du code");

                }

            } catch (error) {

                alert("Erreur serveur");

            }

            btn.innerHTML = "Envoyer le code";
            btn.disabled = false;
        }

        function verifierForceMotDePasse() {

            const mdp = document.getElementById("motdepasse").value;

            const strength = document.getElementById("passwordStrength");

            strength.classList.remove("hidden");

            if (mdp.length < 6) {

                strength.innerHTML = "Mot de passe trop court";

                strength.classList.remove("text-green-600");

                strength.classList.add("text-red-500");

            } else {

                strength.innerHTML = "Mot de passe sécurisé";

                strength.classList.remove("text-red-500");

                strength.classList.add("text-green-600");

            }

            verifierMotsDePasse();
        }

        function verifierMotsDePasse() {

            const mdp = document.getElementById("motdepasse").value;

            const confirm = document.getElementById("confirm").value;

            const error = document.getElementById("passwordError");

            if (mdp !== confirm) {

                error.classList.remove("hidden");

                return false;

            }

            error.classList.add("hidden");

            return true;
        }
    </script>

</body>

</html>