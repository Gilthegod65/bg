<?php
session_start();
$conn = new mysqli("localhost", "root", "", "boulangerie");

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require 'vendor/autoload.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST['email']);
    $code = rand(100000, 999999);

    // =========================
    // VERIFIER SI EMAIL EXISTE
    // =========================

    $check1 = $conn->prepare("SELECT id FROM utilisateurs WHERE email=?");
    $check1->bind_param("s", $email);
    $check1->execute();
    $res1 = $check1->get_result();

    $check2 = $conn->prepare("SELECT id FROM administrateur WHERE email=?");
    $check2->bind_param("s", $email);
    $check2->execute();
    $res2 = $check2->get_result();

    if ($res1->num_rows == 0 && $res2->num_rows == 0) {
        die("Aucun compte trouvé avec cet email.");
    }

    // =========================
    // SUPPRIMER ANCIENS CODES
    // =========================
    $delete = $conn->prepare("DELETE FROM reset_password WHERE email=?");
    $delete->bind_param("s", $email);
    $delete->execute();

    // =========================
    // INSÉRER NOUVEAU CODE
    // =========================
    $stmt = $conn->prepare("INSERT INTO reset_password(email, code) VALUES (?, ?)");
    $stmt->bind_param("ss", $email, $code);
    $stmt->execute();

    $_SESSION['email_reset'] = $email;

    // =========================
    // ENVOI EMAIL
    // =========================

    $mail = new PHPMailer(true);
    
    $mail->isSMTP();
    $mail->Host = "smtp.gmail.com";
    $mail->SMTPAuth = true;

    $mail->Username = "mariussawo@gmail.com";
    $mail->Password = "giyiashqpnysrwiz";

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port = 587;

    $mail->setFrom("mariussawo@gmail.com", "Boulangerie");

    $mail->addAddress($email); // email de la personne qui demande la réinitialisation

    $mail->isHTML(true);
    $mail->Subject = "Code de réinitialisation";
    $mail->Body = "
<h3>Réinitialisation du mot de passe</h3>
<p>Votre code de vérification est :</p>
<h2>$code</h2>
<p>Ce code expire dans 5 minutes.</p>
";



    try {

    $mail->send();

    header("Location: verifier_code.php");
    exit;

} catch (Exception $e) {

    die("Erreur lors de l'envoi : " . $mail->ErrorInfo);

}
}
?>

<form method="POST">
    <input type="email" name="email" placeholder="Votre email" required>
    <button type="submit">Envoyer le code</button>
</form>