<?php
// index.php
require 'db.php';

$alert = "";
$alert_type = "info";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nim   = trim($_POST['nim'] ?? '');
    $nama  = trim($_POST['nama'] ?? '');
    $token = trim($_POST['token'] ?? '');

    if ($nim === '' || $nama === '' || $token === '') {
        $alert = "Semua field wajib diisi.";
        $alert_type = "error";
    } else {
        // cek token aktif & belum kadaluarsa
        $sql = "SELECT * FROM tokens 
                WHERE token_code = ? 
                  AND is_active = 1 
                  AND valid_until >= NOW()
                LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $token);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result && $result->num_rows > 0) {
            // ➜ AMBIL DATA TOKEN TERMASUK KELAS
            $row_token   = $result->fetch_assoc();
            $kelas_token = $row_token['kelas'];   // kolom 'kelas' di tabel tokens

            $today = date('Y-m-d');

            // cek sudah absen hari ini atau belum
            $sql2 = "SELECT * FROM absensi 
                     WHERE nim = ? AND tanggal = ?";
            $stmt2 = $conn->prepare($sql2);
            $stmt2->bind_param("ss", $nim, $today);
            $stmt2->execute();
            $res2 = $stmt2->get_result();

            if ($res2 && $res2->num_rows > 0) {
                $alert = "Anda sudah melakukan absensi hari ini.";
                $alert_type = "warning";
            } else {
                // simpan absensi + kelas
                $sql3 = "INSERT INTO absensi (nim, nama, kelas, tanggal, token_code) 
                         VALUES (?, ?, ?, ?, ?)";
                $stmt3 = $conn->prepare($sql3);
                $stmt3->bind_param("sssss", $nim, $nama, $kelas_token, $today, $token);

                if ($stmt3->execute()) {
                    $alert = "Absensi berhasil direkam. Terima kasih.";
                    $alert_type = "success";
                } else {
                    $alert = "Terjadi kesalahan saat menyimpan data absensi.";
                    $alert_type = "error";
                }
                $stmt3->close();
            }

            $stmt2->close();
        } else {
            $alert = "Token tidak valid atau sudah kadaluarsa. Silakan cek kembali token dari pengajar.";
            $alert_type = "error";
        }

        $stmt->close();
    }
}

// ambil token aktif, tapi TIDAK ditampilkan ke user
$current_token = null;
$token_active  = false;
$token_exp_str = null;

$result = $conn->query("SELECT * FROM tokens WHERE is_active = 1 ORDER BY id DESC LIMIT 1");
if ($result && $result->num_rows > 0) {
    $row = $result->fetch_assoc();
    $now = new DateTime();
    $exp = new DateTime($row['valid_until']);

    if ($exp >= $now) {
        $current_token = $row;
        $token_active  = true;
        $token_exp_str = $row['valid_until'];
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Absensi Menggunakan Token</title>
    <link rel="stylesheet" href="style.css">
    <script>
        <?php if ($token_active && $token_exp_str): ?>
        var tokenExpireTime = "<?= $token_exp_str ?>";
        <?php else: ?>
        var tokenExpireTime = null;
        <?php endif; ?>
    </script>
    <script src="main.js" defer></script>
</head>
<body>
<div class="container">

    <!-- HEADER / HERO -->
    <div class="page-header">
        <div>
            <h2>Sistem Absensi Token</h2>
            <p class="subtitle">
                Masukkan NIM, Nama, dan Token absensi yang dibagikan oleh pengajar.
            </p>
        </div>
        <div class="status-chip <?= $token_active ? 'status-active' : 'status-inactive' ?>">
            <span class="dot"></span>
            <?= $token_active ? 'Sesi absensi sedang dibuka' : 'Belum ada sesi absensi' ?>
        </div>
    </div>

    <?php if (!empty($alert)): ?>
        <div class="alert alert-<?= htmlspecialchars($alert_type) ?>">
            <?= htmlspecialchars($alert) ?>
        </div>
    <?php endif; ?>

    <!-- FORM ABSENSI -->
    <div class="card">
        <h3 class="card-title">Form Absensi</h3>
        <form method="post" id="form-absen">
            <label for="nim">NIM</label>
            <input type="text" id="nim" name="nim" placeholder="Contoh: 22101140xxxx" required>

            <label for="nama">Nama Lengkap</label>
            <input type="text" id="nama" name="nama" placeholder="Tuliskan nama sesuai presensi" required>

            <label for="token">Token Absensi</label>
            <input type="text" id="token" name="token" maxlength="20" placeholder="Token dari pengajar" required>

            <button type="submit" class="btn btn-primary">
                Kirim Absensi
            </button>
        </form>
    </div>

    <!-- INFORMASI TOKEN (TANPA MENAMPILKAN KODE TOKEN) -->
    <div class="card info-card">
        <h3>Informasi Sesi Absensi</h3>
        <?php if ($token_active): ?>
            <p><strong>Status:</strong> Token aktif</p>
            <p><strong>Berlaku sampai:</strong> <?= htmlspecialchars($token_exp_str) ?></p>
            <p><strong>Sisa waktu:</strong> <span id="countdown">menghitung...</span></p>
            <?php if (!empty($current_token['kelas'])): ?>
                <p><strong>Kelas:</strong> <?= htmlspecialchars($current_token['kelas']) ?></p>
            <?php endif; ?>
            <?php if (!empty($current_token['description'])): ?>
                <p><strong>Keterangan pertemuan:</strong> <?= htmlspecialchars($current_token['description']) ?></p>
            <?php endif; ?>
            <p class="note-small">
                Token tidak ditampilkan di halaman ini. Silakan lihat token yang dibagikan di kelas / grup oleh pengajar.
            </p>
        <?php else: ?>
            <p>Saat ini belum ada token absensi yang aktif.</p>
            <p class="note-small">
                Tunggu pengajar membuka sesi absensi dan membagikan token.
            </p>
        <?php endif; ?>
    </div>

    <!-- LANGKAH-LANGKAH SINGKAT -->
    <div class="card steps-card">
        <h3>Cara Melakukan Absensi</h3>
        <ol class="steps-list">
            <li>Dapatkan token absensi dari pengajar (kelas / grup).</li>
            <li>Isi NIM dan nama lengkap sesuai data akademik.</li>
            <li>Masukkan token lalu klik <strong>Kirim Absensi</strong>.</li>
            <li>Pastikan muncul pesan bahwa absensi berhasil.</li>
        </ol>
    </div>

    <a href="admin.php" class="link-back">Login Admin (Generate Token)</a>
</div>
</body>
</html>
