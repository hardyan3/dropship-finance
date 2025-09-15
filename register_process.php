<?php
// register_process.php
session_start();
include 'koneksi.php';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = $_POST['username'];
    $email = $_POST['email'];
    $password = $_POST['password'];

    // Validasi input
    if (empty($username) || empty($email) || empty($password)) {
        $_SESSION['pesan_registrasi'] = "<div class='alert alert-danger mt-3'>Username, email, dan password tidak boleh kosong.</div>";
        header("Location: register.php");
        exit;
    }

    // --- Tambahkan pengecekan duplikat di sini ---
    $sql_check = "SELECT id FROM users WHERE username = ? OR email = ?";
    $stmt_check = $conn->prepare($sql_check);
    $stmt_check->bind_param("ss", $username, $email);
    $stmt_check->execute();
    $stmt_check->store_result();
    
    if ($stmt_check->num_rows > 0) {
        // Jika ada baris yang ditemukan, berarti username atau email sudah ada
        $_SESSION['pesan_registrasi'] = "<div class='alert alert-warning mt-3'>Username atau email sudah terdaftar. Silakan gunakan yang lain.</div>";
        header("Location: register.php");
        exit;
    }
    $stmt_check->close();

    // Enkripsi kata sandi
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);

    // Siapkan query INSERT jika tidak ada duplikat
    $stmt = $conn->prepare("INSERT INTO users (username, email, password) VALUES (?, ?, ?)");
    $stmt->bind_param("sss", $username, $email, $hashed_password);

    if ($stmt->execute()) {
        $_SESSION['pesan_registrasi'] = "<div class='alert alert-success mt-3'>Pendaftaran berhasil! Silakan <a href='login.php'>login</a>.</div>";
        header("Location: login.php");
    } else {
        $_SESSION['pesan_registrasi'] = "<div class='alert alert-danger mt-3'>Error: " . $stmt->error . "</div>";
        header("Location: register.php");
    }

    $stmt->close();
    $conn->close();
    exit;

} else {
    header("Location: register.php");
    exit;
}
?>