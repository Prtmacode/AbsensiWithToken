<?php
// export_excel.php
require 'db.php';

// ambil rentang tanggal dari GET
$start = $_GET['start'] ?? date('Y-m-d');
$end   = $_GET['end']   ?? $start;

// amankan format tanggal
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

// set header agar browser mendownload sebagai Excel
$filename = "absensi_{$start}_sampai_{$end}.xls";
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// output tabel HTML (Excel bisa baca)
echo "<table border='1'>";
echo "<tr>
        <th>No</th>
        <th>Tanggal</th>
        <th>Waktu Absen</th>
        <th>NIM</th>
        <th>Nama</th>
        <th>Token</th>
      </tr>";

$no = 1;
while ($row = $result->fetch_assoc()) {
    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . htmlspecialchars($row['tanggal']) . "</td>";
    echo "<td>" . htmlspecialchars($row['waktu_absen']) . "</td>";
    echo "<td>" . htmlspecialchars($row['nim']) . "</td>";
    echo "<td>" . htmlspecialchars($row['nama']) . "</td>";
    echo "<td>" . htmlspecialchars($row['token_code']) . "</td>";
    echo "</tr>";
}

echo "</table>";

$stmt->close();
$conn->close();
exit;
