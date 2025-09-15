<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan = '';

// Mengatur zona waktu (disarankan)
date_default_timezone_set('Asia/Jakarta'); 

// Ambil bulan dan tahun saat ini
$bulan_sekarang = date('m');
$tahun_sekarang = date('Y');

// Mengambil data untuk dashboard
$sql_penjualan = "SELECT SUM(harga_jual) AS total_penjualan, SUM(harga_jual - harga_modal) AS total_keuntungan FROM penjualan WHERE user_id = ? AND YEAR(tanggal_pesanan) = ? AND MONTH(tanggal_pesanan) = ?";
$stmt_penjualan = $conn->prepare($sql_penjualan);
$stmt_penjualan->bind_param("iii", $user_id, $tahun_sekarang, $bulan_sekarang);
$stmt_penjualan->execute();
$result_penjualan = $stmt_penjualan->get_result();
$data_penjualan = $result_penjualan->fetch_assoc();
$total_penjualan = $data_penjualan['total_penjualan'] ?? 0;
$keuntungan_kotor = $data_penjualan['total_keuntungan'] ?? 0;
$stmt_penjualan->close();

$sql_biaya = "SELECT SUM(jumlah) AS total_biaya FROM biaya WHERE user_id = ? AND YEAR(tanggal_masuk) = ? AND MONTH(tanggal_masuk) = ?";
$stmt_biaya = $conn->prepare($sql_biaya);
$stmt_biaya->bind_param("iii", $user_id, $tahun_sekarang, $bulan_sekarang);
$stmt_biaya->execute();
$result_biaya = $stmt_biaya->get_result();
$data_biaya = $result_biaya->fetch_assoc();
$total_biaya = $data_biaya['total_biaya'] ?? 0;
$stmt_biaya->close();

$keuntungan_bersih = $keuntungan_kotor - $total_biaya;

// Data untuk chart (12 bulan terakhir)
$labels = [];
$sales_data_chart = [];
$expenses_data_chart = [];
for ($i = 11; $i >= 0; $i--) {
    $bulan_lalu = date('m', strtotime("-$i months"));
    $tahun_lalu = date('Y', strtotime("-$i months"));
    
    $sql_sales = "SELECT SUM(harga_jual) AS total FROM penjualan WHERE user_id = ? AND YEAR(tanggal_pesanan) = ? AND MONTH(tanggal_pesanan) = ?";
    $stmt_sales = $conn->prepare($sql_sales);
    $stmt_sales->bind_param("iii", $user_id, $tahun_lalu, $bulan_lalu);
    $stmt_sales->execute();
    $result_sales = $stmt_sales->get_result()->fetch_assoc();
    $sales_data_chart[] = $result_sales['total'] ?? 0;
    $stmt_sales->close();

    $sql_expenses = "SELECT SUM(jumlah) AS total FROM biaya WHERE user_id = ? AND YEAR(tanggal_masuk) = ? AND MONTH(tanggal_masuk) = ?";
    $stmt_expenses = $conn->prepare($sql_expenses);
    $stmt_expenses->bind_param("iii", $user_id, $tahun_lalu, $bulan_lalu);
    $stmt_expenses->execute();
    $result_expenses = $stmt_expenses->get_result()->fetch_assoc();
    $expenses_data_chart[] = $result_expenses['total'] ?? 0;
    $stmt_expenses->close();

    $labels[] = date('M Y', strtotime("-$i months"));
}

// Menentukan salam
$jam = date('H');
$salam = "";
if ($jam >= 5 && $jam < 12) {
    $salam = "Selamat Pagi";
} elseif ($jam >= 12 && $jam < 17) {
    $salam = "Selamat Siang";
} elseif ($jam >= 17 && $jam < 20) {
    $salam = "Selamat Sore";
} else {
    $salam = "Selamat Malam";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Keuangan</title>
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
                <a href="dashboard.php" class="list-group-item list-group-item-action p-3 active">Dashboard</a>
                <a href="tambah_penjualan.php" class="list-group-item list-group-item-action p-3">Tambah Penjualan</a>
                <a href="laporan_penjualan.php" class="list-group-item list-group-item-action p-3">Laporan Penjualan</a>
                <a href="laporan_biaya.php" class="list-group-item list-group-item-action p-3">Laporan Biaya</a>
                <a href="riwayat.php" class="list-group-item list-group-item-action p-3">Riwayat Keuangan</a>
                <a href="akun.php" class="list-group-item list-group-item-action p-3">Akun</a>
                <a href="logout.php" class="list-group-item list-group-item-action p-3 text-danger">Keluar</a>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid p-4">
                <div class="dashboard-header">
                    <h1 class="mt-4">Dashboard Laporan Keuangan Dropship</h1>
                    <p>Hari ini: <?php echo date('d F Y'); ?></p>
                    <p><?php echo $salam; ?>, <?php echo htmlspecialchars($_SESSION['username']); ?></p>
                    <?php echo $pesan;?>
                </div>
                <div class="row g-4 mt-2">
                    <div class="col-md-4">
                        <div class="card shadow-sm p-4">
                            <h5 class="text-muted">Total Penjualan Bulan Ini</h5>
                            <h2 class="mb-0 text-primary">Rp <?php echo number_format($total_penjualan); ?></h2>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm p-4">
                            <h5 class="text-muted">Keuntungan Bersih Bulan Ini</h5>
                            <h2 class="mb-0 text-success">Rp <?php echo number_format($keuntungan_bersih); ?></h2>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card shadow-sm p-4">
                            <h5 class="text-muted">Total Biaya Bulan Ini</h5>
                            <h2 class="mb-0 text-danger">Rp <?php echo number_format($total_biaya); ?></h2>
                        </div>
                    </div>
                </div>
                <div class="card p-4 mt-4 shadow-sm">
                    <h3>Tren Keuangan (12 Bulan Terakhir)</h3>
                    <hr>
                    <canvas id="keuanganChart"></canvas>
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
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        const labels = <?php echo json_encode($labels); ?>;
        const salesData = <?php echo json_encode($sales_data_chart); ?>;
        const expensesData = <?php echo json_encode($expenses_data_chart); ?>;
        const ctx = document.getElementById('keuanganChart');
        if(ctx) {
            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: labels,
                    datasets: [{
                        label: 'Penjualan',
                        data: salesData,
                        backgroundColor: 'rgba(75, 192, 192, 0.6)',
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 1
                    }, {
                        label: 'Biaya',
                        data: expensesData,
                        backgroundColor: 'rgba(255, 99, 132, 0.6)',
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 1
                    }]
                },
                options: {
                    responsive: true,
                    scales: {
                        x: { stacked: false },
                        y: { beginAtZero: true }
                    }
                }
            });
        }
    </script>
    <script>
        window.addEventListener('DOMContentLoaded', event => {
            const sidebarToggle = document.body.querySelector('#sidebarToggle');
            const sidebarWrapper = document.getElementById('wrapper');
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