<?php
session_start();

require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "boulangerie";

$conn = new mysqli($host, $user, $pass, $dbname);

if ($conn->connect_error) {
    die("Erreur : " . $conn->connect_error);
}

$message = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $nom = trim($_POST['nom']);
    $email = trim($_POST['email']);
    $motdepasse = $_POST['motdepasse'];
    $confirm_motdepasse = $_POST['confirm_motdepasse'];
    $role = "admin";

    if (
        !empty($nom) &&
        !empty($email) &&
        !empty($motdepasse) &&
        !empty($confirm_motdepasse)
    ) {

        if ($motdepasse !== $confirm_motdepasse) {

            $message = "<p class='text-red-600 text-center'>Les mots de passe ne correspondent pas.</p>";
        } else {

            // Vérifier email
            $check = $conn->prepare("SELECT id FROM administrateur WHERE email=?");
            $check->bind_param("s", $email);
            $check->execute();
            $check->store_result();

            if ($check->num_rows > 0) {

                $message = "<p class='text-red-600 text-center'>Cet email existe déjà.</p>";
            } else {

                $hash = password_hash($motdepasse, PASSWORD_BCRYPT);

        
                // Génération code
                $code = rand(100000, 999999);
                $now = date("Y-m-d H:i:s");

$photoName = "";

if(isset($_FILES['photo']) && $_FILES['photo']['error'] == 0){

    $photoName = time() . "_" . $_FILES['photo']['name'];

    move_uploaded_file(
        $_FILES['photo']['tmp_name'],
        "uploads/" . $photoName
    );
}
                // Stocker temporairement les infos dans session
                $_SESSION['pending_admin'] = [
                    'nom' => $nom,
                    'email' => $email,
                    'motdepasse' => $hash,
                    'role' => $role,
                    'photo' => $photoName,
                    'code' => $code
                ];

                $_SESSION['code_created_at'] = time();

                // ENVOI EMAIL (inchangé)
                $mail = new PHPMailer(true);

                try {

                    $mail->isSMTP();
                    $mail->Host = 'smtp.gmail.com';
                    $mail->SMTPAuth = true;
                    $mail->Username = 'mariussawo@gmail.com';
                    $mail->Password = 'giyiashqpnysrwiz';
                    $mail->SMTPSecure = 'tls';
                    $mail->Port = 587;

                    $mail->setFrom('mariussawo@gmail.com', 'Logiciel ETIM-Bénin');
                    $mail->addAddress('mariussawo@gmail.com');

                    $mail->isHTML(true);
                    $mail->CharSet = 'UTF-8';
                    $mail->Encoding = 'base64';
                    $mail->Subject = "Code validation administrateur";

                    $mail->Body = "
        <h3>Code de validation</h3>
        <h1>$code</h1>
    ";

                    $mail->send();

                    $_SESSION['admin_email'] = $email;

                    header("Location: verification_code.php");
                    exit();
                } catch (Exception $e) {
                    $message = "Erreur email";
                }

                
            }
        }
    } else {

        $message = "
        <p class='text-red-600 text-center'>
            Tous les champs sont obligatoires.
        </p>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter Administrateur</title>

    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-amber-100 min-h-screen flex items-center justify-center">

    <div class="bg-white p-8 rounded-2xl shadow-xl w-full max-w-md">

        <div class="flex justify-between items-center mb-6">

            <h2 class="text-2xl font-bold text-amber-700">
                Ajouter Administrateur
            </h2>

            <a href="index.php"
                class="bg-amber-600 text-white px-4 py-2 rounded-lg hover:bg-amber-700">
                Connexion
            </a>

        </div>

        <form method="POST" enctype="multipart/form-data" class="space-y-4">

            <input type="text"
                name="nom"
                placeholder="Nom complet"
                class="w-full border rounded-lg px-3 py-2"
                required>

            <input type="email"
                name="email"
                placeholder="Adresse email"
                class="w-full border rounded-lg px-3 py-2"
                required>

            <input type="password"
                name="motdepasse"
                placeholder="Mot de passe"
                class="w-full border rounded-lg px-3 py-2"
                required>

            <input type="password"
                name="confirm_motdepasse"
                placeholder="Confirmer mot de passe"
                class="w-full border rounded-lg px-3 py-2"
                required>

            <input type="file"
                name="photo"
                class="w-full border rounded-lg px-3 py-2">

            <button type="submit"
                class="w-full bg-amber-600 text-white py-3 rounded-lg hover:bg-amber-700">

                S'inscrire

            </button>

        </form>

        <?= $message ?>

    </div>

</body>

</html>