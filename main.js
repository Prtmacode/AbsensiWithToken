// main.js

document.addEventListener("DOMContentLoaded", function () {
  // ==== Validasi form absensi sederhana ====
  var form = document.getElementById("form-absen");
  if (form) {
    form.addEventListener("submit", function (e) {
      var nim = document.getElementById("nim").value.trim();
      var nama = document.getElementById("nama").value.trim();
      var token = document.getElementById("token").value.trim();

      if (!nim || !nama || !token) {
        alert("Semua field wajib diisi.");
        e.preventDefault();
        return;
      }
    });
  }

  // ==== Countdown sisa waktu token (halaman mahasiswa) ====
  // variabel tokenExpireTime dikirim dari PHP:
  // var tokenExpireTime = "YYYY-MM-DD HH:MM:SS";
  if (typeof tokenExpireTime !== "undefined" && tokenExpireTime) {
    var countdownEl = document.getElementById("countdown");
    if (countdownEl) {
      var expireDate = new Date(tokenExpireTime.replace(" ", "T"));

      function updateCountdown() {
        var now = new Date();
        var diff = expireDate - now;

        // kalau sudah lewat waktu
        if (diff <= 0) {
          countdownEl.textContent = "Token sudah kadaluarsa.";
          return; // berhenti
        }

        var minutes = Math.floor(diff / 1000 / 60);
        var seconds = Math.floor((diff / 1000) % 60);

        // format: 4 menit 09 detik
        countdownEl.textContent =
          minutes + " menit " + (seconds < 10 ? "0" : "") + seconds + " detik";

        setTimeout(updateCountdown, 1000);
      }

      updateCountdown();
    }
  }
});
