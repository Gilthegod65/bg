<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost", "root", "", "boulangerie");

$utilisateur_id = $_SESSION['utilisateur_id'];
$page = basename($_SERVER['PHP_SELF']);

/* =========================
   ADMIN = accès total
========================= */
if (isset($_SESSION['type_compte']) && $_SESSION['type_compte'] === 'admin') {
    // admin autorisé → on STOP mais proprement
    return;
}

/* =========================
   Vérification permissions utilisateur
========================= */
$stmt = $conn->prepare("
    SELECT id
    FROM permissions
    WHERE utilisateur_id = ?
    AND page = ?
    AND autorise = 1
    LIMIT 1
");

$stmt->bind_param("is", $utilisateur_id, $page);
$stmt->execute();
$result = $stmt->get_result();

/* =========================
   REFUS STRICT
========================= */
if ($result->num_rows === 0) {

    http_response_code(403);

    die("
    <div style='
        display:flex;
        justify-content:center;
        align-items:center;
        height:100vh;
        font-family:Arial;
        flex-direction:column;
        text-align:center;
    '>
        <h1 style='color:red;font-size:40px;'>⛔ Accès refusé</h1>
        <p>Vous n'avez pas la permission d'accéder à cette page.</p>
    </div>
    ");
}
?>