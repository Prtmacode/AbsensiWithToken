<?php
// edit_user.php
session_start();
require 'db.php';

// Hanya master admin
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'master') {
    header("Location: login.php");
    exit;
}

// Ambil ID user dari GET/POST
$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header("Location: master_admin.php");
    exit;
}

$message = "";
$message_type = "info";

// Ambil daftar kelas untuk dropdown
$kelas_list = [];
$resKelas = $conn->query("SELECT nama_kelas FROM kelas ORDER BY nama_kelas ASC");
if ($resKelas) {
    while ($row = $resKelas->fetch_assoc()) {
        $kelas_list[] = $row['nama_kelas'];
    }
}

// Ambil data user yang mau diedit
$stmt = $conn->prepare("SELECT * FROM dosen_users WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
if (!$res || $res->num_rows !== 1) {
    $stmt->close();
    header("Location: master_admin.php");
    exit;
}
$user = $res->fetch_assoc();
$stmt->close();

// Proses update jika form disubmit
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan'])) {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? ''); // boleh kosong → tidak diubah
    $nama     = trim($_POST['nama'] ?? '');
    $role     = trim($_POST['role'] ?? 'dosen');
    $kelas    = ($role === 'dosen') ? trim($_POST['kelas'] ?? '') : NULL;

    if ($username === '' || $nama === '') {
        $message = "Username dan nama lengkap wajib diisi.";
        $message_type = "error";
    } else {
        // Cek apakah username sudah dipakai user lain
        $stmtDup = $conn->prepare("SELECT id FROM dosen_users WHERE username = ? AND id <> ?");
        $stmtDup->bind_param("si", $username, $id);
        $stmtDup->execute();
        $resDup = $stmtDup->get_result();
        $stmtDup->close();

        if ($resDup && $resDup->num_rows > 0) {
            $message = "Username sudah digunakan user lain.";
            $message_type = "error";
        } else {
            if ($password !== '') {
                // update + ganti password
                $sql = "UPDATE dosen_users
                           SET username = ?, password = ?, nama_lengkap = ?, role = ?, kelas = ?
                         WHERE id = ?";
                $stmtU = $conn->prepare($sql);
                $stmtU->bind_param("sssssi", $username, $password, $nama, $role, $kelas, $id);
            } else {
                // update tanpa ubah password
                $sql = "UPDATE dosen_users
                           SET username = ?, nama_lengkap = ?, role = ?, kelas = ?
                         WHERE id = ?";
                $stmtU = $conn->prepare($sql);
                $stmtU->bind_param("sss si", $username, $nama, $role, $kelas, $id);
            }

            if ($stmtU->execute()) {
                $stmtU->close();
                // kembali ke master_admin setelah sukses
                header("Location: master_admin.php");
                exit;
            } else {
                $message = "Gagal menyimpan perubahan user.";
                $message_type = "error";
            }
            $stmtU->close();
        }
    }

    // kalau gagal validasi, isi $user dengan input terbaru supaya form tetap terisi
    $user['username']     = $username;
    $user['nama_lengkap'] = $nama;
    $user['role']         = $role;
    $user['kelas']        = $kelas;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Edit User Dosen</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <div style="text-align:right">
        <a href="master_admin.php" class="btn btn-small">← Kembali</a>
        <a href="logout.php" class="btn btn-danger btn-small">Logout</a>
    </div>

    <h2>Edit User Dosen</h2>

    <?php if ($message): ?>
        <div class="alert alert-<?= htmlspecialchars($message_type) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="card">
        <form method="post">
            <input type="hidden" name="id" value="<?= (int)$user['id']; ?>">

            <label>Username</label>
            <input type="text" name="username"
                   value="<?= htmlspecialchars($user['username']); ?>" required>

            <label>Password (kosongkan jika tidak ingin mengubah)</label>
            <input type="text" name="password"
                   placeholder="Biarkan kosong jika password tidak diganti">

            <label>Nama Lengkap</label>
            <input type="text" name="nama"
                   value="<?= htmlspecialchars($user['nama_lengkap']); ?>" required>

            <label>Role</label>
            <select name="role" id="roleSelect" required>
                <option value="dosen"  <?= $user['role'] === 'dosen'  ? 'selected' : ''; ?>>Dosen</option>
                <option value="master" <?= $user['role'] === 'master' ? 'selected' : ''; ?>>Master Admin</option>
            </select>

            <div id="kelasInput">
                <label>Kelas (khusus role dosen)</label>
                <select name="kelas">
                    <option value="">-- Pilih Kelas --</option>
                    <?php foreach ($kelas_list as $k): ?>
                        <option value="<?= htmlspecialchars($k); ?>"
                            <?= ($user['kelas'] === $k) ? 'selected' : ''; ?>>
                            <?= htmlspecialchars($k); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" name="simpan" class="btn btn-primary btn-full"
                    style="margin-top:10px;">
                Simpan Perubahan
            </button>
        </form>
    </div>

</div>

<script>
// tampil/sembunyikan dropdown kelas berdasarkan role
const roleSelect = document.getElementById("roleSelect");
const kelasInput = document.getElementById("kelasInput");

function toggleKelas() {
    if (!roleSelect) return;
    kelasInput.style.display = (roleSelect.value === "dosen") ? "block" : "none";
}

if (roleSelect) {
    roleSelect.addEventListener("change", toggleKelas);
    toggleKelas(); // set awal
}
</script>

</body>
</html>
