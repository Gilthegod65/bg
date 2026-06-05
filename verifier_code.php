<?php
session_start();
$conn = new mysqli("localhost", "root", "", "boulangerie");

if(isset($_POST['valider'])) {

    $email = $_SESSION['email_reset'];
    $code = $_POST['code'];
    $password = $_POST['password'];
    $confirm = $_POST['confirm_password'];

    if($password != $confirm){
        die("Les mots de passe ne correspondent pas");
    }

    // vérifier code + expiration 30 min
    $stmt = $conn->prepare("
    SELECT * FROM reset_password
    WHERE email=? AND code=?
    AND date_creation >= (NOW() - INTERVAL 30 MINUTE)
");

    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $result = $stmt->get_result();

    if($result->num_rows === 0){
        die("Code invalide ou expiré");
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    // =========================
    // DÉTECTER LE TYPE DE COMPTE
    // =========================

    $checkA = $conn->prepare("SELECT id FROM administrateur WHERE email=?");
    $checkA->bind_param("s", $email);
    $checkA->execute();
    $admin = $checkA->get_result();

    if($admin->num_rows > 0){

        $u = $conn->prepare("UPDATE administrateur SET motdepasse=? WHERE email=?");
        $u->bind_param("ss", $hash, $email);
        $u->execute();

    } else {

        $u = $conn->prepare("UPDATE utilisateurs SET motdepasse=? WHERE email=?");
        $u->bind_param("ss", $hash, $email);
        $u->execute();
    }

    // supprimer code
    $conn->query("DELETE FROM reset_password WHERE email='$email'");

    echo "Mot de passe modifié avec succès";
}
?>

<html
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Vérification Code</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body class="min-h-screen bg-gradient-to-br from-amber-100 via-white to-yellow-100 flex items-center justify-center px-4">

<!-- TOAST -->
<div id="toast"
     class="fixed top-5 right-5 hidden px-4 py-3 rounded-lg text-white shadow-lg z-50"></div>

<!-- CARD -->
<div class="w-full max-w-md">

    <div class="bg-white/80 backdrop-blur-xl shadow-2xl rounded-2xl p-6 sm:p-8 space-y-6 border border-white/40">

        <!-- HEADER -->
        <div class="text-center space-y-2">
            <div class="text-4xl">🔐</div>
            <h2 class="text-2xl sm:text-3xl font-bold text-amber-700">
                Vérification sécurisée
            </h2>
            <p class="text-gray-500 text-sm">
                Entrez le code envoyé à votre email
            </p>
        </div>

        <!-- FORM -->
        <form method="POST" id="resetForm" class="space-y-4">

            <input type="text" name="code" placeholder="Code reçu"
                class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-amber-400 outline-none transition">

            <input type="password" name="password" placeholder="Nouveau mot de passe"
                class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-amber-400 outline-none transition">

            <input type="password" name="confirm_password" placeholder="Confirmer mot de passe"
                class="w-full px-4 py-3 border rounded-lg focus:ring-2 focus:ring-amber-400 outline-none transition">

            <!-- BUTTON -->
            <button type="submit" id="btnSubmit"
                class="w-full bg-amber-600 hover:bg-amber-700 text-white py-3 rounded-lg font-semibold transition flex items-center justify-center shadow-md">

                <span id="btnText">Modifier le mot de passe</span>

                <svg id="loader" class="hidden animate-spin ml-2 h-5 w-5 text-white"
                     xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10"
                            stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor"
                          d="M4 12a8 8 0 018-8v8H4z"></path>
                </svg>

            </button>

        </form>

        <!-- FOOTER -->
        <p class="text-center text-xs text-gray-400">
            Système sécurisé de réinitialisation
        </p>

    </div>
</div>

<script>
const form = document.getElementById('resetForm');
const btn = document.getElementById('btnSubmit');
const loader = document.getElementById('loader');
const btnText = document.getElementById('btnText');

function showToast(message, type = "error") {
    const toast = document.getElementById("toast");

    toast.innerText = message;
    toast.classList.remove("hidden");

    if (type === "success") {
        toast.className = "fixed top-5 right-5 px-4 py-3 rounded-lg bg-green-500 text-white shadow-lg";
    } else {
        toast.className = "fixed top-5 right-5 px-4 py-3 rounded-lg bg-red-500 text-white shadow-lg";
    }

    setTimeout(() => {
        toast.classList.add("hidden");
    }, 3000);
}

// loading animation
form.addEventListener('submit', function () {
    btn.disabled = true;
    loader.classList.remove('hidden');
    btnText.innerText = "Traitement...";
});
</script>

</body>

</html>