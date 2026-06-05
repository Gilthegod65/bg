<?php 
session_start();
$conn = new mysqli("localhost", "root", "", "boulangerie");
$conn->set_charset("utf8");

if ($conn->connect_error) {
    die("Erreur : " . $conn->connect_error);
}

// Vérifier si la table existe
$tableCheck = $conn->query("SHOW TABLES LIKE 'informations_entreprise'");
if ($tableCheck->num_rows === 0) {
    die("<h3 style='color:red;'>Erreur : La table 'informations_entreprise' n'existe pas.<br>
    Veuillez la créer dans phpMyAdmin.</h3>");
}

// Récupération des informations de l'entreprise
$sql = "SELECT * FROM informations_entreprise LIMIT 1";
$result = $conn->query($sql);
$info = ($result && $result->num_rows > 0) ? $result->fetch_assoc() : null;
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paramètres - Informations entreprise <?= htmlspecialchars($info['nom'] ?? 'Entreprise') ?></title>
    <link rel="stylesheet" href="style.css">

    <style>
        body {
    background: #f4f4f4;
    font-family: Arial, sans-serif;
}

/* conteneur global centré */
.page-wrapper {
    min-height: 100vh;
    display: flex;
    flex-direction: column;
    align-items: center;
}

/* carte */
.card {
    padding:20px;
    width:500px;
    border:1px solid #ccc;
    border-radius:8px;
    background: white;
    box-shadow: 0 6px 18px rgba(0,0,0,0.08);
}

/* boutons centrés */
.center-actions {
    display: flex;
    justify-content: center;
    gap: 20px;
    margin-top: 30px;
}

.btn-design {
    padding: 12px 22px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    font-size: 14px;
    transition: 0.25s ease;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}

.btn-retour {
    background: #6c757d;
    color: white;
}

.btn-retour:hover {
    background: #545b62;
    transform: translateY(-2px);
}

.btn-accueil {
    background: #c58b2a;
    color: white;
}

.btn-accueil:hover {
    background: #a87420;
    transform: translateY(-2px);
}

/* Conteneur centré */
.center-actions {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 15px;
    margin: 40px auto;
    width: 100%;
}

/* Style bouton moderne */
.btn-action {
    padding: 12px 28px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: 600;
    font-size: 14px;
    transition: all 0.25s ease;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    border: none;
    display: inline-block;
}

/* Bouton retour */
.btn-retour {
    background: #6c757d;
    color: white;
}

.btn-retour:hover {
    background: #5a6268;
    transform: translateY(-2px);
}

/* Bouton accueil */
.btn-accueil {
    background: linear-gradient(135deg, #d4a373, #b08968);
    color: white;
}

.btn-accueil:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 14px rgba(0,0,0,0.15);
}

</style>

</head>
<body>
<div class="page-wrapper">

<h2>Informations de l'entreprise</h2>

<?php if ($info): ?>
<div class="card" style="padding:20px; width:500px; border:1px solid #ccc; border-radius:8px;">

    <h3><?= htmlspecialchars($info['nom']); ?></h3>

    <?php if (!empty($info['logo'])): ?>
        <img src="uploads/<?= htmlspecialchars($info['logo']); ?>" 
             alt="Logo" 
             style="width:120px; margin-top:10px;">
    <?php endif; ?>

    <p><strong>Email :</strong> <?= htmlspecialchars($info['email'] ?? ''); ?></p>
    <p><strong>Téléphone :</strong> <?= htmlspecialchars($info['telephone'] ?? ''); ?></p>
    <p><strong>Adresse :</strong> <?= htmlspecialchars($info['adresse'] ?? ''); ?></p>
    <p><strong>IFU :</strong> <?= htmlspecialchars($info['ifu'] ?? ''); ?></p>
    <p><strong>RCCM :</strong> <?= htmlspecialchars($info['rccm'] ?? ''); ?></p>

    <p><strong>Description :</strong></p>
    <p><?= nl2br(htmlspecialchars($info['description'])); ?></p>

    <p style="margin-top:10px; font-size:12px; color:gray;">
        <strong>Dernière mise à jour :</strong> <?= htmlspecialchars($info['date_ajout']); ?>
    </p>

    <a href="modifier_infos.php" class="btn">Modifier</a>
</div>

<?php else: ?>

<p style="color:orange;">
Aucune information trouvée.  
<a href="modifier_infos.php">Ajouter des informations</a>
</p>

<?php endif; ?>
<!-- Boutons centrés -->
<div class="center-actions">
    <a href="javascript:history.back()" class="btn-action btn-retour">
        ← Retour
    </a>

    <a href="dashboard.php" class="btn-action btn-accueil">
        🏠 Retour à l'accueil
    </a>
</div>

</div>
</body>
</html>
