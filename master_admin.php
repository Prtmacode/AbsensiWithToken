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
    $nama = trim($_POST['nama']);
    $role = trim($_POST['role']);
    $kelas = ($role === 'dosen') ? trim($_POST['kelas']) : NULL;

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
$users = $conn->query("SELECT * FROM dosen_users ORDER BY role DESC");
$kelas = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
$absensi = $conn->query("SELECT * FROM absensi ORDER BY tanggal DESC, waktu_absen DESC");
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
            <p class="big-number">
                <?= $conn->query("SELECT COUNT(*) AS jml FROM dosen_users")->fetch_assoc()['jml'] ?>
            </p>
        </div>
        <div class="card">
            <h3>Total Kelas</h3>
            <p class="big-number">
                <?= $conn->query("SELECT COUNT(*) AS jml FROM kelas")->fetch_assoc()['jml'] ?>
            </p>
        </div>
        <div class="card">
            <h3>Total Absensi</h3>
            <p class="big-number">
                <?= $conn->query("SELECT COUNT(*) AS jml FROM absensi")->fetch_assoc()['jml'] ?>
            </p>
        </div>
        <div class="card">
            <h3>Total Token Dibuat</h3>
            <p class="big-number">
                <?= $conn->query("SELECT COUNT(*) AS jml FROM tokens")->fetch_assoc()['jml'] ?>
            </p>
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
                    <?php while ($k = $kelas->fetch_assoc()): ?>
                        <option value="<?= $k['nama_kelas'] ?>"><?= $k['nama_kelas'] ?></option>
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
                    <td><?= $u['username'] ?></td>
                    <td><?= $u['nama_lengkap'] ?></td>
                    <td><?= $u['role'] ?></td>
                    <td><?= $u['kelas'] ?></td>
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
            <?php
            $kelas = $conn->query("SELECT * FROM kelas ORDER BY nama_kelas ASC");
            while ($k = $kelas->fetch_assoc()): ?>
                <tr>
                    <td><?= $k['nama_kelas'] ?></td>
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
        <h3>History Absensi Semua Kelas</h3>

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
            <?php while ($a = $absensi->fetch_assoc()): ?>
                <tr>
                    <td><?= $a['tanggal'] ?></td>
                    <td><?= $a['waktu_absen'] ?></td>
                    <td><?= $a['nim'] ?></td>
                    <td><?= $a['nama'] ?></td>
                    <td><?= $a['kelas'] ?></td>
                    <td><?= $a['token_code'] ?></td>
                </tr>
            <?php endwhile; ?>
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
