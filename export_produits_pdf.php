<?php
require('fpdf/fpdf.php');
$host = "localhost";
$user = "root";
$pass = "";
$dbname = "boulangerie";
$conn = new mysqli($host, $user, $pass, $dbname);

class PDF extends FPDF {
    function Header() {
        $this->SetFont('Arial','B',16);
        $this->Cell(0,10,'Liste des produits',0,1,'C');
        $this->Ln(5);
    }

    function Footer() {
        $this->SetY(-15);
        $this->SetFont('Arial','I',8);
        $this->Cell(0,10,'Page '.$this->PageNo(),0,0,'C');
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial','B',12);
$pdf->Cell(40,10,'Nom',1);
$pdf->Cell(30,10,'Quantite',1);
$pdf->Cell(60,10,'Date production',1);
$pdf->Cell(50,10,'Responsable',1);
$pdf->Ln();

$result = $conn->query("SELECT nom, quantite, date_production, responsable FROM produits");
$pdf->SetFont('Arial','',11);

while($row = $result->fetch_assoc()) {
    $pdf->Cell(40,10,$row['nom'],1);
    $pdf->Cell(30,10,$row['quantite'],1);
    $pdf->Cell(60,10,$row['date_production'],1);
    $pdf->Cell(50,10,$row['responsable'],1);
    $pdf->Ln();
}

$pdf->Output();
?>
<!DOCTYPE html>
<html>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title></title>
</head>
<body>

</body>
</html>