<?php
// export_token_pdf.php
session_start();
require 'db.php';

// SESUAIKAN PATH FPDF DENGAN PUNYAMU
require __DIR__ . '/fpdf186/fpdf.php';   // misal: fpdf/fpdf.php

if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit;
}

$current_username = $_SESSION['username'] ?? ($_SESSION['dosen_username'] ?? null);
if (empty($current_username)) {
    die("User tidak dikenali.");
}

// ambil semua token milik user ini
$stmt = $conn->prepare("
    SELECT token_code, kelas, description, valid_until, is_active, created_at
    FROM tokens
    WHERE created_by = ?
    ORDER BY id DESC
");
$stmt->bind_param("s", $current_username);
$stmt->execute();
$result = $stmt->get_result();

// ===================== BUAT PDF =====================
$pdf = new FPDF('L','mm','A4');   // Landscape
$pdf->AddPage();

// Judul
$pdf->SetFont('Arial','B',14);
$pdf->Cell(0,7,'Riwayat Token Absensi',0,1,'C');
$pdf->SetFont('Arial','',11);
$pdf->Cell(0,6,'Dosen: ' . $current_username,0,1,'C');
$pdf->Cell(0,6,'Tanggal cetak: ' . date('d-m-Y H:i:s'),0,1,'C');
$pdf->Ln(4);

// Header tabel
$pdf->SetFont('Arial','B',10);
$pdf->SetFillColor(230,230,230);

$w = [10, 30, 35, 60, 45, 20, 45]; // lebar kolom
$pdf->Cell($w[0],7,'No',1,0,'C',true);
$pdf->Cell($w[1],7,'Token',1,0,'C',true);
$pdf->Cell($w[2],7,'Kelas',1,0,'C',true);
$pdf->Cell($w[3],7,'Keterangan',1,0,'C',true);
$pdf->Cell($w[4],7,'Berlaku Sampai',1,0,'C',true);
$pdf->Cell($w[5],7,'Aktif?',1,0,'C',true);
$pdf->Cell($w[6],7,'Dibuat',1,1,'C',true);

// Isi tabel
$pdf->SetFont('Arial','',9);
$no = 1;
while ($row = $result->fetch_assoc()) {
    $exp = new DateTime($row['valid_until']);
    $now = new DateTime();
    $sts = ($row['is_active'] && $exp >= $now) ? 'Aktif' : 'Tidak';

    $pdf->Cell($w[0],6,$no++,1,0,'C');
    $pdf->Cell($w[1],6,$row['token_code'],1,0,'C');
    $pdf->Cell($w[2],6,$row['kelas'],1,0,'C');
    $pdf->Cell($w[3],6,substr($row['description'],0,30),1,0,'L');
    $pdf->Cell($w[4],6,$row['valid_until'],1,0,'C');
    $pdf->Cell($w[5],6,$sts,1,0,'C');
    $pdf->Cell($w[6],6,$row['created_at'],1,1,'C');
}

$stmt->close();
$conn->close();

$pdf->Output('I', 'riwayat_token_'.$current_username.'.pdf');
exit;
