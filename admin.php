<?php
// admin.php
session_start();
require 'db.php';

// cek apakah sudah login sebagai dosen/master
if (empty($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header("Location: login.php");
    exit;
}

// ambil info user login
$current_username   = $_SESSION['username']     ?? ($_SESSION['dosen_username'] ?? null);
$current_dosen_nama = $_SESSION['nama_lengkap'] ?? ($_SESSION['dosen_nama'] ?? null);
$current_role       = $_SESSION['role']         ?? 'dosen';   // 'master' atau 'dosen'

// ================== MANAGEMEN KELAS ==================

// ambil daftar kelas
$kelas_list = [];
$resKelas = $conn->query("SELECT id, nama_kelas FROM kelas ORDER BY nama_kelas ASC");
if ($resKelas) {
    while ($rowK = $resKelas->fetch_assoc()) {
        $kelas_list[] = $rowK;
    }
}

// tambah kelas baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi_kelas']) && $_POST['aksi_kelas'] === 'tambah') {
    $nama_kelas_baru = trim($_POST['nama_kelas_baru'] ?? '');
    if ($nama_kelas_baru !== '') {
        $stmtK = $conn->prepare("INSERT INTO kelas (nama_kelas) VALUES (?)");
        $stmtK->bind_param("s", $nama_kelas_baru);
        $stmtK->execute();
        $stmtK->close();
        header("Location: admin.php");
        exit;
    }
}

// hapus kelas
if (isset($_GET['hapus_kelas'])) {
    $id_hapus = (int) $_GET['hapus_kelas'];
    if ($id_hapus > 0) {
        $stmtH = $conn->prepare("DELETE FROM kelas WHERE id = ?");
        $stmtH->bind_param("i", $id_hapus);
        $stmtH->execute();
        $stmtH->close();
        header("Location: admin.php");
        exit;
    }
}

// ================== PROSES AKSI ADMIN ==================
$message = "";
$message_type = "info";

