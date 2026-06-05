<?php
// Connexion DB
$conn = new mysqli("localhost", "root", "", "boulangerie");
if ($conn->connect_error) {
    die("Erreur connexion");
}

// Récupération paramètres
$param = $conn->query("SELECT logo, nom_entreprise FROM parametres WHERE id = 1")
              ->fetch_assoc();

$nomEntreprise = !empty($param['nom_entreprise']) 
    ? $param['nom_entreprise'] 
    : 'Boulangerie';

$logoSite = !empty($param['logo']) 
    ? 'uploads/'.$param['logo'] 
    : 'assets/logo-default.png';
?>