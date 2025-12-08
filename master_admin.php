<?php
session_start();
require 'db.php';

// hanya master admin yang boleh masuk
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'master') {
    header("Location: login.php");
    exit;
}

$message = "";
$message_type = "info";

/* ==========================================================
   1. PROSES: Tambah User
========================================================== */
if (isset($_POST['add_user'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    $nama     = trim($_POST['nama']);
    $role     = trim($_POST['role']);
    $kelas    = ($role === 'dosen') ? trim($_POST['kelas']) : NULL;

    if ($username !== '' && $password !== '' && $nama !== '') {
        $stmt = $conn->prepare("
            INSERT INTO dosen_users (username, password, nama_lengkap, role, kelas)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssss", $username, $password, $nama, $role, $kelas);

        if ($stmt->execute()) {
            $message = "User baru berhasil ditambahkan.";
            $message_type = "success";
        } else {
            $message = "Gagal menambahkan user. Mungkin username sudah digunakan.";
            $message_type = "error";
        }
        $stmt->close();
    }
}

/* ==========================================================
   2. PROSES: Hapus User
========================================================== */
if (isset($_GET['hapus_user'])) {
    $id = (int)$_GET['hapus_user'];

    // Tidak boleh hapus dirinya sendiri
    if ($id != $_SESSION['id']) {
        $conn->query("DELETE FROM dosen_users WHERE id = $id");
        $message = "User berhasil dihapus.";
        $message_type = "warning";
    }
}

/* ==========================================================
   3. PROSES: Tambah Kelas
========================================================== */
if (isset($_POST['add_kelas'])) {
    $nama_kelas = trim($_POST['nama_kelas']);

    if ($nama_kelas !== '') {
        $stmt = $conn->prepare("INSERT INTO kelas (nama_kelas) VALUES (?)");
        $stmt->bind_param("s", $nama_kelas);
        $stmt->execute();
        $stmt->close();
        $message = "Kelas baru berhasil ditambahkan.";
        $message_type = "success";
    }
}

/* ==========================================================
   4. PROSES: Hapus Kelas
========================================================== */
if (isset($_GET['hapus_kelas'])) {
    $id = (int)$_GET['hapus_kelas'];
    $stmt = $conn->prepare("DELETE FROM kelas WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->close();
    $message = "Kelas berhasil dihapus.";
    $message_type = "warning";
}

/* ==========================================================
   AMBIL DATA UNTUK DITAMPILKAN
========================================================== */

// untuk statistik / dashboard
$totalUser   = $conn->query("SELECT COUNT(*) AS jml FROM dosen_users")->fetch_assoc()['jml'];
$totalKelas  = $conn->query("SELECT COUNT(*) AS jml FROM kelas")->fetch_assoc()['jml'];
$totalAbsensi= $conn->query("SELECT COUNT(*) AS jml FROM absensi")->fetch_assoc()['jml'];
$totalToken  = $conn->query("SELECT COUNT(*) AS jml FROM tokens")->fetch_assoc()['jml'];

// untuk form tambah user
$kelas_for_user   = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");

// untuk tabel manajemen kelas
$kelas_for_table  = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");

// ------- FILTER UNTUK HISTORY ABSENSI -------
$filter_kelas = isset($_GET['filter_kelas']) ? trim($_GET['filter_kelas']) : '';
$filter_dosen = isset($_GET['filter_dosen']) ? (int)$_GET['filter_dosen'] : 0;

// bangun query history absensi secara dinamis
$sqlAbsensi  = "SELECT a.* FROM absensi a";
$where       = " WHERE 1=1 ";

// jika filter per dosen diisi, join dengan dosen_users berdasarkan kelas yang diampu
if ($filter_dosen > 0) {
    $sqlAbsensi .= " 
        JOIN dosen_users d 
          ON a.kelas = d.kelas";
    $where .= " AND d.id = " . $filter_dosen;
}

// filter per kelas (kalau dipilih)
if ($filter_kelas !== '') {
    $kelasSafe = $conn->real_escape_string($filter_kelas);
    $where    .= " AND a.kelas = '" . $kelasSafe . "'";
}

$sqlAbsensi .= $where . " 
               ORDER BY a.tanggal DESC, a.waktu_absen DESC";

$absensi = $conn->query($sqlAbsensi);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Master Admin</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <div style="text-align:right">
        <a href="logout.php" class="btn btn-danger">Logout</a>
    </div>

    <h2>Master Admin Panel</h2>

    <?php if ($message): ?>
        <div class="alert alert-<?= $message_type ?>"><?= $message ?></div>
    <?php endif; ?>

    <!-- ===================== DASHBOARD ===================== -->
    <div class="admin-grid">
        <div class="card">
            <h3>Total User Dosen</h3>
            <p class="big-number"><?= $totalUser ?></p>
        </div>
        <div class="card">
            <h3>Total Kelas</h3>
            <p class="big-number"><?= $totalKelas ?></p>
        </div>
        <div class="card">
            <h3>Total Absensi</h3>
            <p class="big-number"><?= $totalAbsensi ?></p>
        </div>
        <div class="card">
            <h3>Total Token Dibuat</h3>
            <p class="big-number"><?= $totalToken ?></p>
        </div>
    </div>

    <!-- ===================== FORM TAMBAH USER ===================== -->
    <div class="card">
        <h3>Tambah User Dosen</h3>

        <form method="post">
            <label>Username</label>
            <input type="text" name="username" required>

            <label>Password</label>
            <input type="text" name="password" required>

            <label>Nama Lengkap</label>
            <input type="text" name="nama" required>

            <label>Role</label>
            <select name="role" id="roleSelect" required>
                <option value="dosen">Dosen</option>
                <option value="master">Master Admin</option>
            </select>

            <div id="kelasInput">
                <label>Kelas</label>
                <select name="kelas">
                    <option value="">-- Pilih Kelas --</option>
                    <?php while ($k = $kelas_for_user->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($k['nama_kelas']) ?>">
                            <?= htmlspecialchars($k['nama_kelas']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <button type="submit" name="add_user" class="btn btn-primary btn-full">
                Tambah User
            </button>
        </form>
    </div>

    <!-- ===================== DAFTAR USER ===================== -->
    <div class="card">
        <h3>Daftar User Dosen</h3>
        <table class="table">
            <thead>
            <tr>
                <th>Username</th>
                <th>Nama</th>
                <th>Role</th>
                <th>Kelas</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php
            $users = $conn->query("SELECT * FROM dosen_users ORDER BY role DESC");
            while ($u = $users->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($u['username']) ?></td>
                    <td><?= htmlspecialchars($u['nama_lengkap']) ?></td>
                    <td><?= htmlspecialchars($u['role']) ?></td>
                    <td><?= htmlspecialchars($u['kelas']) ?></td>
                    <td>
                        <a href="edit_user.php?id=<?= $u['id'] ?>" class="btn btn-small">Edit</a>

                        <?php if ($u['username'] !== 'master'): ?>
                            <a href="master_admin.php?hapus_user=<?= $u['id'] ?>"
                               onclick="return confirm('Hapus user ini?')"
                               class="btn btn-danger btn-small">Hapus</a>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- ===================== MANAJEMEN KELAS ===================== -->
    <div class="card">
        <h3>Manajemen Kelas</h3>

        <form method="post" style="margin-bottom:10px;">
            <label>Tambah Kelas Baru</label>
            <input type="text" name="nama_kelas" required>
            <button type="submit" name="add_kelas" class="btn btn-primary btn-full">
                Tambah Kelas
            </button>
        </form>

        <table class="table">
            <thead>
            <tr>
                <th>Nama Kelas</th>
                <th>Aksi</th>
            </tr>
            </thead>
            <tbody>
            <?php while ($k = $kelas_for_table->fetch_assoc()): ?>
                <tr>
                    <td><?= htmlspecialchars($k['nama_kelas']) ?></td>
                    <td>
                        <a href="master_admin.php?hapus_kelas=<?= $k['id'] ?>"
                           onclick="return confirm('Yakin ingin menghapus kelas?')"
                           class="btn btn-danger btn-small">Hapus</a>
                    </td>
                </tr>
            <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <!-- ===================== DATA ABSENSI ===================== -->
    <div class="card">
        <h3>History Absensi Mahasiswa</h3>

        <!-- FORM FILTER PER KELAS / PER DOSEN -->
        <form method="get" style="margin-bottom:10px;">
            <div style="display:flex; gap:10px; flex-wrap:wrap; align-items:flex-end;">

                <!-- Filter Kelas -->
                <div style="flex:1; min-width:200px;">
                    <label>Filter Kelas</label>
                    <select name="filter_kelas" class="form-control">
                        <option value="">Semua Kelas</option>
                        <?php
                        $kelasOpt = $conn->query("SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
                        while ($rowK = $kelasOpt->fetch_assoc()):
                            $nk = $rowK['nama_kelas'];
                            $selected = ($filter_kelas === $nk) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($nk) ?>" <?= $selected ?>>
                                <?= htmlspecialchars($nk) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Filter Dosen -->
                <div style="flex:1; min-width:200px;">
                    <label>Filter Dosen (kelas yang diampu)</label>
                    <select name="filter_dosen" class="form-control">
                        <option value="">Semua Dosen</option>
                        <?php
                        $dosenOpt = $conn->query("
                            SELECT id, nama_lengkap 
                            FROM dosen_users 
                            WHERE role='dosen' 
                            ORDER BY nama_lengkap ASC
                        ");
                        while ($rowD = $dosenOpt->fetch_assoc()):
                            $selected = ($filter_dosen == $rowD['id']) ? 'selected' : '';
                            ?>
                            <option value="<?= $rowD['id'] ?>" <?= $selected ?>>
                                <?= htmlspecialchars($rowD['nama_lengkap']) ?>
                            </option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <!-- Tombol -->
                <div style="min-width:120px;">
                    <button type="submit" class="btn btn-primary btn-full" style="margin-bottom:5px;">
                        Tampilkan
                    </button>
                    <a href="master_admin.php" class="btn btn-secondary btn-full">
                        Reset
                    </a>
                </div>
            </div>
        </form>

        <table class="table">
            <thead>
            <tr>
                <th>Tanggal</th>
                <th>Waktu</th>
                <th>NIM</th>
                <th>Nama</th>
                <th>Kelas</th>
                <th>Token</th>
            </tr>
            </thead>
            <tbody>
            <?php if ($absensi && $absensi->num_rows > 0): ?>
                <?php while ($a = $absensi->fetch_assoc()): ?>
                    <tr>
                        <td><?= htmlspecialchars($a['tanggal']) ?></td>
                        <td><?= htmlspecialchars($a['waktu_absen']) ?></td>
                        <td><?= htmlspecialchars($a['nim']) ?></td>
                        <td><?= htmlspecialchars($a['nama']) ?></td>
                        <td><?= htmlspecialchars($a['kelas']) ?></td>
                        <td><?= htmlspecialchars($a['token_code']) ?></td>
                    </tr>
                <?php endwhile; ?>
            <?php else: ?>
                <tr>
                    <td colspan="6" style="text-align:center;">Belum ada data absensi.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</div>

<script>
document.getElementById("roleSelect").addEventListener("change", function() {
    const kelasInput = document.getElementById("kelasInput");
    kelasInput.style.display = this.value === "dosen" ? "block" : "none";
});
</script>

</body>
</html>
