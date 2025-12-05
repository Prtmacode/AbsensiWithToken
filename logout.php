<?php
session_start();

// Hapus semua session
session_unset();
session_destroy();

// Arahkan kembali ke dashboard login
header("Location: index.php");
exit;
