<?php
date_default_timezone_set('Africa/Porto-Novo');
session_start();

require 'vendor/autoload.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

$conn = new mysqli(
    "localhost",
    "root",
    "",
    "boulangerie"
);

if($conn->connect_error){
    die("error");
}

/* Génération code */

$code = rand(100000,999999);

$expire = date(
    "Y-m-d H:i:s",
    strtotime("+1 hour")
);

/* Sauvegarde */

$stmt = $conn->prepare("
INSERT INTO codes_admin_validation
(code,email_admin,used,expire_at)
VALUES (?,?,0,?)
");

$emailAdmin = "mariussawo@gmail.com";

$stmt->bind_param(
    "sss",
    $code,
    $emailAdmin,
    $expire
);

$stmt->execute();

/* ENVOI EMAIL AVEC PHPMAILER */

$mail = new PHPMailer(true);

try{

    $mail->isSMTP();

    $mail->Host = 'smtp.gmail.com';

    $mail->SMTPAuth = true;

    // TON EMAIL GMAIL
    $mail->Username = 'mariussawo@gmail.com';

    // MOT DE PASSE APPLICATION GOOGLE
   $mail->Password = 'giyiashqpnysrwiz';

    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;

    $mail->Port = 587;

    $mail->setFrom(
        'mariussawo@gmail.com',
        'Logiciel ETIM-Bénin'
    );

    $mail->addAddress($emailAdmin);

    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->Encoding = 'base64';

    $mail->Subject = 'Code de validation utilisateur';

    $mail->Body = "
    <div style='font-family:Arial;padding:20px'>
    
        <h2 style='color:#d97706'>
        Code de validation
        </h2>

        <p>
        Votre code de validation est :
        </p>

        <h1 style='letter-spacing:5px'>
        $code
        </h1>

        <p>
        Ce code expire dans 1 heure.
        </p>

    </div>
    ";

    $mail->send();

    echo "success";

}catch(Exception $e){

    echo $mail->ErrorInfo;

}
?>