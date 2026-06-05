<?php
session_start();

$conn = new mysqli("localhost","root","","boulangerie");

$message = "";

if(isset($_POST['valider'])){

    $code = trim($_POST['code']);

    // session admin
    if(!isset($_SESSION['pending_admin'])){

        die("Session expirée.");
    }

    $data = $_SESSION['pending_admin'];

    // 🔒 vérification expiration
   // 🔒 vérification expiration

if(!isset($_SESSION['code_created_at'])){

    die("Session expirée ou code introuvable.");
}

$created = $_SESSION['code_created_at'];

if(time() - $created > 3600){

        $message = "
        <p class='text-red-600 text-center'>
            Code expiré.
        </p>";

    } else {

        // 🔒 tentatives
        if(!isset($_SESSION['attempts'])){
            $_SESSION['attempts'] = 0;
        }

        if($_SESSION['attempts'] >= 6){

            $message = "
            <p class='text-red-600 text-center'>
                Trop de tentatives.
            </p>";

        } else {

            // ✅ BON CODE
            if($code == $data['code']){

                $stmt = $conn->prepare("
                    INSERT INTO administrateur
                    (
                        nom,
                        email,
                        motdepasse,
                        role,
                        photo,
                        code_validation,
                        code_created_at,
                        valide,
                        date_creation
                    )
                    VALUES(?,?,?,?,?,?,?,1,NOW())
                ");

                $now = date("Y-m-d H:i:s");

                $stmt->bind_param(
                    "sssssss",
                    $data['nom'],
                    $data['email'],
                    $data['motdepasse'],
                    $data['role'],
                    $data['photo'],
                    $data['code'],
                    $now
                );

                if($stmt->execute()){

                    unset($_SESSION['pending_admin']);
                    unset($_SESSION['attempts']);
                    unset($_SESSION['code_created_at']);

                    // ✅ popup succès + redirection
                    echo "
                    <script>

                    alert('Votre compte a été confirmé avec succès');

                    window.location.href='index.php';

                    </script>
                    ";

                    exit();

                }

            } else {

                $_SESSION['attempts']++;

                $message = "
                <p class='text-red-600 text-center'>
                    Code invalide.
                </p>";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang='fr'>
<head>
<meta charset='UTF-8'>
<title>Validation</title>

<script src='https://cdn.tailwindcss.com'></script>
</head>

<body class='bg-amber-100 flex items-center justify-center min-h-screen'>

<div class='bg-white p-8 rounded-2xl shadow-xl w-full max-w-md'>

    <h2 class='text-2xl font-bold text-center text-amber-700 mb-6'>
        Validation Administrateur
    </h2>

    <!-- TIMER -->
    <div class='text-center text-sm text-gray-600 mb-4'>
        Temps restant :
        <span id='timer' class='font-bold text-red-600'></span>
    </div>

    <form method='POST' class='space-y-4'>

        <input type='text'
        name='code'
        placeholder='Entrer le code'
        class='w-full border rounded-lg px-3 py-2'
        required>

        <button type='submit'
        name='valider'
        class='w-full bg-amber-600 text-white py-3 rounded-lg'>

            Valider le compte

        </button>

    </form>

    <?= $message ?>

</div>

<script>

let duration = 3600;

function updateTimer(){

    let hours = Math.floor(duration / 3600);

    let minutes = Math.floor((duration % 3600) / 60);

    let seconds = duration % 60;

    document.getElementById('timer').innerHTML =
        hours+'h '+minutes+'m '+seconds+'s';

    if(duration <= 0){

        document.getElementById('timer').innerHTML='Expiré';

        return;
    }

    duration--;
}

setInterval(updateTimer,1000);

</script>

</body>
</html>