// generate token baru
if (isset($_POST['generate_token'])) {
    $durasi     = (int)($_POST['durasi'] ?? 10);
    if ($durasi <= 0) $durasi = 10;

    $deskripsi  = trim($_POST['deskripsi'] ?? '');
    $kelas_nama = trim($_POST['kelas'] ?? '');

    if ($kelas_nama === '') {
        $message = "Silakan pilih kelas terlebih dahulu.";
        $message_type = "error";
    } elseif (empty($current_username)) {
        $message = "User login tidak dikenali.";
        $message_type = "error";
    } else {

        // nonaktifkan token lama jika dicentang (hanya milik user ini)
        if (!empty($_POST['nonaktif_lama'])) {
            $stmtNon = $conn->prepare("UPDATE tokens SET is_active = 0 WHERE created_by = ?");
            $stmtNon->bind_param("s", $current_username);
            $stmtNon->execute();
            $stmtNon->close();
        }

        // buat token acak 6 karakter
        $token = strtoupper(substr(str_shuffle("ABCDEFGHJKLMNPQRSTUVWXYZ23456789"), 0, 6));

        // simpan token + nama dosen + username pembuat
        $sql = "INSERT INTO tokens (token_code, description, kelas, dosen, valid_until, is_active, created_by)
                VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL ? MINUTE), 1, ?)";
        $stmt = $conn->prepare($sql);
        // token, deskripsi, kelas, dosen, durasi(int), created_by
        $stmt->bind_param("ssssis", $token, $deskripsi, $kelas_nama, $current_dosen_nama, $durasi, $current_username);

        if ($stmt->execute()) {
            $message = "Token baru berhasil dibuat: " . $token;
            $message_type = "success";
        } else {
            $message = "Gagal membuat token.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

// nonaktifkan token aktif
if (isset($_POST['deactivate_token']) && !empty($current_username)) {
    $stmtNon2 = $conn->prepare("UPDATE tokens SET is_active = 0 WHERE created_by = ?");
    $stmtNon2->bind_param("s", $current_username);
    $stmtNon2->execute();
    $stmtNon2->close();

    $message = "Token aktif berhasil dinonaktifkan.";
    $message_type = "warning";
}

// ====== DATA UNTUK DITAMPILKAN ======

// token aktif: hanya milik user yang login
$current_token = null;
if (!empty($current_username)) {
    $sqlAktif = "SELECT * FROM tokens 
                 WHERE is_active = 1 AND created_by = ?
                 ORDER BY id DESC LIMIT 1";
    $stmtAktif = $conn->prepare($sqlAktif);
    $stmtAktif->bind_param("s", $current_username);
    $stmtAktif->execute();
    $resultAktif = $stmtAktif->get_result();
    if ($resultAktif && $resultAktif->num_rows > 0) {
        $current_token = $resultAktif->fetch_assoc();
    }
    $stmtAktif->close();
}

// statistik absensi hari ini **KHUSUS token yang dibuat oleh dosen ini**
$today = date('Y-m-d');
$total_hari_ini = 0;

if (!empty($current_username)) {
    $stmtStat = $conn->prepare("
        SELECT COUNT(*) AS jml
        FROM absensi a
        JOIN tokens t ON a.token_code = t.token_code
        WHERE a.tanggal = ?
          AND t.created_by = ?
    ");
    $stmtStat->bind_param("ss", $today, $current_username);
    $stmtStat->execute();
    $resStat = $stmtStat->get_result();
    if ($resStat && $row = $resStat->fetch_assoc()) {
        $total_hari_ini = (int)$row['jml'];
    }
    $stmtStat->close();
}

// daftar absensi hari ini (maks 20) **juga difilter token oleh dosen ini**
$absensi_hari_ini = [];
if (!empty($current_username)) {
    $stmtAbs = $conn->prepare("
        SELECT a.*
        FROM absensi a
        JOIN tokens t ON a.token_code = t.token_code
        WHERE a.tanggal = ?
          AND t.created_by = ?
        ORDER BY a.waktu_absen ASC
        LIMIT 20
    ");
    $stmtAbs->bind_param("ss", $today, $current_username);
    $stmtAbs->execute();
    $resAbs = $stmtAbs->get_result();
    if ($resAbs && $resAbs->num_rows > 0) {
        while ($r = $resAbs->fetch_assoc()) {
            $absensi_hari_ini[] = $r;
        }
    }
    $stmtAbs->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Admin - Token Absensi</title>
    <link rel="stylesheet" href="style.css">
    <script>
        <?php if ($current_token): ?>
        var adminTokenExpire = "<?= $current_token['valid_until']; ?>";
        <?php else: ?>
        var adminTokenExpire = null;
        <?php endif; ?>
    </script>
</head>
<body>
<div class="container">

    <!-- Logout Button -->
    <div style="text-align: right; margin-bottom: 10px;">
        <span class="note-small" style="margin-right:10px;">
            Login sebagai: <strong><?= htmlspecialchars($current_dosen_nama ?? $current_username) ?></strong>
        </span>
        <a href="logout.php" class="btn btn-danger" 
        style="padding:6px 12px; border-radius:8px; background:#dc2626; color:#fff; text-decoration:none;">
            Logout
        </a>
    </div>

    <h2>Admin - Token Absensi</h2>

    <?php if (!empty($message)): ?>
        <div class="alert alert-<?= htmlspecialchars($message_type) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <!-- GRID INFO ATAS: TOKEN & STATISTIK -->
    <div class="admin-grid">
        <!-- KARTU TOKEN AKTIF -->
        <div class="card">
            <h3>Token Aktif</h3>
            <?php if ($current_token): ?>
                <?php
                    $now = new DateTime();
                    $exp = new DateTime($current_token['valid_until']);
                    $status_token = ($exp >= $now) ? "Masih Berlaku" : "Kadaluarsa";
                    $status_class = ($exp >= $now) ? "badge-success" : "badge-danger";
                ?>
                <p>
                    <strong>Token:</strong>
                    <span class="token-show big-token" id="aktif-token">
                        <?= htmlspecialchars($current_token['token_code']) ?>
                    </span>
                    <button type="button" class="btn btn-small" id="btn-copy-token">
                        Copy
                    </button>
                </p>
                <?php if (!empty($current_token['dosen'])): ?>
                    <p><strong>Dosen:</strong> <?= htmlspecialchars($current_token['dosen']) ?></p>
                <?php endif; ?>
                <?php if (!empty($current_token['kelas'])): ?>
                    <p><strong>Kelas:</strong> <?= htmlspecialchars($current_token['kelas']) ?></p>
                <?php endif; ?>
                <?php if (!empty($current_token['description'])): ?>
                    <p><strong>Keterangan:</strong> <?= htmlspecialchars($current_token['description']) ?></p>
                <?php endif; ?>
                <p><strong>Berlaku sampai:</strong> <?= htmlspecialchars($current_token['valid_until']) ?></p>
                <p><strong>Status:</strong> <span class="badge <?= $status_class ?>" id="badge-status"><?= $status_token ?></span></p>
                <p><strong>Sisa waktu:</strong> <span id="admin-countdown">menghitung...</span></p>

                <form method="post" style="margin-top:10px;">
                    <button type="submit" name="deactivate_token" class="btn btn-danger btn-full">
                        Nonaktifkan Token Sekarang
                    </button>
                </form>
            <?php else: ?>
                <p>Tidak ada token aktif.</p>
            <?php endif; ?>
        </div>

        <!-- KARTU STATISTIK ABSENSI HARI INI -->
        <div class="card">
            <h3>Statistik Absensi Hari Ini</h3>
            <p><strong>Tanggal:</strong> <?= htmlspecialchars($today) ?></p>
            <p><strong>Total Hadir (token yang Anda buat):</strong> 
                <span class="big-number"><?= $total_hari_ini; ?></span> orang
            </p>
            <p style="font-size:0.85rem;color:#6b7280;">
                Hanya menghitung absensi yang menggunakan token yang dibuat oleh akun Anda.
            </p>
        </div>
    </div>

    <!-- FORM BUAT TOKEN BARU -->
    <div class="card">
        <h3>Buat Token Baru</h3>
        <form method="post" class="form-inline">
            <div class="form-group-inline">
                <label for="kelas">Kelas</label>
                <select id="kelas" name="kelas" required>
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= htmlspecialchars($k['nama_kelas']); ?>">
                            <?= htmlspecialchars($k['nama_kelas']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group-inline">
                <label for="durasi">Durasi Token (menit)</label>
                <input type="number" id="durasi" name="durasi" min="1" value="10">
            </div>
            <div class="form-group-inline">
                <label for="deskripsi">Keterangan / Nama Pertemuan (opsional)</label>
                <input type="text" id="deskripsi" name="deskripsi" placeholder="Contoh: PWEB - Pertemuan 3">
            </div>
            <div class="form-group-inline checkbox-inline">
                <label>
                    <input type="checkbox" name="nonaktif_lama" checked>
                    Nonaktifkan token lama milik saya secara otomatis
                </label>
            </div>
            <button type="submit" name="generate_token" class="btn btn-primary btn-full">
                Generate Token Baru
            </button>
        </form>
    </div>

    <!-- MANAJEMEN KELAS -->
    <div class="card">
        <h3>Manajemen Kelas</h3>
        <form method="post" class="form-inline" style="margin-bottom:10px;">
            <input type="hidden" name="aksi_kelas" value="tambah">
            <label for="nama_kelas_baru">Tambah Kelas Baru</label>
            <input type="text" id="nama_kelas_baru" name="nama_kelas_baru" placeholder="Contoh: 07TPLP021">
            <button type="submit" class="btn btn-primary btn-full" style="margin-top:6px;">Simpan Kelas</button>
        </form>

        <?php if (count($kelas_list) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Nama Kelas</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($kelas_list as $k): ?>
                    <tr>
                        <td><?= htmlspecialchars($k['nama_kelas']); ?></td>
                        <td>
                            <a href="admin.php?hapus_kelas=<?= $k['id']; ?>" 
                               onclick="return confirm('Yakin ingin menghapus kelas ini?');">
                                Hapus
                            </a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada data kelas.</p>
        <?php endif; ?>
        <p class="note-small">Penghapusan kelas tidak menghapus data absensi atau token yang sudah ada.</p>
    </div>

            <!-- RIWAYAT TOKEN (HANYA MILIK USER INI) -->
    <div class="card">
        <h3>Riwayat Token Terakhir</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>Token</th>
                    <th>Kelas</th>
                    <th>Keterangan</th>
                    <th>Berlaku Sampai</th>
                    <th>Aktif?</th>
                    <th>Dibuat</th>
                </tr>
            </thead>
            <tbody>
            <?php
            // HANYA AMBIL TOKEN YANG DIBUAT OLEH USER YANG SEDANG LOGIN
            if (!empty($current_username)) {
                $stmtHist = $conn->prepare("
                    SELECT token_code, kelas, description, valid_until, is_active, created_at
                    FROM tokens
                    WHERE created_by = ?
                    ORDER BY id DESC
                    LIMIT 100
                ");
                $stmtHist->bind_param("s", $current_username);
                $stmtHist->execute();
                $res = $stmtHist->get_result();
            } else {
                $res = false;
            }

            if ($res && $res->num_rows > 0):
                while ($row = $res->fetch_assoc()):
                    $exp = new DateTime($row['valid_until']);
                    $now = new DateTime();
                    $sts = ($row['is_active'] && $exp >= $now) ? 'Aktif' : 'Tidak';
            ?>
                <tr>
                    <td><?= htmlspecialchars($row['token_code']) ?></td>
                    <td><?= htmlspecialchars($row['kelas'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['description'] ?? '') ?></td>
                    <td><?= htmlspecialchars($row['valid_until']) ?></td>
                    <td><?= $sts ?></td>
                    <td><?= htmlspecialchars($row['created_at']) ?></td>
                </tr>
            <?php
                endwhile;
            else:
            ?>
                <tr><td colspan="6">Belum ada data token yang Anda buat.</td></tr>
            <?php
            endif;
            if (isset($stmtHist)) $stmtHist->close();
            ?>
            </tbody>
        </table>

        <!-- TOMBOL EXPORT RIWAYAT TOKEN -->
        <div style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
            <form method="post" action="export_token_excel.php">
                <button type="submit" class="btn btn-primary">Export Excel</button>
            </form>
            <form method="post" action="export_token_pdf.php">
                <button type="submit" class="btn btn-danger">Export PDF</button>
            </form>
        </div>
        <p class="note-small" style="margin-top:6px;">
            Export hanya berisi token yang dibuat oleh akun Anda.
        </p>
    </div>



    <!-- EXPORT LAPORAN ABSENSI (MASIH GLOBAL; BISA KAMU FILTER NANTI) -->
    <div class="card">
        <h3>Export Laporan Absensi</h3>
        <form method="get" class="form-inline">
            <div class="form-group-inline">
                <label for="start">Dari Tanggal</label>
                <input type="date" id="start" name="start"
                       value="<?= date('Y-m-d'); ?>">
            </div>
            <div class="form-group-inline">
                <label for="end">Sampai Tanggal</label>
                <input type="date" id="end" name="end"
                       value="<?= date('Y-m-d'); ?>">
            </div>

            <div class="form-group-inline" style="margin-top:10px; display:flex; gap:8px; flex-wrap:wrap;">
                <button type="submit" formaction="export_excel.php"
                        class="btn btn-primary" style="width:auto;">
                    Export Excel
                </button>
                <button type="submit" formaction="export_pdf.php"
                        class="btn btn-danger" style="width:auto;">
                    Export PDF
                </button>
            </div>
        </form>
        <p class="note-small" style="margin-top:8px;">
            Jika tanggal awal dan akhir sama, laporan hanya untuk tanggal tersebut.
        </p>
    </div>

    <!-- ABSENSI HARI INI (HANYA TOKEN YANG ANDA BUAT) -->
    <div class="card">
        <h3>Daftar Absensi Hari Ini (maks 20 data pertama)</h3>
        <p class="note-small">
            Data di bawah hanya menampilkan mahasiswa yang hadir menggunakan token yang Anda buat hari ini.
        </p>
        <?php if (count($absensi_hari_ini) > 0): ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>NIM</th>
                        <th>Nama</th>
                        <th>Kelas</th>
                        <th>Token</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($absensi_hari_ini as $a): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['waktu_absen']) ?></td>
                        <td><?= htmlspecialchars($a['nim']) ?></td>
                        <td><?= htmlspecialchars($a['nama']) ?></td>
                        <td><?= htmlspecialchars($a['kelas'] ?? '') ?></td>
                        <td><?= htmlspecialchars($a['token_code']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p>Belum ada absensi hari ini untuk token yang Anda buat.</p>
        <?php endif; ?>
    </div>

    <a href="index.php" class="link-back">← Kembali ke halaman absensi</a>
</div>

<script>
// countdown di halaman admin
if (adminTokenExpire) {
    const countdownEl = document.getElementById("admin-countdown");
    const badgeStatus = document.getElementById("badge-status");
    const expireDate = new Date(adminTokenExpire.replace(" ", "T"));

    function updateAdminCountdown() {
        const now = new Date();
        const diff = expireDate - now;

        if (diff <= 0) {
            if (countdownEl) countdownEl.textContent = "Token sudah kadaluarsa.";
            if (badgeStatus) {
                badgeStatus.textContent = "Kadaluarsa";
                badgeStatus.classList.remove("badge-success");
                badgeStatus.classList.add("badge-danger");
            }
            return;
        }

        const minutes = Math.floor(diff / 1000 / 60);
        const seconds = Math.floor((diff / 1000) % 60);
        if (countdownEl) {
            countdownEl.textContent =
                minutes + " menit " + (seconds < 10 ? "0" : "") + seconds + " detik";
        }
        setTimeout(updateAdminCountdown, 1000);
    }

    updateAdminCountdown();
}

// tombol copy token
const btnCopy = document.getElementById("btn-copy-token");
const spanToken = document.getElementById("aktif-token");

if (btnCopy && spanToken) {
    btnCopy.addEventListener("click", function () {
        const text = spanToken.textContent.trim();
        navigator.clipboard.writeText(text).then(function () {
            btnCopy.textContent = "Tersalin ✓";
            setTimeout(() => btnCopy.textContent = "Copy", 1500);
        }).catch(function () {
            alert("Gagal menyalin token.");
        });
    });
}
</script>
</body>
</html>
