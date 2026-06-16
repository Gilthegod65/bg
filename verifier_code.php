<?php
$conn = new mysqli("localhost", "root", "", "boulangerie");

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$message = "";
$email = $_GET['email'] ?? '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    $email = $_POST['email'];
    $code = trim($_POST['code']);

    $stmt = $conn->prepare("
        SELECT id
        FROM password_resets
        WHERE email = ?
        AND code = ?
        ORDER BY id DESC
        LIMIT 1
    ");

    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows > 0) {

        header("Location: nouveau_motdepasse.php?email=" . urlencode($email));
        exit();

    } else {

        $message = "
        <div class='bg-red-100 text-red-700 p-3 rounded mb-4'>
            Code invalide ou expiré.
        </div>";
    }

    $stmt->close();
}

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification du code</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-100 flex justify-center items-center min-h-screen">

    <div class="bg-white p-6 rounded-xl shadow-lg w-full max-w-md">

        <h2 class="text-2xl font-bold text-center mb-4">
            Vérification du code
        </h2>

        <?= $message ?>

        <form method="POST">

            <input type="hidden"
                name="email"
                value="<?= htmlspecialchars($email) ?>">

            <div class="mb-4">
                <label class="block mb-2">
                    Code reçu par email
                </label>

                <input
                    type="text"
                    name="code"
                    required
                    class="w-full border rounded p-2"
                    placeholder="Entrez le code">
            </div>

            <button
                type="submit"
                class="w-full bg-amber-600 text-white py-2 rounded hover:bg-amber-700">
                Vérifier
            </button>

        </form>

    </div>

</body>

</html>