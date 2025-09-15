<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan = '';

// Fungsi untuk memformat Rupiah di PHP
function formatRupiah($angka) {
    if (is_null($angka) || !is_numeric($angka)) {
        return 'Rp 0';
    }
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

// Fungsi untuk memformat tanggal
function formatTanggal($tanggal) {
    return date('d M Y', strtotime($tanggal));
}

// --- LOGIKA API UNTUK AJAX (POST) ---
if (isset($_POST['action'])) {
    header('Content-Type: application/json');
    $response = ['success' => false];

    switch ($_POST['action']) {
        case 'api_search_data':
            $search_query = isset($_POST['cari']) ? $_POST['cari'] : '';
            $bulan_filter = isset($_POST['bulan']) ? $_POST['bulan'] : '';
            $tahun_filter = isset($_POST['tahun']) ? $_POST['tahun'] : '';
            $toko_filter = isset($_POST['toko']) ? $_POST['toko'] : '';

            $sql = "SELECT * FROM penjualan WHERE user_id = ?";
            $params = [$user_id];
            $param_types = "i";

            if (!empty($search_query)) {
                $sql .= " AND (nama_produk LIKE ? OR sku LIKE ? OR id_transaksi LIKE ?)";
                $params[] = "%" . $search_query . "%";
                $params[] = "%" . $search_query . "%";
                $params[] = "%" . $search_query . "%";
                $param_types .= "sss";
            }
            if (!empty($bulan_filter)) {
                $sql .= " AND MONTH(tanggal_pesanan) = ?";
                $params[] = $bulan_filter;
                $param_types .= "s";
            }
            if (!empty($tahun_filter)) {
                $sql .= " AND YEAR(tanggal_pesanan) = ?";
                $params[] = $tahun_filter;
                $param_types .= "s";
            }
            if (!empty($toko_filter)) {
                $sql .= " AND nama_toko = ?";
                $params[] = $toko_filter;
                $param_types .= "s";
            }

            $sql .= " ORDER BY tanggal_pesanan DESC";
            $stmt = $conn->prepare($sql);
            if ($stmt) {
                $stmt->bind_param($param_types, ...$params);
                $stmt->execute();
                $result = $stmt->get_result();
                
                $data_penjualan = [];
                while($row = $result->fetch_assoc()) {
                    // Format data sebelum dikirim ke JavaScript
                    $row['formatted_harga_jual'] = formatRupiah($row['harga_jual']);
                    $row['formatted_harga_modal'] = formatRupiah($row['harga_modal']);
                    $row['formatted_keuntungan'] = formatRupiah($row['harga_jual'] - $row['harga_modal']);
                    $row['formatted_tanggal'] = formatTanggal($row['tanggal_pesanan']);
                    $data_penjualan[] = $row;
                }
                $response['success'] = true;
                $response['data'] = $data_penjualan;
                $stmt->close();
            } else {
                $response['error'] = "Gagal menyiapkan statement: " . $conn->error;
            }
            break;

        case 'api_update_status':
            $penjualan_id = $_POST['id'];
            $new_status = $_POST['new_status'];
            $stmt = $conn->prepare("UPDATE penjualan SET status_konfirmasi = ? WHERE id = ? AND user_id = ?");
            if ($stmt) {
                $stmt->bind_param("iii", $new_status, $penjualan_id, $user_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                } else {
                    $response['error'] = "Gagal mengeksekusi statement: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $response['error'] = "Gagal menyiapkan statement: " . $conn->error;
            }
            break;

        case 'api_hapus':
            $penjualan_id = $_POST['id'];
            $stmt = $conn->prepare("DELETE FROM penjualan WHERE id = ? AND user_id = ?");
            if ($stmt) {
                $stmt->bind_param("ii", $penjualan_id, $user_id);
                if ($stmt->execute()) {
                    $response['success'] = true;
                } else {
                    $response['error'] = "Gagal mengeksekusi statement: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $response['error'] = "Gagal menyiapkan statement: " . $conn->error;
            }
            break;

        case 'api_edit_penjualan':
            $penjualan_id = $_POST['edit_id'];
            $tanggal = $_POST['edit_tanggal'];
            $nama_produk = $_POST['edit_nama_produk'];
            $sku = $_POST['edit_sku'];
            $nama_toko = $_POST['edit_nama_toko'];
            $id_transaksi = $_POST['edit_id_transaksi'];
            $harga_jual = $_POST['edit_harga_jual'];
            $harga_modal = $_POST['edit_harga_modal'];
            $metode_pembayaran = $_POST['edit_metode_pembayaran'];
            $status_konfirmasi = $_POST['edit_status_konfirmasi'];

            $stmt = $conn->prepare("UPDATE penjualan SET tanggal_pesanan = ?, nama_produk = ?, sku = ?, nama_toko = ?, id_transaksi = ?, harga_jual = ?, harga_modal = ?, metode_pembayaran = ?, status_konfirmasi = ? WHERE id = ? AND user_id = ?");
            if ($stmt) {
                $stmt->bind_param("sssssddsiii", $tanggal, $nama_produk, $sku, $nama_toko, $id_transaksi, $harga_jual, $harga_modal, $metode_pembayaran, $status_konfirmasi, $penjualan_id, $user_id);
                
                if ($stmt->execute()) {
                    // Ambil data yang baru saja diedit untuk dikirim kembali
                    $stmt_select = $conn->prepare("SELECT * FROM penjualan WHERE id = ? AND user_id = ?");
                    $stmt_select->bind_param("ii", $penjualan_id, $user_id);
                    $stmt_select->execute();
                    $result_select = $stmt_select->get_result();
                    $edited_row = $result_select->fetch_assoc();

                    // Format data sebelum dikirim kembali ke JavaScript
                    $edited_row['formatted_harga_jual'] = formatRupiah($edited_row['harga_jual']);
                    $edited_row['formatted_harga_modal'] = formatRupiah($edited_row['harga_modal']);
                    $edited_row['formatted_keuntungan'] = formatRupiah($edited_row['harga_jual'] - $edited_row['harga_modal']);
                    $edited_row['formatted_tanggal'] = formatTanggal($edited_row['tanggal_pesanan']);
                    
                    $response['success'] = true;
                    $response['data'] = $edited_row;

                    $stmt_select->close();
                } else {
                    $response['error'] = "Gagal mengeksekusi statement: " . $stmt->error;
                }
                $stmt->close();
            } else {
                $response['error'] = "Gagal menyiapkan statement: " . $conn->error;
            }
            break;
    }
    echo json_encode($response);
    exit;
}

// --- LOGIKA PENGOLAHAN DATA UTAMA (GET) ---
$search_query = $_GET['cari'] ?? '';
$bulan_filter = $_GET['bulan'] ?? '';
$tahun_filter = $_GET['tahun'] ?? '';
$toko_filter = $_GET['toko'] ?? '';

$sql = "SELECT id, tanggal_pesanan, nama_produk, sku, nama_toko, id_transaksi, harga_jual, harga_modal, metode_pembayaran, status_konfirmasi FROM penjualan WHERE user_id = ?";
$params = ["i", &$user_id];

if (!empty($search_query)) {
    $sql .= " AND (nama_produk LIKE ? OR sku LIKE ? OR nama_toko LIKE ? OR id_transaksi LIKE ?)";
    $search_param = "%" . $search_query . "%";
    $params[0] .= "ssss";
    $params[] = &$search_param;
    $params[] = &$search_param;
    $params[] = &$search_param;
    $params[] = &$search_param;
}

if (!empty($bulan_filter) && !empty($tahun_filter)) {
    $sql .= " AND YEAR(tanggal_pesanan) = ? AND MONTH(tanggal_pesanan) = ?";
    $params[0] .= "ii";
    $params[] = &$tahun_filter;
    $params[] = &$bulan_filter;
}

if (!empty($toko_filter)) {
    $sql .= " AND nama_toko = ?";
    $params[0] .= "s";
    $params[] = &$toko_filter;
}

$sql .= " ORDER BY tanggal_pesanan DESC, id DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    call_user_func_array([$stmt, 'bind_param'], $params);
    $stmt->execute();
    $result = $stmt->get_result();
}

$sql_toko = "SELECT DISTINCT nama_toko FROM penjualan WHERE user_id = ? ORDER BY nama_toko ASC";
$stmt_toko = $conn->prepare($sql_toko);
if ($stmt_toko) {
    $stmt_toko->bind_param("i", $user_id);
    $stmt_toko->execute();
    $result_toko = $stmt_toko->get_result();
}

$sql_total = "SELECT SUM(harga_jual) AS total_jual, SUM(harga_modal) AS total_modal, SUM(harga_jual - harga_modal) AS total_keuntungan FROM penjualan WHERE user_id = ?";
$params_total = ["i", &$user_id];

if (!empty($search_query)) {
    $sql_total .= " AND (nama_produk LIKE ? OR sku LIKE ? OR nama_toko LIKE ? OR id_transaksi LIKE ?)";
    $search_param_total = "%" . $search_query . "%";
    $params_total[0] .= "ssss";
    $params_total[] = &$search_param_total;
    $params_total[] = &$search_param_total;
    $params_total[] = &$search_param_total;
    $params_total[] = &$search_param_total;
}

if (!empty($bulan_filter) && !empty($tahun_filter)) {
    $sql_total .= " AND YEAR(tanggal_pesanan) = ? AND MONTH(tanggal_pesanan) = ?";
    $params_total[0] .= "ii";
    $params_total[] = &$tahun_filter;
    $params_total[] = &$bulan_filter;
}

if (!empty($toko_filter)) {
    $sql_total .= " AND nama_toko = ?";
    $params_total[0] .= "s";
    $params_total[] = &$toko_filter;
}

$stmt_total = $conn->prepare($sql_total);
if ($stmt_total) {
    call_user_func_array([$stmt_total, 'bind_param'], $params_total);
    $stmt_total->execute();
    $result_total = $stmt_total->get_result();
    $total_data = $result_total->fetch_assoc();
}

$total_jual = $total_data['total_jual'] ?? 0;
$total_modal = $total_data['total_modal'] ?? 0;
$total_keuntungan = $total_data['total_keuntungan'] ?? 0;
if ($stmt_total) $stmt_total->close();

$bulan = [
    '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', '05' => 'Mei', '06' => 'Juni',
    '07' => 'Juli', '08' => 'Agustus', '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
];
$tahun_sekarang = date('Y');
$tahun_awal = $tahun_sekarang - 5;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Penjualan</title>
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
                <a href="laporan_penjualan.php" class="list-group-item list-group-item-action p-3 active">Laporan Penjualan</a>
                <a href="laporan_biaya.php" class="list-group-item list-group-item-action p-3">Laporan Biaya</a>
                <a href="riwayat.php" class="list-group-item list-group-item-action p-3">Riwayat Keuangan</a>
                <a href="akun.php" class="list-group-item list-group-item-action p-3">Akun</a>
                <a href="logout.php" class="list-group-item list-group-item-action p-3 text-danger">Keluar</a>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid p-4">
                <div class="laporan-header">
                    <div class="row mb-3">
                        <h1 class="mt-4">Laporan Penjualan</h1>
                        <?php echo $pesan; ?>
                    </div>
                </div>

                <div class="card p-3 mb-4 shadow-sm">
                    <form method="GET" action="laporan_penjualan.php" class="row g-2 align-items-center">
                        <div class="col-md-auto">
                            <label for="bulan" class="col-form-label">Filter:</label>
                        </div>
                        <div class="col-md-3">
                            <select name="bulan" id="bulan" class="form-select">
                                <option value="">Semua Bulan</option>
                                <?php foreach ($bulan as $key => $val): ?>
                                    <option value="<?php echo $key; ?>" <?php echo ($key == $bulan_filter) ? 'selected' : ''; ?>>
                                        <?php echo $val; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="tahun" id="tahun" class="form-select">
                                <option value="">Semua Tahun</option>
                                <?php for ($y = $tahun_sekarang; $y >= $tahun_awal; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($y == $tahun_filter) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="toko" id="toko" class="form-select">
                                <option value="">Semua Toko</option>
                                <?php if (isset($result_toko) && $result_toko->num_rows > 0): ?>
                                    <?php while ($toko = $result_toko->fetch_assoc()): ?>
                                        <option value="<?php echo htmlspecialchars($toko['nama_toko']); ?>" <?php echo ($toko['nama_toko'] == $toko_filter) ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($toko['nama_toko']); ?>
                                        </option>
                                    <?php endwhile; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                        <div class="col-md-auto">
                            <button class="btn btn-success dropdown-toggle" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
                                Ekspor Laporan
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
                                <li><a class="dropdown-item" href="export_penjualan.php?format=csv&bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&toko=<?php echo $toko_filter; ?>">Ekspor CSV</a></li>
                                <li><a class="dropdown-item" href="export_penjualan.php?format=xlsx&bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>&toko=<?php echo $toko_filter; ?>">Ekspor XLSX</a></li>
                            </ul>
                        </div>
                    </form>
                </div>
                <div class="card p-3 my-4 shadow-sm text-center bg-primary text-white">
                    <h2>Laporan Penjualan Bulan <?php echo (isset($bulan[$bulan_filter]) ? $bulan[$bulan_filter] : 'Semua Bulan'); ?> Tahun <?php echo $tahun_filter; ?></h2>
                </div>
                <div class="card p-3 mb-4 shadow-sm d-flex flex-row justify-content-between">
                    <div class="me-4">
                        <h6 class="text-muted">Total Harga Jual</h6>
                        <h4 class="mb-0 text-primary">Rp <?php echo number_format($total_jual, 0, ',', '.'); ?></h4>
                    </div>
                    <div class="me-4">
                        <h6 class="text-muted">Total Harga Modal</h6>
                        <h4 class="mb-0 text-danger">Rp <?php echo number_format($total_modal, 0, ',', '.'); ?></h4>
                    </div>
                    <div>
                        <h6 class="text-muted">Total Keuntungan Bersih</h6>
                        <h4 class="mb-0 text-success">Rp <?php echo number_format($total_keuntungan, 0, ',', '.'); ?></h4>
                    </div>
                </div>
                <div class="col-md-4">
                    <form id="searchForm" class="d-flex" method="post">
                        <div class="input-group">
                            <input type="text" class="form-control" placeholder="Cari produk, SKU, ID transaksi..." name="cari" value="<?php echo isset($_GET['cari']) ? htmlspecialchars($_GET['cari']) : ''; ?>">
                            <button class="btn btn-outline-secondary" type="submit">Cari</button>
                        </div>
                    </form>
                </div>
                <div class="card p-4 mt-2">
                    <div class="table-responsive">
                        <table class="table table-striped">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Nama Produk</th>
                                    <th>Kode SKU</th>
                                    <th>Toko</th>
                                    <th>ID Transaksi</th>
                                    <th class="kolom-angka">Harga Jual</th>
                                    <th class="kolom-angka">Harga Modal</th>
                                    <th class="kolom-angka">Keuntungan</th>
                                    <th>Metode</th>
                                    <th class="kolom-tombol">Status</th>
                                    <th class="kolom-tombol">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (isset($result) && $result->num_rows > 0): ?>
                                    <?php while($row = $result->fetch_assoc()): ?>
                                        <tr data-id="<?php echo $row['id']; ?>">
                                            <td><?php echo formatTanggal($row['tanggal_pesanan']); ?></td>
                                            <td><?php echo htmlspecialchars($row['nama_produk']); ?></td>
                                            <td><?php echo htmlspecialchars($row['sku']); ?></td>
                                            <td><?php echo htmlspecialchars($row['nama_toko']); ?></td>
                                            <td><?php echo htmlspecialchars($row['id_transaksi']); ?></td>
                                            <td class="kolom-angka"><?php echo formatRupiah($row['harga_jual']); ?></td>
                                            <td class="kolom-angka"><?php echo formatRupiah($row['harga_modal']); ?></td>
                                            <td class="kolom-angka"><?php echo formatRupiah($row['harga_jual'] - $row['harga_modal']); ?></td>
                                            <td><?php echo htmlspecialchars($row['metode_pembayaran']); ?></td>
                                            <td class="kolom-tombol">
                                                <?php if ($row['status_konfirmasi'] == 1): ?>
                                                <button class="btn btn-sm btn-success btn-konfirmasi" data-id="<?php echo $row['id']; ?>" data-status="0" title="Klik untuk mengubah status menjadi Belum Konfirmasi">
                                                    <i class="fas fa-check-circle"></i>
                                                </button>
                                                <?php else: ?>
                                                <button class="btn btn-sm btn-danger btn-konfirmasi" data-id="<?php echo $row['id']; ?>" data-status="1" title="Klik untuk mengubah status menjadi Konfirmasi">
                                                    <i class="fas fa-times-circle"></i> 
                                                </button>
                                                <?php endif; ?>
                                            </td>
                                            <td class="kolom-tombol">
                                                <div class="d-flex gap-2">
                                                    <button class="btn btn-warning btn-sm d-flex align-items-center justify-content-center" 
                                                            data-bs-toggle="modal" 
                                                            data-bs-target="#editModal"
                                                            data-id="<?php echo $row['id']; ?>"
                                                            data-tanggal="<?php echo $row['tanggal_pesanan']; ?>"
                                                            data-nama-produk="<?php echo htmlspecialchars($row['nama_produk']); ?>"
                                                            data-sku="<?php echo htmlspecialchars($row['sku']); ?>"
                                                            data-nama-toko="<?php echo htmlspecialchars($row['nama_toko']); ?>"
                                                            data-id-transaksi="<?php echo htmlspecialchars($row['id_transaksi']); ?>"
                                                            data-harga-jual="<?php echo $row['harga_jual']; ?>"
                                                            data-harga-modal="<?php echo $row['harga_modal']; ?>"
                                                            data-metode="<?php echo $row['metode_pembayaran']; ?>"
                                                            data-status-konfirmasi="<?php echo $row['status_konfirmasi']; ?>">
                                                        <i class="fa-solid fa-pen-to-square"></i>Edit
                                                    </button>
                                                    <button class="btn btn-danger btn-sm d-flex align-items-center justify-content-center btn-hapus"
                                                            data-id="<?php echo $row['id']; ?>">
                                                        <i class="fa-solid fa-trash"></i>Hapus
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr><td colspan="11" class="text-center">Belum ada data penjualan.</td></tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form id="editFormAjax" method="POST">
                    <input type="hidden" name="form_type" value="api_edit_penjualan">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Penjualan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="nav nav-tabs" id="myTab" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link active" id="info-dasar-tab" data-bs-toggle="tab" data-bs-target="#info-dasar" type="button" role="tab" aria-controls="info-dasar" aria-selected="true">Info Dasar</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="harga-tab" data-bs-toggle="tab" data-bs-target="#harga" type="button" role="tab" aria-controls="harga" aria-selected="false">Harga & Biaya</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="detail-tab" data-bs-toggle="tab" data-bs-target="#detail" type="button" role="tab" aria-controls="detail" aria-selected="false">Detail Tambahan</button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="status-tab" data-bs-toggle="tab" data-bs-target="#status" type="button" role="tab" aria-controls="status" aria-selected="false">Status</button>
                            </li>
                        </ul>
                        <div class="tab-content mt-3" id="myTabContent">
                            <div class="tab-pane fade show active" id="info-dasar" role="tabpanel" aria-labelledby="info-dasar-tab">
                                <div class="mb-3">
                                    <label for="edit_tanggal" class="form-label">Tanggal Pesanan</label>
                                    <input type="date" class="form-control" id="edit_tanggal" name="edit_tanggal">
                                </div>
                                <div class="mb-3">
                                    <label for="edit_nama_produk" class="form-label">Nama Produk</label>
                                    <input type="text" class="form-control" id="edit_nama_produk" name="edit_nama_produk">
                                </div>
                            </div>
                            <div class="tab-pane fade" id="harga" role="tabpanel" aria-labelledby="harga-tab">
                                <div class="mb-3">
                                    <label for="edit_harga_jual" class="form-label">Harga Jual (Rp)</label>
                                    <input type="number" step="any" class="form-control" id="edit_harga_jual" name="edit_harga_jual">
                                </div>
                                <div class="mb-3">
                                    <label for="edit_harga_modal" class="form-label">Harga Modal (Rp)</label>
                                    <input type="number" step="any" class="form-control" id="edit_harga_modal" name="edit_harga_modal">
                                </div>
                            </div>
                            <div class="tab-pane fade" id="detail" role="tabpanel" aria-labelledby="detail-tab">
                                <div class="mb-3">
                                    <label for="edit_sku" class="form-label">Kode SKU</label>
                                    <input type="text" class="form-control" id="edit_sku" name="edit_sku">
                                </div>
                                <div class="mb-3">
                                    <label for="edit_nama_toko" class="form-label">Nama Toko</label>
                                    <input type="text" class="form-control" id="edit_nama_toko" name="edit_nama_toko">
                                </div>
                                <div class="mb-3">
                                    <label for="edit_id_transaksi" class="form-label">ID Transaksi / Resi</label>
                                    <input type="text" class="form-control" id="edit_id_transaksi" name="edit_id_transaksi">
                                </div>
                                <div class="mb-3">
                                    <label for="edit_metode_pembayaran" class="form-label">Metode Pembayaran</label>
                                    <select class="form-control" id="edit_metode_pembayaran" name="edit_metode_pembayaran">
                                        <option value="COD">COD</option>
                                        <option value="Non-COD">Non-COD</option>
                                    </select>
                                </div>
                            </div>
                            <div class="tab-pane fade" id="status" role="tabpanel" aria-labelledby="status-tab">
                                <div class="mb-3">
                                    <label for="edit_status_konfirmasi" class="form-label">Status Konfirmasi</label>
                                    <select class="form-control" id="edit_status_konfirmasi" name="edit_status_konfirmasi">
                                        <option value="0">Belum Konfirmasi</option>
                                        <option value="1">Konfirmasi</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                    </div>
                </form>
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
        document.addEventListener('DOMContentLoaded', function() {
            
            // Fungsi format tanggal
            function formatDate(dateString) {
                const date = new Date(dateString);
                const options = { day: 'numeric', month: 'short', year: 'numeric' };
                return date.toLocaleDateString('id-ID', options);
            }
            
            // --- EVENT DELEGATION: SATU LISTENER UNTUK SEMUA TOMBOL DI TABEL ---
            document.querySelector('tbody').addEventListener('click', function(event) {
                
                // Logika untuk tombol Konfirmasi
                if (event.target.closest('.btn-konfirmasi')) {
                    const button = event.target.closest('.btn-konfirmasi');
                    const id = button.getAttribute('data-id');
                    const newStatus = button.getAttribute('data-status');
                    const formData = new FormData();
                    formData.append('action', 'api_update_status');
                    formData.append('id', id);
                    formData.append('new_status', newStatus);
                    fetch('laporan_penjualan.php', { method: 'POST', body: formData })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            if (newStatus === '1') {
                                button.classList.remove('btn-danger');
                                button.classList.add('btn-success');
                                button.setAttribute('data-status', '0');
                                button.innerHTML = '<i class="fas fa-check-circle"></i>';
                            } else {
                                button.classList.remove('btn-success');
                                button.classList.add('btn-danger');
                                button.setAttribute('data-status', '1');
                                button.innerHTML = '<i class="fas fa-times-circle"></i>';
                            }
                        }
                    });
                }
                
                // Logika untuk tombol Hapus
                if (event.target.closest('.btn-hapus')) {
                    if (confirm('Apakah Anda yakin ingin menghapus data ini?')) {
                        const button = event.target.closest('.btn-hapus');
                        const rowElement = button.closest('tr');
                        const id = rowElement.getAttribute('data-id');
                        const formData = new FormData();
                        formData.append('action', 'api_hapus');
                        formData.append('id', id);
                        fetch('laporan_penjualan.php', { method: 'POST', body: formData })
                        .then(response => response.json())
                        .then(data => {
                            if (data.success) {
                                rowElement.remove();
                            }
                        });
                    }
                }
                
                // Logika untuk mengisi modal Edit
                if (event.target.closest('[data-bs-target="#editModal"]')) {
                    const button = event.target.closest('[data-bs-target="#editModal"]');
                    const modal = document.getElementById('editModal');
                    
                    modal.querySelector('#edit_id').value = button.getAttribute('data-id');
                    modal.querySelector('#edit_tanggal').value = button.getAttribute('data-tanggal');
                    modal.querySelector('#edit_nama_produk').value = button.getAttribute('data-nama-produk');
                    modal.querySelector('#edit_sku').value = button.getAttribute('data-sku');
                    modal.querySelector('#edit_nama_toko').value = button.getAttribute('data-nama-toko');
                    modal.querySelector('#edit_id_transaksi').value = button.getAttribute('data-id-transaksi');
                    modal.querySelector('#edit_harga_jual').value = button.getAttribute('data-harga-jual');
                    modal.querySelector('#edit_harga_modal').value = button.getAttribute('data-harga-modal');
                    modal.querySelector('#edit_metode_pembayaran').value = button.getAttribute('data-metode');
                    modal.querySelector('#edit_status_konfirmasi').value = button.getAttribute('data-status-konfirmasi');
                }
            });

            // --- SKRIP UNTUK FORM PENCARIAN & EDIT AJAX ---
            
            // Pencarian AJAX
            document.getElementById('searchForm').addEventListener('submit', function(event) {
                event.preventDefault();
                const form = this;
                const formData = new FormData(form);
                formData.append('action', 'api_search_data');
                // Gabungkan filter dari URL (jika ada) ke dalam form data
                const urlParams = new URLSearchParams(window.location.search);
                urlParams.forEach((value, key) => {
                    if (!formData.has(key)) {
                        formData.append(key, value);
                    }
                });

                fetch('laporan_penjualan.php', { method: 'POST', body: formData })
                .then(response => response.json())
                .then(data => {
                    const tbody = document.querySelector('tbody');
                    tbody.innerHTML = ''; // Kosongkan isi tabel

                    if (data.success && data.data.length > 0) {
                        data.data.forEach(row => {
                            const tr = document.createElement('tr');
                            tr.setAttribute('data-id', row.id);
                            
                            tr.innerHTML = `
                                <td>${row.formatted_tanggal}</td>
                                <td>${row.nama_produk}</td>
                                <td>${row.sku}</td>
                                <td>${row.nama_toko}</td>
                                <td>${row.id_transaksi}</td>
                                <td class="kolom-angka">${row.formatted_harga_jual}</td>
                                <td class="kolom-angka">${row.formatted_harga_modal}</td>
                                <td class="kolom-angka">${row.formatted_keuntungan}</td>
                                <td>${row.metode_pembayaran}</td>
                                <td class="kolom-tombol">
                                    ${row.status_konfirmasi == 1
                                        ? `<button class="btn btn-sm btn-success btn-konfirmasi" data-id="${row.id}" data-status="0" title="Klik untuk mengubah status menjadi Belum Konfirmasi"><i class="fas fa-check-circle"></i></button>`
                                        : `<button class="btn btn-sm btn-danger btn-konfirmasi" data-id="${row.id}" data-status="1" title="Klik untuk mengubah status menjadi Konfirmasi"><i class="fas fa-times-circle"></i></button>`
                                    }
                                </td>
                                <td class="kolom-tombol">
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-warning btn-sm d-flex align-items-center justify-content-center" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal"
                                                data-id="${row.id}"
                                                data-tanggal="${row.tanggal_pesanan}"
                                                data-nama-produk="${row.nama_produk}"
                                                data-sku="${row.sku}"
                                                data-nama-toko="${row.nama_toko}"
                                                data-id-transaksi="${row.id_transaksi}"
                                                data-harga-jual="${row.harga_jual}"
                                                data-harga-modal="${row.harga_modal}"
                                                data-metode="${row.metode_pembayaran}"
                                                data-status-konfirmasi="${row.status_konfirmasi}">
                                            <i class="fa-solid fa-pen-to-square"></i>Edit
                                        </button>
                                        <button class="btn btn-danger btn-sm d-flex align-items-center justify-content-center btn-hapus" data-id="${row.id}">
                                            <i class="fa-solid fa-trash"></i>Hapus
                                        </button>
                                    </div>
                                </td>
                            `;
                            tbody.appendChild(tr);
                        });
                    } else {
                        tbody.innerHTML = '<tr><td colspan="11" class="text-center">Tidak ada data ditemukan.</td></tr>';
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat berkomunikasi dengan server.');
                });
            });

            // Submit form Edit AJAX
            document.getElementById('editFormAjax').addEventListener('submit', function(event) {
                event.preventDefault();
                const form = this;
                const formData = new FormData(form);
                formData.set('action', 'api_edit_penjualan');

                fetch('laporan_penjualan.php', { method: 'POST', body: formData })
                .then(response => {
                    if (!response.ok) {
                        throw new Error('Network response was not ok');
                    }
                    return response.json();
                })
                .then(data => {
                    if (data.success) {
                        alert('Data berhasil diperbarui!');
                        const modal = bootstrap.Modal.getInstance(document.getElementById('editModal'));
                        modal.hide();

                        // Perbarui baris tabel yang diedit
                        const updatedRow = document.querySelector(`tr[data-id="${data.data.id}"]`);
                        if (updatedRow) {
                            updatedRow.innerHTML = `
                                <td>${data.data.formatted_tanggal}</td>
                                <td>${data.data.nama_produk}</td>
                                <td>${data.data.sku}</td>
                                <td>${data.data.nama_toko}</td>
                                <td>${data.data.id_transaksi}</td>
                                <td class="kolom-angka">${data.data.formatted_harga_jual}</td>
                                <td class="kolom-angka">${data.data.formatted_harga_modal}</td>
                                <td class="kolom-angka">${data.data.formatted_keuntungan}</td>
                                <td>${data.data.metode_pembayaran}</td>
                                <td class="kolom-tombol">
                                    ${data.data.status_konfirmasi == 1
                                        ? `<button class="btn btn-sm btn-success btn-konfirmasi" data-id="${data.data.id}" data-status="0" title="Klik untuk mengubah status menjadi Belum Konfirmasi"><i class="fas fa-check-circle"></i></button>`
                                        : `<button class="btn btn-sm btn-danger btn-konfirmasi" data-id="${data.data.id}" data-status="1" title="Klik untuk mengubah status menjadi Konfirmasi"><i class="fas fa-times-circle"></i></button>`
                                    }
                                </td>
                                <td class="kolom-tombol">
                                    <div class="d-flex gap-2">
                                        <button class="btn btn-warning btn-sm d-flex align-items-center justify-content-center" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editModal"
                                                data-id="${data.data.id}"
                                                data-tanggal="${data.data.tanggal_pesanan}"
                                                data-nama-produk="${data.data.nama_produk}"
                                                data-sku="${data.data.sku}"
                                                data-nama-toko="${data.data.nama_toko}"
                                                data-id-transaksi="${data.data.id_transaksi}"
                                                data-harga-jual="${data.data.harga_jual}"
                                                data-harga-modal="${data.data.harga_modal}"
                                                data-metode="${data.data.metode_pembayaran}"
                                                data-status-konfirmasi="${data.data.status_konfirmasi}">
                                            <i class="fa-solid fa-pen-to-square"></i>Edit
                                        </button>
                                        <button class="btn btn-danger btn-sm d-flex align-items-center justify-content-center btn-hapus" data-id="${data.data.id}">
                                            <i class="fa-solid fa-trash"></i>Hapus
                                        </button>
                                    </div>
                                </td>
                            `;
                        }
                    } else {
                        alert('Gagal memperbarui data: ' + (data.error || 'Terjadi kesalahan tidak diketahui.'));
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('Terjadi kesalahan saat berkomunikasi dengan server. Silakan coba lagi.');
                });
            });

            // Sidebar toggle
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