<?php
session_start();

$conn = new mysqli("localhost","root","","boulangerie");

if($conn->connect_error){
    die("Erreur");
}

/* =========================
   VALIDATION CODE ADMIN
========================= */

$code_input = trim($_POST['code_admin'] ?? '');

if(empty($code_input)){
    die("Veuillez entrer le code administrateur");
}

/* Vérifier le code */

date_default_timezone_set('Africa/Porto-Novo');

/* Vérifier le code */

$check = $conn->prepare("
SELECT id, code, expire_at
FROM codes_admin_validation
WHERE code = ?
AND used = 0
LIMIT 1
");

$check->bind_param("s", $code_input);

$check->execute();

$result = $check->get_result();

if($result->num_rows <= 0){

    die("Code invalide");

}

/* Récupération */

$codeData = $result->fetch_assoc();

/* Vérification expiration */

$currentDate = date("Y-m-d H:i:s");

if($currentDate > $codeData['expire_at']){

    die("Code expiré");

}

/* Marquer utilisé */

$update = $conn->prepare("
UPDATE codes_admin_validation
SET used = 1
WHERE id = ?
");

$update->bind_param(
    "i",
    $codeData['id']
);

$update->execute();

/* =========================
   DONNÉES UTILISATEUR
========================= */

$nom = trim($_POST['nom']." ".$_POST['prenom']);
$email = trim($_POST['email']);
$role = $_POST['role'];

$motdepasse = $_POST['motdepasse'];
$confirm = $_POST['confirm'];

/* Vérification mots de passe */

if($motdepasse !== $confirm){
    die("Les mots de passe ne correspondent pas");
}

/* Vérification email déjà existant */

$checkEmail = $conn->prepare("
SELECT id FROM utilisateurs 
WHERE email = ?
");

$checkEmail->bind_param("s", $email);
$checkEmail->execute();

$emailResult = $checkEmail->get_result();

if($emailResult->num_rows > 0){
    die("Cet email existe déjà");
}

/* Hash mot de passe */

$hash = password_hash(
    $motdepasse,
    PASSWORD_DEFAULT
);

/* =========================
   UPLOAD PHOTO
========================= */

$photo = "";

if(!empty($_FILES['photo']['name'])){

    $extension = pathinfo(
        $_FILES['photo']['name'],
        PATHINFO_EXTENSION
    );

    $photo = uniqid().".".$extension;

    move_uploaded_file(
        $_FILES['photo']['tmp_name'],
        "uploads/".$photo
    );
}

/* =========================
   AJOUT UTILISATEUR
========================= */

$stmt = $conn->prepare("
INSERT INTO utilisateurs
(nom,email,motdepasse,role,photo,cree_par)
VALUES (?,?,?,?,?,?)
");

$cree_par = $_SESSION['utilisateur_id'];

$stmt->bind_param(
    "sssssi",
    $nom,
    $email,
    $hash,
    $role,
    $photo,
    $cree_par
);

$stmt->execute();

$user_id = $stmt->insert_id;

/* =========================
   PAGES DISPONIBLES
========================= */

$allPages = [
    "dashboard.php",
    "partenaires.php",
    "vente.php",
    "personnels.php",
    "rapport.php",
    "sortie.php",
    "produits.php",
    "parametres.php",
    "usage.php",
    "magasin.php",
    "corbeille.php",
    "entree.php",
    "unite.php",
    "articles.php",
    "bilan.php"
];

/* =========================
   ACCÈS TOTAL
========================= */

if(isset($_POST['full_access'])){

    foreach($allPages as $page){

        /* Éviter doublon */

        $checkPerm = $conn->prepare("
        SELECT id FROM permissions
        WHERE utilisateur_id = ?
        AND page = ?
        ");

        $checkPerm->bind_param(
            "is",
            $user_id,
            $page
        );

        $checkPerm->execute();

        $exists = $checkPerm
        ->get_result();

        if($exists->num_rows == 0){

            $perm = $conn->prepare("
            INSERT INTO permissions
            (utilisateur_id,page,autorise)
            VALUES (?,?,1)
            ");

            $perm->bind_param(
                "is",
                $user_id,
                $page
            );

            $perm->execute();
        }
    }

}

/* =========================
   PERMISSIONS MANUELLES
========================= */

elseif(isset($_POST['permissions'])){

    foreach($_POST['permissions'] as $page){

        /* Sécurité page */

        if(!in_array($page, $allPages)){
            continue;
        }

        /* Vérifier doublon */

        $checkPerm = $conn->prepare("
        SELECT id FROM permissions
        WHERE utilisateur_id = ?
        AND page = ?
        ");

        $checkPerm->bind_param(
            "is",
            $user_id,
            $page
        );

        $checkPerm->execute();

        $exists = $checkPerm
        ->get_result();

        if($exists->num_rows == 0){

            $perm = $conn->prepare("
            INSERT INTO permissions
            (utilisateur_id,page,autorise)
            VALUES (?,?,1)
            ");

            $perm->bind_param(
                "is",
                $user_id,
                $page
            );

            $perm->execute();
        }
    }
}

/* =========================
   REDIRECTION
========================= */

header("Location: personnels.php?success=1");
exit();
?>