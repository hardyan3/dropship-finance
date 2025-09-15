<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan = '';

// Ambil data pengguna dari database
$sql_user = "SELECT username, email, foto_profil FROM users WHERE id = ?";
$stmt_user = $conn->prepare($sql_user);
$stmt_user->bind_param("i", $user_id);
$stmt_user->execute();
$result_user = $stmt_user->get_result();
$user = $result_user->fetch_assoc();
$stmt_user->close();

$username = $user['username'];
$email = $user['email'];
$foto_profil = $user['foto_profil'];

// Jika ada file foto yang diunggah
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_FILES["foto_profil"])) {
    $target_dir = "uploads/";
    // Pastikan folder 'uploads' ada dan dapat ditulis
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    
    $file_name = basename($_FILES["foto_profil"]["name"]);
    $target_file = $target_dir . $user_id . '_' . $file_name;
    $uploadOk = 1;
    $imageFileType = strtolower(pathinfo($target_file, PATHINFO_EXTENSION));

    // Cek apakah file adalah gambar
    $check = getimagesize($_FILES["foto_profil"]["tmp_name"]);
    if($check !== false) {
        $uploadOk = 1;
    } else {
        $pesan = "<div class='alert alert-danger'>File bukan gambar.</div>";
        $uploadOk = 0;
    }

    // Cek ukuran file (maksimal 500KB)
    if ($_FILES["foto_profil"]["size"] > 50000000) {
        $pesan = "<div class='alert alert-danger'>Maaf, ukuran file terlalu besar.</div>";
        $uploadOk = 0;
    }

    // Izinkan format file tertentu
    if($imageFileType != "jpg" && $imageFileType != "png" && $imageFileType != "jpeg"
    && $imageFileType != "gif" ) {
        $pesan = "<div class='alert alert-danger'>Maaf, hanya file JPG, JPEG, PNG & GIF yang diizinkan.</div>";
        $uploadOk = 0;
    }

    // Jika semua cek berhasil, pindahkan file
    if ($uploadOk == 1) {
        if (move_uploaded_file($_FILES["foto_profil"]["tmp_name"], $target_file)) {
            // Update nama file foto di database
            $sql_update = "UPDATE users SET foto_profil = ? WHERE id = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("si", $target_file, $user_id);
            if ($stmt_update->execute()) {
                $pesan = "<div class='alert alert-success'>Foto profil berhasil diunggah dan diperbarui.</div>";
                $foto_profil = $target_file; // Perbarui variabel untuk ditampilkan
            } else {
                $pesan = "<div class='alert alert-danger'>Error saat menyimpan ke database.</div>";
            }
            $stmt_update->close();
        } else {
            $pesan = "<div class='alert alert-danger'>Maaf, terjadi kesalahan saat mengunggah file.</div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akun Saya</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
<nav class="navbar navbar-light bg-light border-bottom fixed-top" id="main-nav">
        <div class="container-fluid">
            <button class="btn btn-primary" id="sidebarToggle"><i class="fa-solid fa-bars"></i></button>
        </div>
    </nav>
    <div id="wrapper">
        <div class="bg-light border-end" id="sidebar-wrapper">
            <div class="sidebar-heading border-bottom bg-light">Dropship Finance</div>
            <div class="list-group list-group-flush">
                <a href="dashboard.php" class="list-group-item list-group-item-action p-3">Dashboard</a>
                <a href="tambah_penjualan.php" class="list-group-item list-group-item-action p-3">Tambah Penjualan</a>
                <a href="laporan_penjualan.php" class="list-group-item list-group-item-action p-3">Laporan Penjualan</a>
                <a href="laporan_biaya.php" class="list-group-item list-group-item-action p-3">Laporan Biaya</a>
                <a href="riwayat.php" class="list-group-item list-group-item-action p-3">Riwayat Keuangan</a>
                <a href="akun.php" class="list-group-item list-group-item-action p-3 active">Akun</a>
                <a href="logout.php" class="list-group-item list-group-item-action p-3 text-danger">Keluar</a>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid p-4">
                <div class="akun-header">
                <h1 class="mt-4">Pengaturan Akun</h1>
                <p>Kelola informasi akun Anda dan foto profil.</p>
                <?php echo $pesan; ?>
             </div>

                <div class="card p-4 mt-4 shadow-sm">
                <div class="row">
    <div class="col-md-4 text-center mb-4">
        <img src="<?php echo htmlspecialchars($foto_profil ? $foto_profil : 'https://via.placeholder.com/150'); ?>" class="img-fluid rounded-circle mb-3" alt="Foto Profil" style="width: 150px; height: 150px; object-fit: cover;">
        <h5><?php echo htmlspecialchars($username); ?></h5>
        <p class="text-muted"><?php echo htmlspecialchars($email); ?></p>
        
        <form action="akun.php" method="POST" enctype="multipart/form-data" class="mt-3">
            <div class="mb-3">
                <label for="foto_profil_file" class="form-label">Ubah Foto Profil</label>
                <input type="file" class="form-control" id="foto_profil_file" name="foto_profil">
            </div>
            <button type="submit" class="btn btn-primary btn-sm">Unggah Foto</button>
        </form>
    </div>
    
    <div class="col-md-8">
        <h4>Informasi Dasar</h4>
        <hr>
        <div class="mb-3">
            <strong>Username:</strong>
            <p class="form-control-static"><?php echo htmlspecialchars($username); ?></p>
        </div>
        <div class="mb-3">
            <strong>Email:</strong>
            <p class="form-control-static"><?php echo htmlspecialchars($email); ?></p>
        </div>
        
        <h4>Ubah Kata Sandi</h4>
        <hr>
        <form action="update_password.php" method="POST">
            <div class="mb-3">
                <label for="password_lama" class="form-label">Kata Sandi Lama</label>
                <input type="password" class="form-control" id="password_lama" name="password_lama">
            </div>
            <div class="mb-3">
                <label for="password_baru" class="form-label">Kata Sandi Baru</label>
                <input type="password" class="form-control" id="password_baru" name="password_baru">
            </div>
            <button type="submit" class="btn btn-primary">Ubah Kata Sandi</button>
        </form>
    </div>
</div>
                </div>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <footer class="border-top text-center py-3 mt-5">
    <div class="container">
        <p class="mb-0 text-muted">© <?php echo date('Y'); ?> Dropship Finance. Hak Cipta Dilindungi.</p>
    </div>
</footer>
<script>
    window.addEventListener('DOMContentLoaded', event => {
        const sidebarWrapper = document.getElementById('wrapper');
        const sidebarToggle = document.body.querySelector('#sidebarToggle');
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', event => {
                event.preventDefault();
                sidebarWrapper.classList.toggle('toggled');
            });
        }
    });
</script>
</body>
</html>