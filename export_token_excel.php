<?php
// export_token_excel.php
session_start();
require 'db.php';

// pastikan hanya admin/dosen login yang bisa akses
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

$filename = "riwayat_token_" . preg_replace('/[^a-zA-Z0-9_]/', '_', $current_username) . "_" . date("Ymd_His") . ".xls";

// header untuk download Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=\"$filename\"");
header("Pragma: no-cache");
header("Expires: 0");

// output sebagai tabel HTML sederhana
echo "<table border='1'>";
echo "<tr>
        <th>No</th>
        <th>Token</th>
        <th>Kelas</th>
        <th>Keterangan</th>
        <th>Berlaku Sampai</th>
        <th>Aktif?</th>
        <th>Dibuat</th>
      </tr>";

$no = 1;
while ($row = $result->fetch_assoc()) {
    $exp = new DateTime($row['valid_until']);
    $now = new DateTime();
    $sts = ($row['is_active'] && $exp >= $now) ? 'Aktif' : 'Tidak';

    echo "<tr>";
    echo "<td>" . $no++ . "</td>";
    echo "<td>" . htmlspecialchars($row['token_code']) . "</td>";
    echo "<td>" . htmlspecialchars($row['kelas']) . "</td>";
    echo "<td>" . htmlspecialchars($row['description']) . "</td>";
    echo "<td>" . htmlspecialchars($row['valid_until']) . "</td>";
    echo "<td>" . $sts . "</td>";
    echo "<td>" . htmlspecialchars($row['created_at']) . "</td>";
    echo "</tr>";
}
echo "</table>";

$stmt->close();
$conn->close();
exit;
