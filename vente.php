<?php
ob_start();

session_start();
require_once 'config_site.php';

$conn = new mysqli("localhost", "root", "", "boulangerie");

if ($conn->connect_error) {
    die("Erreur connexion DB");
}

$conn->set_charset("utf8");

function autoriser($page, $user_id, $conn){

    // Admin = accès total
    if (isset($_SESSION['type_compte']) && $_SESSION['type_compte'] === 'admin') {
        return true;
    }

    $stmtRole = $conn->prepare("
        SELECT role
        FROM utilisateurs
        WHERE id = ?
    ");

    $stmtRole->bind_param("i", $user_id);
    $stmtRole->execute();

    $user = $stmtRole->get_result()->fetch_assoc();

    $role = strtolower(trim($user['role'] ?? ''));

    if($role === 'administrateur'){
        return true;
    }

    $stmt = $conn->prepare("
        SELECT id
        FROM permissions
        WHERE utilisateur_id = ?
        AND page = ?
        AND autorise = 1
    ");

    $stmt->bind_param("is", $user_id, $page);
    $stmt->execute();

    if($stmt->get_result()->num_rows == 0){
        header("Location: dashboard.php?error=access_denied");
        exit();
    }

    return true;
}



/* =========================
   VÉRIFICATION SESSION
========================= */

if (!isset($_SESSION['utilisateur_id'])) {

    header("Location: index.php");
    exit();
}

$utilisateur_id = intval($_SESSION['utilisateur_id']);


$page = basename($_SERVER['PHP_SELF']);

autoriser($page, $utilisateur_id, $conn);

/* =========================
   VÉRIFICATION PERMISSION
========================= */

// 🔥 Vérifier le rôle utilisateur
$stmtRole = $conn->prepare("
    SELECT role
    FROM utilisateurs
    WHERE id = ?
");

$stmtRole->bind_param("i", $utilisateur_id);
$stmtRole->execute();

$userData = $stmtRole->get_result()->fetch_assoc();

$role = strtolower(trim($userData['role'] ?? ''));


$role = strtolower(trim($userData['role'] ?? ''));

/* =========================
   INFOS UTILISATEUR
========================= */

if (!isset($_SESSION['utilisateur_id'])) {

    header("Location: index.php");
    exit();
}

$utilisateur_id = intval($_SESSION['utilisateur_id']);

$page = basename(__FILE__);


/* =========================================================
   ❌ SUPPRESSION VENTE
========================================================= */
if (isset($_GET['delete'])) {

    $id = intval($_GET['delete']);

    // 🔥 récupérer la vente
    $stmt = $conn->prepare("SELECT article, quantite FROM ventes WHERE id=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $vente = $stmt->get_result()->fetch_assoc();

    if ($vente) {

        $article = $vente['article'];
        $quantite = $vente['quantite'];

        // ❌ supprimer la vente
        $stmtDelete = $conn->prepare("DELETE FROM ventes WHERE id=?");
        $stmtDelete->bind_param("i", $id);
        $stmtDelete->execute();

        // ✅ IMPORTANT : NE RIEN FAIRE D'AUTRE
        // car ton stock est calculé automatiquement

        header("Location: vente.php?deleted=1");
        exit;
    }
}

/* =========================================================
   🔹 PRODUITS DISPONIBLES AU MAGASIN
========================================================= */
$produitsMagasin = $conn->query("
    SELECT 
        a.nom AS produit,
        IFNULL(SUM(e.stock),0) AS stock_total,
        MAX(a.prix_vente) AS prix_vente
    FROM articles a
    LEFT JOIN entrees e ON e.article_id = a.id
    GROUP BY a.id
    HAVING stock_total > 0
");

$stock_minimum = 5;

/* =========================================================
   ✅ AJOUT D’UNE VENTE + FIFO
========================================================= */
if (isset($_POST['ajouter'])) {
    $article  = $conn->real_escape_string($_POST['produit']);
    $quantite = intval($_POST['quantite']);
    $vendeur  = $conn->real_escape_string($_POST['vendeur']);
    $client   = $conn->real_escape_string($_POST['client']);
    $telephone= $conn->real_escape_string($_POST['telephone']);

    // Récupérer infos article
    $stmtInfo = $conn->prepare("SELECT id, prix_vente, categorie FROM articles WHERE nom = ?");
    $stmtInfo->bind_param("s", $article);
    $stmtInfo->execute();
    $resInfo = $stmtInfo->get_result()->fetch_assoc();

    if (!$resInfo) { echo "<script>alert('Produit introuvable');</script>"; return; }

    $article_id = $resInfo['id'];
    $prix = floatval($resInfo['prix_vente']);
    $categorie = $conn->real_escape_string($_POST['categorie']);

    // 🔥 Vérifier stock réel
$stmtStock = $conn->prepare("
    SELECT 
        COALESCE((
            SELECT SUM(e.quantite)
            FROM entrees e
            WHERE e.article_id = ?
        ),0)
        -
        COALESCE((
            SELECT SUM(s.quantite)
            FROM sorties s
            WHERE s.article_id = ?
        ),0)
    AS stock_restant
");

$stmtStock->bind_param("ii", $article_id, $article_id);
$stmtStock->execute();

$stockTotal = (int)($stmtStock->get_result()->fetch_assoc()['stock_restant'] ?? 0);

// ❌ Vérification stricte du stock
if ($stockTotal <= 0) {
    echo "<script>
        alert('❌ Stock insuffisant ! Disponible : 0');
        window.location.href = 'vente.php';
    </script>";
    exit;
}

if ($quantite > $stockTotal) {
    echo "<script>
        alert('❌ Stock insuffisant ! Disponible : $stockTotal');
        window.location.href = 'vente.php';
    </script>";
    exit;
}


$conn->begin_transaction();

try {

    // ✅ Enregistrer vente
    $insert = $conn->prepare("
        INSERT INTO ventes (categorie, article, prix, quantite, vendeur, client, telephone, date_vente)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $insert->bind_param("ssdisss", $categorie, $article, $prix, $quantite, $vendeur, $client, $telephone);
    $insert->execute();

   
    $conn->commit();

    header("Location: vente.php?success=1");
    exit;

} 
catch (Exception $e) {

    $conn->rollback();
    echo "<script>alert('Erreur transaction');</script>";
}
// ✅ ICI tu fermes le if (ajouter)
}



if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_id'])) {

    $id = intval($_POST['edit_id']);

    // ancienne valeur
    $old = $conn->query("SELECT quantite FROM ventes WHERE id=$id")->fetch_assoc();
    $ancienne_qte = $old['quantite'];

    $nouvelle_qte = intval($_POST['edit_quantite']);

    $difference = $nouvelle_qte - $ancienne_qte;

    // 🔥 Vérification stock si augmentation
    if ($difference > 0) {

        $article = $_POST['edit_produit'];

        $stmtStock = $conn->prepare("
            SELECT 
            COALESCE((
                SELECT SUM(e.quantite) FROM entrees e WHERE e.article_id=a.id
            ),0) -
            COALESCE((
                SELECT SUM(v.quantite) FROM ventes v WHERE v.article=a.nom
            ),0)
            AS stock_restant
            FROM articles a WHERE a.nom=?
        ");

        $stmtStock->bind_param("s", $article);
        $stmtStock->execute();

        $stock = $stmtStock->get_result()->fetch_assoc()['stock_restant'];

        if ($difference > $stock) {
            echo "<script>alert('Stock insuffisant !');</script>";
            exit;
        }
    }



    

    header("Location: vente.php?updated=1");
    exit;
}
/* =========================================================
   ✏️ MODIFIER VENTE
========================================================= */




/* =========================================================
   🔔 ALERTES STOCK
========================================================= */
$alertes = [];
$resAlertes = $conn->query("
    SELECT 
    a.nom AS produit,
    SUM(e.stock) AS stock_total
FROM entrees e
JOIN articles a ON a.id = e.article_id
GROUP BY a.id
HAVING stock_total <= $stock_minimum
");

$editData = isset($_POST['edit_id']);
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Gestion des Ventes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>

    <style>
.form-control, .btn {
    font-size: 14px;
    padding: 6px 10px;
}

@media (max-width: 576px) {
    .form-control, .btn {
        font-size: 13px;
        padding: 5px 8px;
    }
}
</style>

</head>
<body class="bg-light">

<div class="container-fluid px-2 px-md-3 px-lg-4 py-3">
    <?php if (isset($_GET['success'])): ?>
    <div class="alert alert-success">
        ✅ Vente enregistrée avec succès
    </div>
<?php endif; ?>

    <?php if (!empty($alertes)): ?>
    <div class="alert alert-warning shadow-sm">
        <strong>⚠️ Alerte stock minimum</strong>
        <ul class="mb-0">
            <?php foreach ($alertes as $a): ?>
                <li>
                    <?= htmlspecialchars($a['produit']) ?> :
                    <?= $a['stock_total'] ?> unité(s)
                    <?php if ($a['stock_total'] == 0): ?>
                        <span class="badge bg-danger ms-2">Rupture</span>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
        <h2 class="text-primary">🛒 Gestion des Ventes (produits vendu)</h2>
        <a href="dashboard.php" class="btn btn-secondary">⬅ Retour</a>
    </div>

    <!-- Formulaire d’ajout -->
    <form method="POST" class="card p-4 shadow-sm mb-4">
        <?php if (isset($_GET['deleted'])): ?>
    <div class="alert alert-danger">
        🗑️ Vente supprimée avec succès
    </div>
<?php endif; ?>
    <div class="row g-2">
        <!-- Catégorie -->
        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <select name="categorie" id="categorie" class="form-control" required>
                <option value="">-- Choisir la catégorie --</option>
                <option value="Matières Premières">Matières Premières</option>
                <option value="Produits finis">Produits finis</option>
                <option value="Boutique">Boutique</option>
                <option value="Autres">Autres</option>
            </select>
        </div>

        <!-- Produit -->
        <div class="col-md-3">
            <select name="produit" id="produit" class="form-control" required>
                <option value="">-- Choisir l’article --</option>
                <!-- Articles injectés par JS -->
            </select>
        </div>

        <!-- Prix -->
        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <input type="number" step="1" min="1" name="prix" id="prix" 
       class="form-control bg-light" 
       placeholder="Prix automatique" readonly required>
        </div>

        <!-- Quantité -->
        <div class="col-12 col-sm-6 col-md-3 col-lg-2">
            <input type="number" step="1" min="1" name="quantite" class="form-control" placeholder="Quantité" required>
        </div>

        <!-- Vendeur -->
        <div class="col-md-3">
            <select name="vendeur" class="form-control" required>
                <option value="">-- Choisir le vendeur --</option>
                <?php
                // Récupérer tous les Agents travailleurs
                $agents = $conn->query("SELECT nom, prenom FROM partenaires WHERE type_partenaire='Agents travailleurs' ORDER BY nom ASC");
                while($agent = $agents->fetch_assoc()){
                    $fullName = trim($agent['nom'] . ' ' . $agent['prenom']);
                    echo "<option value='".htmlspecialchars($fullName)."'>".htmlspecialchars($fullName)."</option>";
                }
                ?>
            </select>
        </div>

         <!-- Client -->
        <div class="col-md-3 mt-3">
    <select name="client" id="clientSelect" class="form-control" required>
        <option value="">-- Choisir un client --</option>
    </select>
</div>

        <!-- Téléphone -->
        <div class="col-md-3 mt-3">
    <select name="telephone" id="telephoneSelect" class="form-control" required>
        <option value="">-- Téléphone --</option>
    </select>
</div>

        <!-- Bouton Ajouter -->
        <div class="col-md-3 mt-3">
    <button type="submit" name="ajouter" class="btn btn-success w-100">
➕ Ajouter
</button>
</div>
    </div>
</form>

    <!-- Tableau -->
    <div class="table-responsive">
    <table class="table table-striped table-bordered table-sm">
            <thead class="table-dark">
                <tr>
                    <th>Catégorie</th>
                    <th>Article</th>
                    <th>Prix</th>
                    <th>Quantité</th>
                    <th>Vente Total</th>
                    <th>Vendeur</th>
                    <th>Client</th>
                    <th>Téléphone</th>
                    <th>Date</th>
                    <th>Action</th>
                   
                </tr>
            </thead>
            <tbody>
                <?php
$result = $conn->query("SELECT * FROM ventes ORDER BY date_vente DESC");

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {

        $total = $row['prix'] * $row['quantite'];

        echo "<tr>
<td>".htmlspecialchars(!empty($row['categorie']) ? $row['categorie'] : 'Non défini')."</td>
<td>".htmlspecialchars($row['article'])."</td>
<td>".number_format($row['prix'], 0, ',', ' ')."</td>
<td>{$row['quantite']}</td>
<td>".number_format($total, 0, ',', ' ')." FCFA</td>
<td>".htmlspecialchars($row['vendeur'])."</td>
<td>".htmlspecialchars($row['client'])."</td>
<td>{$row['telephone']}</td>
<td>{$row['date_vente']}</td>

<td class='px-2 py-1'>

<button 
onclick=\"openEditVente(
'{$row['id']}',
'".htmlspecialchars($row['article'], ENT_QUOTES)."',
'".intval($row['prix'])."',
'{$row['quantite']}',
'".htmlspecialchars($row['vendeur'], ENT_QUOTES)."',
'".htmlspecialchars($row['client'], ENT_QUOTES)."',
'".htmlspecialchars($row['telephone'], ENT_QUOTES)."'
)\" 
class='btn btn-sm btn-warning px-2 py-1'>
✏️
</button>

<a href='vente.php?delete={$row['id']}' 
class='btn btn-sm btn-danger'
onclick='return confirm(\"Supprimer cette vente ?\")'>
🗑️
</a>

</td>
</tr>";
    }
} else {
    echo "<tr><td colspan='9' class='text-center text-muted'>Aucune vente enregistrée</td></tr>";
}
                 
                ?>
            </tbody>
        </table>
    </div>
</div>


<div id="editModal" class="hidden fixed inset-0 bg-black/40 flex items-center justify-center z-50">

<div class="bg-white rounded-xl p-3 p-md-4 w-100" style="max-width:400px;">

<h4 class="text-lg font-bold mb-4">Modifier Vente</h4>

<form method="POST" class="space-y-3">

<input type="hidden" name="edit_id" id="edit_id">

<input type="text" name="edit_produit" id="edit_produit"
class="w-full border rounded-lg px-3 py-2">

<input type="number"  step="1" min="1" name="edit_prix" id="edit_prix"
class="w-full border rounded-lg px-3 py-2">

<input type="number" name="edit_quantite" id="edit_quantite"
class="w-full border rounded-lg px-3 py-2">

<input type="text" name="edit_vendeur" id="edit_vendeur"
class="w-full border rounded-lg px-3 py-2">

<input type="text" name="edit_client" id="edit_client"
class="w-full border rounded-lg px-3 py-2">

<input type="text" name="edit_telephone" id="edit_telephone"
class="w-full border rounded-lg px-3 py-2">

<div class="flex justify-end gap-2 pt-3">
<button type="button" onclick="closeEditVente()"
class="px-4 py-2 border rounded-lg">Annuler</button>

<button class="px-4 py-2 bg-green-600 text-white rounded-lg">
Enregistrer
</button>
</div>

</form>

</div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {

    // ==========================
    //  🔹 Gestion catégorie / produit / prix
    // ==========================
    const categorieSelect = document.getElementById('categorie');
const produitSelect = document.getElementById('produit');
const prixInput = document.getElementById('prix');

// 🔥 Mise à jour du prix automatique
function updatePrix() {
    const option = produitSelect.options[produitSelect.selectedIndex];

    if(option && option.dataset.prix){
        prixInput.value = Number(option.dataset.prix).toFixed(0);
    } else {
        prixInput.value = '';
    }
}

// 🔹 Quand produit change → prix change
produitSelect.addEventListener('change', updatePrix);

// 🔹 Quand catégorie change → reset
categorieSelect.addEventListener('change', function() {

    const cat = this.value;

    produitSelect.innerHTML = '<option value="">-- Choisir l’article --</option>';
    prixInput.value = '';

    if(cat === "") return;

    fetch('get_articles.php?categorie=' + encodeURIComponent(cat))
        .then(res => res.json())
        .then(data => {

            data.forEach(article => {

                const option = document.createElement('option');

                option.value = article.nom;
                option.textContent = article.nom;

                // 🔥 TRÈS IMPORTANT
                option.dataset.prix = article.prix_vente || 0;

                produitSelect.appendChild(option);
            });

        })
        .catch(err => console.error('Erreur chargement articles:', err));
});

    // ==========================
    //  🔹 Gestion client / téléphone (AMÉLIORÉ)
    // ==========================
    const clientSelect = document.getElementById('clientSelect');
    const telephoneInput = document.getElementById('telephoneSelect');

    fetch('get_clients.php')
        .then(res => res.json())
        .then(data => {
            data.forEach(client => {

                const fullName = client.nom + (client.prenom ? ' ' + client.prenom : '');

                const option = document.createElement('option');
                option.value = fullName;

                // 🔹 on stocke les DEUX numéros
                option.dataset.telephone1 = client.telephone1 || '';
                option.dataset.telephone2 = client.telephone2 || '';

                // 🔹 affichage propre
                let telDisplay = '';

if(client.telephone1){
    telDisplay += client.telephone1;
}

if(client.telephone2){
    telDisplay += (telDisplay ? ' / ' : '') + client.telephone2;
}

                // afficher seulement le nom du client
option.textContent = fullName;

                clientSelect.appendChild(option);
            });
        })
        .catch(err => console.error('Erreur chargement clients:', err));

    // 🔹 afficher téléphone1 et téléphone2 dans le select téléphone
clientSelect.addEventListener('change', function(){

    const option = clientSelect.options[clientSelect.selectedIndex];

    const tel1 = option.dataset.telephone1 || '';
    const tel2 = option.dataset.telephone2 || '';


    // vider la liste  
telephoneInput.innerHTML = '<option value="">-- Téléphone --</option>';

let telephones = '';

if(tel1){
    telephones += tel1;
}

if(tel2){
    telephones += (telephones ? ' / ' : '') + tel2;
}

if(telephones){
    const opt = document.createElement('option');
    opt.value = telephones;
    opt.textContent = telephones;
    telephoneInput.appendChild(opt);
}
});

});// ← IL MANQUAIT CETTE LIGNE


function openEditVente(id, produit, prix, quantite, vendeur, client, telephone){

    document.getElementById("edit_id").value = id;
    document.getElementById("edit_produit").value = produit;
    document.getElementById("edit_prix").value = parseInt(prix);
    document.getElementById("edit_quantite").value = quantite;
    document.getElementById("edit_vendeur").value = vendeur;
    document.getElementById("edit_client").value = client;
    document.getElementById("edit_telephone").value = telephone;

    document.getElementById("editModal").classList.remove("hidden");
}

function closeEditVente(){
    document.getElementById("editModal").classList.add("hidden");
}
 
</script>


</body>
</html>