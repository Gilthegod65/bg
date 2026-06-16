<?php

require __DIR__ . '/vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = new mysqli("localhost", "root", "", "boulangerie");

if ($conn->connect_error) {
    die("Erreur de connexion : " . $conn->connect_error);
}

$email = trim($_POST['email']);

// Vérifier si l'email existe
$existe = false;

$stmt = $conn->prepare("SELECT id FROM utilisateurs WHERE email=?");
$stmt->bind_param("s", $email);
$stmt->execute();
$stmt->store_result();

if ($stmt->num_rows > 0) {
    $existe = true;
}

$stmt2 = $conn->prepare("SELECT id FROM administrateur WHERE email=?");
$stmt2->bind_param("s", $email);
$stmt2->execute();
$stmt2->store_result();

if ($stmt2->num_rows > 0) {
    $existe = true;
}

if (!$existe) {
    die("Aucun compte trouvé avec cet email.");
}

$code = rand(100000, 999999);

$expiration = date("Y-m-d H:i:s", strtotime("+15 minutes"));


$stmt3 = $conn->prepare("
INSERT INTO password_resets(email, code, expiration)
VALUES (?, ?, ?)
");

$stmt3->bind_param("sss", $email, $code, $expiration);
$stmt3->execute();

$mail = new PHPMailer(true);

try {

    $mail->isSMTP();
    $mail->Host       = 'smtp.gmail.com';
    $mail->SMTPAuth   = true;

    // Ton compte Gmail
    $mail->Username   = 'mariussawo@gmail.com';

    // Mot de passe d'application Gmail
    $mail->Password   = 'giyiashqpnysrwiz';

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = 587;

    $mail->setFrom('mariussawo@gmail.com', 'Logiciel ETIM-Bénin');
    $mail->addAddress($email);

    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';
    $mail->Subject = 'Code de réinitialisation chez Diallo Store';

    $mail->Body = "
        <h3>Réinitialisation du mot de passe</h3>
        <p>Votre code de vérification est :</p>
        <h2>{$code}</h2>
        <p>Ce code expire dans 15 minutes.</p>
    ";

    $mail->send();

    header("Location: verifier_code.php?email=" . urlencode($email));
    exit();

} catch (Exception $e) {

    echo "Erreur lors de l'envoi du mail : " . $mail->ErrorInfo;
}
?>