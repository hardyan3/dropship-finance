<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan = '';

// --- FUNGSI TAMBAH PENJUALAN ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Mengambil data dari form
    $tanggal_pesanan = isset($_POST['tanggal']) ? $_POST['tanggal'] : '';
    $nama_produk = isset($_POST['nama_produk']) ? $_POST['nama_produk'] : '';
    $sku = isset($_POST['sku']) ? $_POST['sku'] : '';
    $nama_toko = isset($_POST['nama_toko']) ? $_POST['nama_toko'] : '';
    $id_transaksi = isset($_POST['id_transaksi']) ? $_POST['id_transaksi'] : '';
    $harga_jual = isset($_POST['harga_jual']) ? $_POST['harga_jual'] : 0;
    $harga_modal = isset($_POST['harga_modal']) ? $_POST['harga_modal'] : 0;
    $metode_pembayaran = isset($_POST['metode_pembayaran']) ? $_POST['metode_pembayaran'] : '';
    $status_konfirmasi = isset($_POST['status_konfirmasi']) ? $_POST['status_konfirmasi'] : 0;

    // **PERBAIKAN KRUSIAL:** Logika validasi yang lebih akurat
    if (empty($tanggal_pesanan) || empty($nama_produk)) {
        $pesan = "<div class='alert alert-danger mt-3'>Mohon isi semua data yang wajib.</div>";
    } else {
        $stmt = $conn->prepare("INSERT INTO penjualan (user_id, tanggal_pesanan, nama_produk, sku, nama_toko, id_transaksi, harga_jual, harga_modal, metode_pembayaran, status_konfirmasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        // **PERBAIKAN AKHIR:** String type yang benar.
        $stmt->bind_param("isssssddsi", $user_id, $tanggal_pesanan, $nama_produk, $sku, $nama_toko, $id_transaksi, $harga_jual, $harga_modal, $metode_pembayaran, $status_konfirmasi);

        if ($stmt->execute()) {
            $pesan = "<div class='alert alert-success mt-3'>Data penjualan berhasil ditambahkan!</div>";
        } else {
            $pesan = "<div class='alert alert-danger mt-3'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Penjualan</title>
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
                <a href="tambah_penjualan.php" class="list-group-item list-group-item-action p-3 active">Tambah Penjualan</a>
                <a href="laporan_penjualan.php" class="list-group-item list-group-item-action p-3">Laporan Penjualan</a>
                <a href="laporan_biaya.php" class="list-group-item list-group-item-action p-3">Laporan Biaya</a>
                <a href="riwayat.php" class="list-group-item list-group-item-action p-3">Riwayat Keuangan</a>
                <a href="akun.php" class="list-group-item list-group-item-action p-3">Akun</a>
                <a href="logout.php" class="list-group-item list-group-item-action p-3 text-danger">Keluar</a>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid p-4">
                <div class="tambah-header">
                <h1 class="mt-4">Tambah Data Penjualan</h1>
                <p>Gunakan formulir ini untuk menambahkan data penjualan baru.</p>
                <?php echo $pesan; ?>
            </div>
                <div class="card p-4 mt-4 shadow-sm">
                    <form action="tambah_penjualan.php" method="POST">
                        <input type="hidden" name="form_type" value="tambah_penjualan">
                        <div class="mb-3">
                            <label for="tanggal" class="form-label">Tanggal Pesanan</label>
                            <input type="date" class="form-control" id="tanggal" name="tanggal" required>
                        </div>
                        <div class="mb-3">
                            <label for="nama_produk" class="form-label">Nama Produk</label>
                            <input type="text" class="form-control" id="nama_produk" name="nama_produk" required>
                        </div>
                        <div class="mb-3">
                            <label for="sku" class="form-label">Kode SKU</label>
                            <input type="text" class="form-control" id="sku" name="sku" required>
                        </div>
                        <div class="mb-3">
                            <label for="nama_toko" class="form-label">Nama Toko</label>
                            <input type="text" class="form-control" id="nama_toko" name="nama_toko" required>
                        </div>
                        <div class="mb-3">
                            <label for="id_transaksi" class="form-label">ID Transaksi / Resi</label>
                            <input type="text" class="form-control" id="id_transaksi" name="id_transaksi">
                        </div>
                        <div class="mb-3">
                            <label for="harga_jual" class="form-label">Harga Jual (Rp)</label>
                            <input type="number" step="any" class="form-control" id="harga_jual" name="harga_jual" required>
                        </div>
                        <div class="mb-3">
                            <label for="harga_modal" class="form-label">Harga Modal (Rp)</label>
                            <input type="number" step="any" class="form-control" id="harga_modal" name="harga_modal" required>
                        </div>
                        <div class="mb-3">
                            <label for="metode_pembayaran" class="form-label">Metode Pembayaran</label>
                            <select class="form-control" id="metode_pembayaran" name="metode_pembayaran" required>
                                <option value="" disabled selected>Pilih Metode</option>
                                <option value="COD">COD</option>
                                <option value="Non-COD">Non-COD</option>
                            </select>
                        </div>
                        <div class="mb-3">
    <label for="status_konfirmasi" class="form-label">Status Penjualan</label>
    <select class="form-select" id="status_konfirmasi" name="status_konfirmasi" required>
        <option value="0">Belum Konfirmasi</option>
        <option value="1">Konfirmasi</option>
    </select>
</div>
                        <button type="submit" class="btn btn-primary">Simpan Data</button>
                    </form>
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