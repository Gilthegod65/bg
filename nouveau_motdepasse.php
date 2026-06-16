<?php
$conn = new mysqli("localhost", "root", "", "boulangerie");

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$message = "";

$email = $_GET['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];

    if ($password !== $confirm_password) {

        $message = "<div style='color:red'>Les mots de passe ne correspondent pas.</div>";

    } else {

        $hash = password_hash($password, PASSWORD_DEFAULT);

        // Vérifier dans utilisateurs
        $check = $conn->query("SELECT id FROM utilisateurs WHERE email='$email'");

        if ($check->num_rows > 0) {

            $conn->query("
                UPDATE utilisateurs
                SET motdepasse='$hash'
                WHERE email='$email'
            ");

        } else {

            $conn->query("
                UPDATE administrateur
                SET motdepasse='$hash'
                WHERE email='$email'
            ");
        }

        $message = "
        <div style='padding:10px;background:#d4edda;color:#155724;border-radius:5px'>
            Votre mot de passe a été modifié avec succès.
        </div>";

        header("refresh:3;url=index.php");
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Nouveau mot de passe</title>
<script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100 flex justify-center items-center min-h-screen">

<div class="bg-white p-6 rounded-lg shadow-lg w-full max-w-md">

    <h2 class="text-2xl font-bold text-center mb-5">
        Nouveau mot de passe
    </h2>

    <?= $message ?>

    <form method="POST">

        <div class="mb-4">
            <label class="block mb-1">Nouveau mot de passe</label>
            <input
                type="password"
                name="password"
                required
                class="w-full border rounded p-2">
        </div>

        <div class="mb-4">
            <label class="block mb-1">Confirmer le mot de passe</label>
            <input
                type="password"
                name="confirm_password"
                required
                class="w-full border rounded p-2">
        </div>

        <button
            type="submit"
            class="w-full bg-green-600 text-white p-2 rounded hover:bg-green-700">
            Modifier le mot de passe
        </button>

    </form>

</div>

</body>
</html>