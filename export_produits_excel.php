<?php
require('fpdf/fpdf.php');
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

$host = "localhost";
$user = "root";
$pass = "";
$dbname = "boulangerie_db";
$conn = new mysqli($host, $user, $pass, $dbname);

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();
$sheet->setTitle('Produits');

// Titres des colonnes
$sheet->setCellValue('A1', 'Nom');
$sheet->setCellValue('B1', 'Quantite');
$sheet->setCellValue('C1', 'Date production');
$sheet->setCellValue('D1', 'Responsable');

$result = $conn->query("SELECT nom, quantite, date_production, responsable FROM produits");
$rowNum = 2;
while($row = $result->fetch_assoc()) {
    $sheet->setCellValue('A'.$rowNum, $row['nom']);
    $sheet->setCellValue('B'.$rowNum, $row['quantite']);
    $sheet->setCellValue('C'.$rowNum, $row['date_production']);
    $sheet->setCellValue('D'.$rowNum, $row['responsable']);
    $rowNum++;
}

$writer = new Xlsx($spreadsheet);
$filename = "Produits_" . date('Ymd_His') . ".xlsx";

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header("Content-Disposition: attachment; filename=\"$filename\"");
$writer->save("php://output");
exit;
?>
