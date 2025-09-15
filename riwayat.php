<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan = '';

// Query untuk mengambil data gabungan dari tabel penjualan, biaya, dan harga modal
$sql_history = "
    SELECT 
        YEAR(tanggal) AS tahun,
        MONTH(tanggal) AS bulan,
        SUM(total_penjualan) AS total_penjualan,
        SUM(total_modal) AS total_modal,
        SUM(total_biaya) AS total_biaya
    FROM (
        SELECT 
            tanggal_pesanan AS tanggal, 
            SUM(harga_jual) AS total_penjualan, 
            SUM(harga_modal) AS total_modal,
            0 AS total_biaya
        FROM penjualan
        WHERE user_id = ?
        GROUP BY YEAR(tanggal_pesanan), MONTH(tanggal_pesanan)
        
        UNION ALL
        
        SELECT 
            tanggal_masuk AS tanggal, 
            0 AS total_penjualan, 
            0 AS total_modal,
            SUM(jumlah) AS total_biaya
        FROM biaya
        WHERE user_id = ?
        GROUP BY YEAR(tanggal_masuk), MONTH(tanggal_masuk)
    ) AS gabungan
    GROUP BY tahun, bulan
    ORDER BY tahun DESC, bulan DESC";

$stmt = $conn->prepare($sql_history);
$stmt->bind_param("ii", $user_id, $user_id);
$stmt->execute();
$result_history = $stmt->get_result();

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Riwayat Keuangan</title>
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
                <a href="riwayat.php" class="list-group-item list-group-item-action p-3 active">Riwayat Keuangan</a>
                <a href="akun.php" class="list-group-item list-group-item-action p-3">Akun</a>
                <a href="logout.php" class="list-group-item list-group-item-action p-3 text-danger">Keluar</a>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid p-4">
                <div class="riwayat-header">
                    <h1 class="mt-4">Riwayat Keuangan Bulanan</h1>
                    <p>Berikut adalah ringkasan keuangan Anda dari waktu ke waktu.</p>
                </div>
                <div class="card p-4 mt-4 shadow-sm">
                    <div class="table-responsive">
                        <table class="table table-striped table-hover">
                            <thead>
                                <tr>
                                    <th>Bulan</th>
                                    <th>Tahun</th>
                                    <th>Total Penjualan</th>
                                    <th>Total Modal</th>
                                    <th>Total Biaya</th>
                                    <th>Laba Bersih</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result_history->num_rows > 0): ?>
                                    <?php while ($row = $result_history->fetch_assoc()): ?>
                                        <tr>
                                            <td><?php echo date('F', mktime(0, 0, 0, $row['bulan'], 10)); ?></td>
                                            <td><?php echo $row['tahun']; ?></td>
                                            <td>Rp <?php echo number_format($row['total_penjualan'] ?? 0); ?></td>
                                            <td>Rp <?php echo number_format($row['total_modal'] ?? 0); ?></td>
                                            <td>Rp <?php echo number_format($row['total_biaya'] ?? 0); ?></td>
                                            <td>Rp <?php echo number_format(($row['total_penjualan'] ?? 0) - ($row['total_modal'] ?? 0) - ($row['total_biaya'] ?? 0)); ?></td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center">Tidak ada data riwayat keuangan yang ditemukan.</td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <footer class="border-top text-center py-3 mt-5">
        <div class="container">
            <p class="mb-0 text-muted">© <?php echo date('Y'); ?> Dropship Finance. Hak Cipta Dilindungi.</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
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