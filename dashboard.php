<?php
session_start();
require_once 'verifier_permission.php';
require_once 'config_site.php';

if (!isset($_SESSION['utilisateur_id'])) {
    header("Location: index.php");
    exit();
}

$conn = new mysqli("localhost","root","","boulangerie");
if ($conn->connect_error) die("Erreur : ".$conn->connect_error);
$titreDefile = $conn->query("SELECT titre_accueil FROM parametres WHERE id=1")->fetch_assoc()['titre_accueil'] ?? "Bienvenue chez Diallo Store";
// Logo + nom entreprise
$paramData = $conn->query("SELECT * FROM parametres WHERE id=1")->fetch_assoc();

$siteLogo = $paramData['logo'] ? "uploads/".$paramData['logo'] : "assets/2.jpg";
$nomEntreprise = $paramData['nom_entreprise'] ?? "Diallo Store";

// Récupération des slides dynamiques
$slides = [];
for($i=1; $i<=6; $i++){
    if(!empty($paramData['slider'.$i])){
        $slides[] = "uploads/".$paramData['slider'.$i];
    } else {
        $slides[] = "assets/b$i.jpg"; // image par défaut si non définie
    }
}

// utilisateur
$id = $_SESSION['utilisateur_id'];
$type = $_SESSION['type_compte'] ?? 'utilisateur';

if($type == 'administrateur'){

    $stmt = $conn->prepare("
        SELECT nom, role, photo
        FROM administrateur
        WHERE id=?
    ");

}else{

    $stmt = $conn->prepare("
        SELECT nom, role, photo
        FROM utilisateurs
        WHERE id=?
    ");

}

$stmt->bind_param("i",$id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();

$userPhoto = !empty($user['photo'])
    ? "uploads/".$user['photo']
    : "assets/logo.png";
$conn->close();
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard - <?= $nomEntreprise ?></title>

<script src="https://cdn.tailwindcss.com"></script>

<style>

/* animation texte */
@keyframes defilement {
0% { transform: translateX(100%); }
100% { transform: translateX(-100%); }
}

.titre-defile {
white-space: nowrap;
animation: defilement 20s linear infinite;
}

/* slider */
/* slider plein écran */
.slider{
position:relative;
width:100%;
height:calc(90vh - 80px); /* prend toute la hauteur sauf header */
overflow:hidden;
border-radius:12px;
}

.slide{
position:absolute;
top:0;
left:0;
width:100%;
height:100%;
opacity:0;
transition:opacity 1s ease-in-out;
}

.slide img{
width:100%;
height:100%;
object-fit:cover;
}

.slide.active{
opacity:1;
}

/* slider responsive */
.slider{
position:relative;
width:100%;
height:40vh;
overflow:hidden;
border-radius:12px;
}

@media (min-width:640px){
.slider{
height:50vh;
}
}

@media (min-width:768px){
.slider{
height:65vh;
}
}

@media (min-width:1024px){
.slider{
height:75vh;
}
}

@media (min-width:1280px){
.slider{
height:85vh;
}
}

</style>

</head>

<body class="bg-gray-100">

<div class="flex flex-col md:flex-row min-h-screen">

<?php include 'sidebar.php'; ?>

<!-- HEADER MOBILE -->
<div class="md:hidden flex items-center justify-between mb-4">
    <button onclick="toggleSidebar()" class="text-2xl bg-white p-2 rounded shadow">
        ☰
    </button>

    <span class="font-bold text-gray-700"><?= htmlspecialchars($nomEntreprise) ?></span>
</div>

<main class="flex-1 p-3 sm:p-4 md:p-6 lg:p-8 overflow-x-hidden">

<!-- TITRE DÉFILANT -->
<div class="bg-white p-4 rounded shadow mb-6 overflow-hidden">

<h1 class="text-xl sm:text-3xl md:text-5xl lg:text-6xl xl:text-7xl font-extrabold text-amber-700 titre-defile text-center">
    <?= htmlspecialchars($titreDefile) ?>
</h1>

</div>


<!-- SLIDER -->
<!-- SLIDER PLEIN ÉCRAN -->
<div class="slider shadow-xl relative">

<?php foreach($slides as $idx => $slideImg): ?>
    <div class="slide <?= $idx === 0 ? 'active' : '' ?>">
        <img src="<?= $slideImg ?>" alt="Slide <?= $idx+1 ?>">
    </div>
<?php endforeach; ?>

<!-- Flèche gauche -->
<button onclick="prevSlide()" 
class="absolute top-1/2 left-2 md:left-4 transform -translate-y-1/2 bg-black/50 text-white px-3 py-2 md:px-4 rounded-full hover:bg-black z-10">
&#10094;
</button>

<!-- Flèche droite -->
<button onclick="nextSlide()" 
class="absolute top-1/2 right-2 md:right-4 transform -translate-y-1/2 bg-black/50 text-white px-3 py-2 md:px-4 rounded-full hover:bg-black z-10">
&#10095;
</button>

</div>

</main>
</div>


<script>

let slides = document.querySelectorAll(".slide");
let index = 0;

// Fonction afficher slide
function showSlide(i){
    slides.forEach(slide => slide.classList.remove("active"));
    slides[i].classList.add("active");
}

// Slide suivant
function nextSlide(){
    index++;
    if(index >= slides.length){
        index = 0;
    }
    showSlide(index);
}

// Slide précédent
function prevSlide(){
    index--;
    if(index < 0){
        index = slides.length - 1;
    }
    showSlide(index);
}

// Auto slide
setInterval(() => {
    nextSlide();
}, 4000);


function toggleSidebar(){
    const sidebar = document.getElementById("sidebar");
    const overlay = document.getElementById("overlay");

    sidebar.classList.toggle("-translate-x-full");
    overlay.classList.toggle("hidden");
}


</script>

</body>
</html>