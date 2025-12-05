<?php
// login.php
session_start();
require 'db.php';

// kalau sudah login, arahkan sesuai role
if (isset($_SESSION['is_admin']) && $_SESSION['is_admin'] === true) {
    if (!empty($_SESSION['role']) && $_SESSION['role'] === 'master') {
        header("Location: master_admin.php");
    } else {
        header("Location: admin.php");
    }
    exit;
}

$login_error = "";

// proses login dosen / master (pakai tabel dosen_users)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login_role'])) {
    $role_form = $_POST['login_role']; // sekarang hanya "dosen", tp user master juga boleh login lewat sini

    if ($role_form === 'dosen') {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username === '' || $password === '') {
            $login_error = "Username dan password wajib diisi.";
        } else {
            // cek ke tabel dosen_users (password disimpan plain)
            $sql  = "SELECT * FROM dosen_users WHERE username = ? LIMIT 1";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("s", $username);
            $stmt->execute();
            $res  = $stmt->get_result();

            if ($res && $res->num_rows === 1) {
                $row = $res->fetch_assoc();

                if ($row['password'] === $password) {
                    // login sukses
                    $_SESSION['is_admin']       = true;
                    $_SESSION['dosen_username'] = $row['username'];
                    $_SESSION['dosen_nama']     = $row['nama_lengkap'];
                    $_SESSION['role']           = $row['role'];   // 'master' / 'dosen'
                    $_SESSION['kelas']          = $row['kelas'];  // bisa NULL untuk master

                    // kalau master → ke master_admin, kalau dosen → ke admin
                    if ($row['role'] === 'master') {
                        header("Location: master_admin.php");
                    } else {
                        header("Location: admin.php");
                    }
                    exit;
                }
                else {
                    $login_error = "Password salah.";
                }
            } else {
                $login_error = "Username tidak ditemukan.";
            }

            if (isset($stmt)) {
                $stmt->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Login Absensi</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<div class="container">

    <div class="page-header">
        <div>
            <h2>Dashboard Login Absensi</h2>
            <p class="subtitle">
                Pilih peran Anda untuk masuk ke sistem absensi token.
            </p>
        </div>
    </div>

    <div class="login-grid">
        <!-- KARTU MAHASISWA -->
        <div class="card login-card">
            <h3>Mahasiswa</h3>
            <p class="login-desc">
                Mahasiswa menggunakan halaman ini untuk melakukan absensi
                dengan memasukkan NIM, Nama, dan Token yang dibagikan dosen.
            </p>
            <ul class="login-bullets">
                <li>Cukup siapkan NIM, nama, dan token.</li>
                <li>Tidak membutuhkan username & password.</li>
            </ul>
            <a href="index.php" class="btn btn-primary btn-full" style="text-decoration:none;text-align:center;">
                Masuk sebagai Mahasiswa
            </a>
        </div>

        <!-- KARTU DOSEN / MASTER -->
        <div class="card login-card">
            <h3>Dosen / Pengajar</h3>
            <p class="login-desc">
                Masuk sebagai dosen untuk membuat token absensi, melihat
                statistik kehadiran, dan mengelola sesi absensi.
                Master admin juga login dari sini.
            </p>

            <?php if (!empty($login_error)): ?>
                <div class="alert alert-error" style="margin-bottom:10px;">
                    <?= htmlspecialchars($login_error) ?>
                </div>
            <?php endif; ?>

            <form method="post" class="form-dosen">
                <input type="hidden" name="login_role" value="dosen">

                <label for="username">Username</label>
                <input type="text" id="username" name="username" placeholder="contoh: dosen / master" required>

                <label for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="••••••••" required>

                <button type="submit" class="btn btn-primary btn-full">
                    Masuk
                </button>
            </form>

            <p class="note-small" style="margin-top:8px;">
                User contoh:<br>
                • Dosen → <strong>dosen / dosen123</strong><br>
                • Master → <strong>master / master123</strong>
            </p>
        </div>
    </div>

</div>
</body>
</html>
