<?php
session_start();

// --- Connexion à la base de données ---
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "boulangerie";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email']);
    $motdepasse = $_POST['motdepasse'];

    if (!empty($email) && !empty($motdepasse)) {

        // ==============================
        // RECHERCHE DANS utilisateurs
        // ==============================

        $stmt = $conn->prepare("
            SELECT id, nom, motdepasse, role
            FROM utilisateurs
            WHERE email = ?
        ");

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {

            $stmt->bind_result($id, $nom, $hash, $role);
            $stmt->fetch();

            if (password_verify($motdepasse, $hash)) {

                $_SESSION['id'] = $id;
                $_SESSION['type_compte'] = "utilisateur";

                $_SESSION['utilisateur_id'] = $id;
                $_SESSION['utilisateur_nom'] = $nom;
                $_SESSION['utilisateur_role'] = $role;
                $_SESSION['table_source'] = "utilisateurs";

                header("Location: dashboard.php");
                exit();
            } else {

                $message = "
                <p class='text-red-600 text-center mt-3'>
                    Mot de passe incorrect.
                </p>";
            }
        } else {

            // ==============================
            // RECHERCHE DANS administrateur
            // ==============================

            $stmt2 = $conn->prepare("
                SELECT id, nom, motdepasse, role
                FROM administrateur
                WHERE email = ? AND valide = 1
            ");

            $stmt2->bind_param("s", $email);
            $stmt2->execute();
            $stmt2->store_result();

            if ($stmt2->num_rows > 0) {

                $stmt2->bind_result($id, $nom, $hash, $role);
                $stmt2->fetch();

                if (password_verify($motdepasse, $hash)) {

                    $_SESSION['id'] = $id;
                    $_SESSION['type_compte'] = "admin";

                    $_SESSION['utilisateur_id'] = $id;
                    $_SESSION['utilisateur_nom'] = $nom;
                    $_SESSION['utilisateur_role'] = $role;
                    $_SESSION['table_source'] = "administrateur";

                    header("Location: dashboard.php");
                    exit();
                } else {

                    $message = "
                    <p class='text-red-600 text-center mt-3'>
                        Mot de passe incorrect.
                    </p>";
                }
            } else {

                $message = "
                <p class='text-red-600 text-center mt-3'>
                    Aucun compte trouvé avec cet email.
                </p>";
            }

            $stmt2->close();
        }

        $stmt->close();
    } else {

        $message = "
        <p class='text-red-600 text-center mt-3'>
            Veuillez remplir tous les champs.
        </p>";
    }
}

$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Connexion - Boulangerie Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gradient-to-r from-yellow-100 to-amber-200 flex items-center justify-center min-h-screen">

    <div class="bg-white shadow-xl rounded-2xl p-8 w-full max-w-md">
        <h2 class="text-2xl font-bold text-center text-amber-800 mb-6">Connexion</h2>

        <form action="" method="POST" class="space-y-4">
            <div>
                <label class="block text-sm font-medium text-gray-700">Adresse e-mail</label>
                <input type="email" name="email" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-400" required>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700">Mot de passe</label>
                <input type="password" name="motdepasse" class="w-full px-3 py-2 border rounded-lg focus:outline-none focus:ring-2 focus:ring-amber-400" required>
            </div>

            <button type="submit" class="w-full bg-amber-600 text-white py-2 rounded-lg hover:bg-amber-700 transition">
                Se connecter
            </button>

            <p class="text-center mt-3">
                <a href="#"
                    onclick="document.getElementById('modalReset').classList.remove('hidden')"
                    class="text-blue-600">
                    Mot de passe oublié ?
                </a>
            </p>
        </form>

        <?= $message ?>

        <p class="text-center text-sm mt-4">
            Pas encore de compte ?
            <a href="inscription.php" class="text-amber-700 font-semibold underline">Créer un compte</a>
        </p>
    </div>

    <div id="modalReset"
        class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center">

        <div class="bg-white p-6 rounded-lg w-96">

            <h2 class="text-xl font-bold mb-4">
                Réinitialisation
            </h2>

            <form action="mot_de_passe_oublie.php" method="POST">

                <input type="email"
                    name="email"
                    placeholder="Votre email"
                    class="w-full border p-2 mb-3"
                    required>

                <button type="submit"
                    class="bg-amber-600 text-white px-4 py-2 rounded">
                    Envoyer le code
                </button>

            </form>

            <button
                onclick="document.getElementById('modalReset').classList.add('hidden')"
                class="mt-3 text-red-600">
                Fermer
            </button>

        </div>
    </div>

</body>

</html>