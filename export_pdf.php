<?php
// export_pdf.php
require 'db.php';
require 'fpdf186/fpdf.php'; // 🟦 SESUAIKAN DENGAN FOLDER KAMU

// Ambil rentang tanggal
$start = $_GET['start'] ?? date('Y-m-d');
$end   = $_GET['end']   ?? $start;

// Sanitasi tanggal
if (!$start) $start = date('Y-m-d');
if (!$end)   $end   = $start;

$sql = "SELECT tanggal, waktu_absen, nim, nama, token_code
        FROM absensi
        WHERE tanggal BETWEEN ? AND ?
        ORDER BY tanggal, waktu_absen, nim";

$stmt = $conn->prepare($sql);
$stmt->bind_param("ss", $start, $end);
$stmt->execute();
$result = $stmt->get_result();

/* =============================
   MULAI GENERATE FILE PDF
   ============================= */
$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();

// Judul laporan
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 7, 'LAPORAN ABSENSI MAHASISWA', 0, 1, 'C');
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 6, 'Periode: ' . $start . ' s.d. ' . $end, 0, 1, 'C');
$pdf->Ln(4);

// Header tabel
$pdf->SetFont('Arial', 'B', 9);
$pdf->SetFillColor(37, 99, 235); // biru
$pdf->SetTextColor(255, 255, 255);

$pdf->Cell(10, 7, 'No', 1, 0, 'C', true);
$pdf->Cell(24, 7, 'Tanggal', 1, 0, 'C', true);
$pdf->Cell(24, 7, 'Waktu', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'NIM', 1, 0, 'C', true);
$pdf->Cell(60, 7, 'Nama', 1, 0, 'C', true);
$pdf->Cell(30, 7, 'Token', 1, 1, 'C', true);

// Isi tabel
$pdf->SetFont('Arial', '', 9);
$pdf->SetTextColor(0, 0, 0);
$no = 1;

while ($row = $result->fetch_assoc()) {
    $pdf->Cell(10, 6, $no++, 1, 0, 'C');
    $pdf->Cell(24, 6, $row['tanggal'], 1, 0, 'C');
    $pdf->Cell(24, 6, $row['waktu_absen'], 1, 0, 'C');
    $pdf->Cell(30, 6, $row['nim'], 1, 0, 'C');
    $pdf->Cell(60, 6, $row['nama'], 1, 0, 'L');
    $pdf->Cell(30, 6, $row['token_code'], 1, 1, 'C');
}

$stmt->close();
$conn->close();

// Download file PDF
$filename = "absensi_{$start}_sampai_{$end}.pdf";
$pdf->Output('I', $filename); // I = tampil di browser
exit;
