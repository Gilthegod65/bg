<?php
session_start();
require_once 'verifier_permission.php';
if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

// Connexion à la base
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) die("Erreur : " . $conn->connect_error);

// ================= INFOS ENTREPRISE =================
$infoEntreprise = null;
$resInfo = $conn->query("SELECT * FROM informations_entreprise LIMIT 1");
if ($resInfo && $resInfo->num_rows > 0) {
    $infoEntreprise = $resInfo->fetch_assoc();
}

// Infos utilisateur
$utilisateur_id = $_SESSION['utilisateur_id'];

$user = null;

// Recherche dans utilisateurs
$stmt = $conn->prepare("
    SELECT nom, role, photo
    FROM utilisateurs
    WHERE id = ?
");
$stmt->bind_param("i", $utilisateur_id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

// Si non trouvé → recherche dans administrateur
if (!$user) {

    $stmt = $conn->prepare("
        SELECT nom, role, photo
        FROM administrateur
        WHERE id = ?
    ");
    $stmt->bind_param("i", $utilisateur_id);
    $stmt->execute();

    $user = $stmt->get_result()->fetch_assoc();
}

$userPhoto = !empty($user['photo'])
    ? "uploads/" . $user['photo']
    : "assets/logo.png";

// 📅 Dates
$dateDebut = $_GET['date_debut'] ?? date('Y-m-d');
$dateFin   = $_GET['date_fin'] ?? date('Y-m-d');

// ================= BÉNÉFICE =================
$stmt = $conn->prepare("
    SELECT 
        SUM((v.prix - e.prix_achat) * v.quantite) AS benefice
    FROM ventes v
    JOIN articles a ON a.nom = v.article
    JOIN entrees e ON e.article_id = a.id
    WHERE DATE(v.date_vente) BETWEEN ? AND ?
");

$stmt->bind_param("ss", $dateDebut, $dateFin);
$stmt->execute();
$b = $stmt->get_result()->fetch_assoc();
$beneficeJour = $b['benefice'] ?? 0;

// ================= CHIFFRE D’AFFAIRES & QUANTITÉ =================
$stmt = $conn->prepare("
    SELECT 
        article,
        SUM(prix * quantite) AS total_vente
    FROM ventes
    WHERE DATE(date_vente) BETWEEN ? AND ?
    GROUP BY article
");
$stmt->bind_param("ss", $dateDebut, $dateFin);
$stmt->execute();
$r = $stmt->get_result()->fetch_assoc();

$totalVentes = $r['total'] ?? 0;
$totalProduitsVendus = $r['quantite'] ?? 0;

// ================= GRAPH VENTES PAR PRODUIT =================
$ventesLabels = [];
$ventesData = [];

$stmt = $conn->prepare("
    SELECT 
        article,
        SUM(prix * quantite) AS total_vente
    FROM ventes
    WHERE DATE(date_vente) BETWEEN ? AND ?
    GROUP BY article
");
$stmt->bind_param("ss", $dateDebut, $dateFin);
$stmt->execute();
$resVentes = $stmt->get_result();

while ($row = $resVentes->fetch_assoc()) {
    $ventesLabels[] = $row['article'];
    $ventesData[] = (float)$row['total_vente'];
}

// ================= LISTE DES VENTES =================
$stmt = $conn->prepare("
    SELECT 
        article,
        quantite,
        prix,
        (prix * quantite) AS total,
        date_vente
    FROM ventes
    WHERE DATE(date_vente) BETWEEN ? AND ?
    ORDER BY date_vente DESC
");
$stmt->bind_param("ss", $dateDebut, $dateFin);
$stmt->execute();
$ventesListe = $stmt->get_result();
?>
    
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Rapport - Boulangerie</title>
<script src="https://cdn.tailwindcss.com"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
</head>
<body class="bg-gray-50 min-h-screen flex">

<!-- Menu latéral -->
<?php include 'sidebar.php'; ?>

<!-- Contenu principal -->
<main class="flex-1 p-6">
    <header class="flex items-center justify-between mb-6">
        <h2 class="text-2xl font-semibold">📊 Rapport des ventes</h2>
        <div class="flex items-center gap-3">
            <div class="text-right">
                <div class="font-medium"><?= htmlspecialchars($user['nom']); ?></div>
                <div class="text-sm text-gray-500"><?= htmlspecialchars($user['role']); ?></div>
            </div>
            <img src="<?= $userPhoto ?>" alt="user" class="w-10 h-10 rounded-full object-cover">
        </div>
    </header>

    <!-- Sélecteur de date -->
    <form method="GET" class="mb-6 flex flex-wrap items-center gap-3 bg-white p-4 rounded shadow">
    <label class="font-medium text-gray-700">📅 Période :</label>

    <input type="date" name="date_debut"
           value="<?= htmlspecialchars($dateDebut); ?>"
           class="border px-2 py-1 rounded">

    <span class="text-gray-500">au</span>

    <input type="date" name="date_fin"
           value="<?= htmlspecialchars($dateFin); ?>"
           class="border px-2 py-1 rounded">

    <button type="submit"
            class="bg-amber-600 text-white px-4 py-2 rounded hover:bg-amber-700">
        Afficher
    </button>
</form>

    <!-- Boutons d'action -->
    <div class="flex gap-3 mb-4">
        <button type="button" id="exportPDF" class="bg-red-600 text-white px-4 py-2 rounded hover:bg-red-700">📄 Exporter en PDF</button>
    </div>

    <h3 class="text-gray-700 mb-3">Rapport du 
<strong><?= date('d/m/Y', strtotime($dateDebut)); ?> au <?= date('d/m/Y', strtotime($dateFin)); ?></strong>
    </h3>

    <!-- Cartes récap -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-6">
        <div class="p-4 bg-white rounded shadow">
            <div class="text-sm text-gray-500">Chiffre d'affaires total</div>
            <div class="text-2xl font-bold text-amber-700"><?= number_format($totalVentes, 2); ?> FCFA</div>
        </div>
        <div class="p-4 bg-white rounded shadow">
            <div class="text-sm text-gray-500">Total produits vendus</div>
            <div class="text-2xl font-bold text-amber-700"><?= $totalProduitsVendus; ?></div>
        </div>
        <div class="p-4 bg-white rounded shadow">
            <div class="text-sm text-gray-500">Bénéfice du jour</div>
            <div class="text-2xl font-bold text-green-600">
                <?= number_format($beneficeJour, 2); ?> FCFA
            </div>
        </div>
    </div>

    <!-- Graphique -->
    <div id="rapport-section" class="p-4 bg-white rounded shadow w-full max-w-3xl mx-auto">
        <h3 class="text-lg font-semibold mb-3 text-center">📈 Ventes par produit (FCFA)</h3>
        <div class="flex justify-center">
            <canvas id="chartVentesRapport" style="max-height: 320px; width: 100%;"></canvas>
        </div>
    </div>

    <!-- Tableau des ventes -->
    <div class="bg-white rounded shadow p-4 mt-6">
        <h3 class="font-semibold mb-3">📋 Détail des ventes</h3>
       <table class="w-full text-sm border-collapse table-fixed">
    <thead class="bg-gray-100">
        <tr>
            <th class="border p-2 w-1/4 text-left">Produit</th>
            <th class="border p-2 w-1/6 text-center">Quantité</th>
            <th class="border p-2 w-1/6 text-center">Prix</th>
            <th class="border p-2 w-1/6 text-center">Total</th>
            <th class="border p-2 w-1/4 text-center">Date et Heure</th>

        </tr>
    </thead>
    <tbody>
        <?php if ($ventesListe->num_rows > 0): ?>
        <?php mysqli_data_seek($ventesListe,0); while ($v = $ventesListe->fetch_assoc()): ?>
        <tr class="border-t hover:bg-gray-50">
            <td class="p-2 text-left"><?= htmlspecialchars($v['article']) ?></td>
            <td class="p-2 text-center"><?= $v['quantite'] ?></td>
            <td class="p-2 text-center"><?= number_format($v['prix'], 0) ?> FCFA</td>
            <td class="p-2 text-center font-bold"><?= number_format($v['total'], 0) ?> FCFA</td>
            <td class="p-2 text-center"><?= date('d/m/Y H:i', strtotime($v['date_vente'])) ?></td>

        </tr>
        <?php endwhile; ?>
        <?php else: ?>
        <tr>
            <td colspan="5" class="text-center text-gray-500 py-4">
                Aucune vente enregistrée pour cette date
            </td>
        </tr>
        <?php endif; ?>
    </tbody>
</table>

    </div>

</main>

<script>
// ===== INITIALISATION DU GRAPH =====
const ctx = document.getElementById('chartVentesRapport');
if(ctx){
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= json_encode($ventesLabels) ?>,
            datasets: [{
                label: "Ventes (FCFA)",
                data: <?= json_encode($ventesData) ?>,
                backgroundColor: 'rgba(245,158,11,0.7)'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } }
        }
    });
}

// ===== EXPORT PDF =====
document.getElementById('exportPDF').addEventListener('click', async () => {
    const { jsPDF } = window.jspdf;
    const pdf = new jsPDF('p', 'mm', 'a4');

    const pageWidth = pdf.internal.pageSize.getWidth();
    const pageHeight = pdf.internal.pageSize.getHeight();
    let y = 15;

    async function loadImage(url){
        return new Promise((resolve)=>{
            const img = new Image();
            img.crossOrigin = "anonymous";
            img.onload = () => resolve(img);
            img.onerror = () => resolve(null);
            img.src = url;
        });
    }

    const logo = <?php echo !empty($infoEntreprise['logo']) ? 'await loadImage("uploads/' . $infoEntreprise['logo'] . '")' : 'null'; ?>;

    // HEADER ENTREPRISE
    pdf.setFillColor(245,158,11);
    pdf.rect(0,0,pageWidth,50,'F');

    if(logo){
        pdf.addImage(logo,'PNG',10,10,25,25);
    }

    pdf.setTextColor(255);
    pdf.setFontSize(16);
    pdf.text("<?= addslashes($infoEntreprise['nom'] ?? '') ?>",45,15);

    pdf.setFontSize(10);
    pdf.text("Adresse : <?= addslashes($infoEntreprise['adresse'] ?? '') ?>",45,22);
    pdf.text("Téléphone : <?= addslashes($infoEntreprise['telephone'] ?? '') ?> | Email : <?= addslashes($infoEntreprise['email'] ?? '') ?>",45,28);
    pdf.text("IFU : <?= addslashes($infoEntreprise['ifu'] ?? '') ?> | RCCM : <?= addslashes($infoEntreprise['rccm'] ?? '') ?>",45,34);

    y = 55;
    pdf.setTextColor(0);

    pdf.setFontSize(14);
    pdf.text("Rapport des ventes du <?= date('d/m/Y', strtotime($dateDebut)); ?> au <?= date('d/m/Y', strtotime($dateFin)); ?>", pageWidth/2, y, {align:'center'});
    y += 12;

    // BOXES RECAP
    const boxW = 55;
    const startX = (pageWidth - (boxW*3 + 10)) / 2;
    function box(x,title,val,color){
        pdf.setFillColor(...color);
        pdf.roundedRect(x,y,boxW,22,3,3,'F');
        pdf.setTextColor(255);
        pdf.setFontSize(9);
        pdf.text(title,x+4,y+7);
        pdf.setFontSize(12);
        pdf.text(val,x+4,y+15);
    }

    box(startX,"Chiffre d'affaires","<?= number_format($totalVentes,0); ?> FCFA",[245,158,11]);
    box(startX+boxW+5,"Produits vendus","<?= $totalProduitsVendus; ?>",[59,130,246]);
    box(startX+(boxW+5)*2,"Bénéfice","<?= number_format($beneficeJour,0); ?> FCFA",[16,185,129]);
    y += 35;

    // GRAPH
    const canvas = document.getElementById("chartVentesRapport");
    const img = canvas.toDataURL("image/png");
    pdf.addImage(img,"PNG",20,y,pageWidth-40,70);
    y += 80;

    // TABLEAU
    pdf.setFontSize(12);
    pdf.text("Détail des ventes",pageWidth/2,y,{align:'center'});
    y += 8;

    const cols = [50,15,25,30,40];
    const tableW = cols.reduce((a,b)=>a+b,0);
    const startTableX = (pageWidth - tableW)/2;
    const h = 7;

    pdf.setFillColor(245,158,11);
    pdf.setTextColor(255);
    pdf.rect(startTableX,y,tableW,h,'F');
    pdf.text("Produit",startTableX+2,y+5);
    pdf.text("Qté",startTableX+cols[0]+3,y+5);
    pdf.text("Prix",startTableX+cols[0]+cols[1]+3,y+5);
    pdf.text("Total",startTableX+cols[0]+cols[1]+cols[2]+3,y+5);
    pdf.text("Date",startTableX+cols[0]+cols[1]+cols[2]+cols[3]+3,y+5);

    y += h;
    pdf.setTextColor(0);

    <?php mysqli_data_seek($ventesListe,0); while($v=$ventesListe->fetch_assoc()): ?>
        if(y > pageHeight-20){ pdf.addPage(); y=20; }

        pdf.rect(startTableX,y,cols[0],h);
        pdf.rect(startTableX+cols[0],y,cols[1],h);
        pdf.rect(startTableX+cols[0]+cols[1],y,cols[2],h);
        pdf.rect(startTableX+cols[0]+cols[1]+cols[2],y,cols[3],h);
        pdf.rect(startTableX+cols[0]+cols[1]+cols[2]+cols[3],y,cols[4],h);

        pdf.text("<?= addslashes($v['produit']); ?>",startTableX+2,y+5);
        pdf.text("<?= $v['quantite']; ?>",startTableX+cols[0]+5,y+5);
        pdf.text("<?= number_format($v['prix'],0); ?>",startTableX+cols[0]+cols[1]+5,y+5);
        pdf.text("<?= number_format($v['total'],0); ?>",startTableX+cols[0]+cols[1]+cols[2]+5,y+5);
        pdf.text("<?= date('d/m/Y H:i',strtotime($v['date_vente'])); ?>",startTableX+cols[0]+cols[1]+cols[2]+cols[3]+2,y+5);

        y+=h;
    <?php endwhile; ?>

    pdf.save("rapport_<?= date('Ymd',strtotime($dateDebut)); ?>_<?= date('Ymd',strtotime($dateFin)); ?>.pdf");
});
</script>

</body>
</html>