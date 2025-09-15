<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

$user_id = $_SESSION['user_id'];
$pesan = '';

// --- FUNGSI HAPUS BIAYA ---
if (isset($_GET['action']) && $_GET['action'] == 'hapus' && isset($_GET['id'])) {
    $biaya_id = $_GET['id'];
    $stmt = $conn->prepare("DELETE FROM biaya WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $biaya_id, $user_id);
    if ($stmt->execute()) {
        $pesan = "<div class='alert alert-success mt-3'>Data biaya berhasil dihapus!</div>";
    } else {
        $pesan = "<div class='alert alert-danger mt-3'>Error: " . $stmt->error . "</div>";
    }
    $stmt->close();
}

// --- FUNGSI TAMBAH & EDIT BIAYA ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['form_type']) && $_POST['form_type'] == 'edit_biaya') {
        $biaya_id = $_POST['edit_id'];
        $tanggal = $_POST['edit_tanggal'];
        $deskripsi = $_POST['edit_deskripsi'];
        $jumlah = $_POST['edit_jumlah'];
        
        $stmt = $conn->prepare("UPDATE biaya SET tanggal_masuk = ?, deskripsi = ?, jumlah = ? WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ssdis", $tanggal, $deskripsi, $jumlah, $biaya_id, $user_id);
        
        if ($stmt->execute()) {
            $pesan = "<div class='alert alert-success mt-3'>Data biaya berhasil diperbarui!</div>";
        } else {
            $pesan = "<div class='alert alert-danger mt-3'>Error: " . $stmt->error . "</div>";
        }
        $stmt->close();
    } elseif (isset($_POST['form_type']) && $_POST['form_type'] == 'tambah_biaya') {
        $tanggal = $_POST['tanggal'];
        $deskripsi = $_POST['deskripsi'];
        $jumlah = $_POST['jumlah'];

        if (!empty($tanggal) && !empty($deskripsi) && !empty($jumlah)) {
            $stmt = $conn->prepare("INSERT INTO biaya (tanggal_masuk, deskripsi, jumlah, user_id) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssdi", $tanggal, $deskripsi, $jumlah, $user_id);

            if ($stmt->execute()) {
                $pesan = "<div class='alert alert-success mt-3'>Data biaya berhasil ditambahkan!</div>";
            } else {
                $pesan = "<div class='alert alert-danger mt-3'>Error: " . $stmt->error . "</div>";
            }
            $stmt->close();
        } else {
            $pesan = "<div class='alert alert-warning mt-3'>Mohon lengkapi semua data.</div>";
        }
    }
}

// --- LOGIKA FILTER BULAN ---
$bulan_filter = $_GET['bulan'] ?? date('m');
$tahun_filter = $_GET['tahun'] ?? date('Y');

$sql = "SELECT * FROM biaya WHERE user_id = ?";
$params = ["i", &$user_id];

if ($bulan_filter && $tahun_filter) {
    $sql .= " AND YEAR(tanggal_masuk) = ? AND MONTH(tanggal_masuk) = ?";
    $params[0] .= "ii";
    $params[] = &$tahun_filter;
    $params[] = &$bulan_filter;
}

$sql .= " ORDER BY tanggal_masuk DESC";

$stmt = $conn->prepare($sql);
call_user_func_array([$stmt, 'bind_param'], $params);
$stmt->execute();
$result = $stmt->get_result();

// --- HITUNG TOTAL BIAYA & SETEL ULANG RESULT ---
$total_biaya = 0;
$result_copy = $result->fetch_all(MYSQLI_ASSOC); 
foreach ($result_copy as $row) {
    $total_biaya += $row['jumlah'];
}
$result->data_seek(0); // Setel ulang pointer ke awal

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
    <title>Laporan Biaya</title>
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
                <a href="laporan_biaya.php" class="list-group-item list-group-item-action p-3 active">Laporan Biaya</a>
                <a href="riwayat.php" class="list-group-item list-group-item-action p-3">Riwayat Keuangan</a>
                <a href="akun.php" class="list-group-item list-group-item-action p-3">Akun</a>
                <a href="logout.php" class="list-group-item list-group-item-action p-3 text-danger">Keluar</a>
            </div>
        </div>
        <div id="page-content-wrapper">
            <div class="container-fluid p-4">
            <div class="laporan-header">
                <h1 class="mt-4">Laporan Biaya</h1>
                <?php echo $pesan; ?>
</div>
<div class="card p-3 my-4 shadow-sm">
                    <form method="GET" action="laporan_biaya.php" class="row g-2 align-items-center">
                        <div class="col-md-auto">
                            <label for="bulan" class="col-form-label">Filter Bulan:</label>
                        </div>
                        <div class="col-md-3">
                            <select name="bulan" id="bulan" class="form-select">
                                <?php foreach ($bulan as $key => $val): ?>
                                    <option value="<?php echo $key; ?>" <?php echo ($key == $bulan_filter) ? 'selected' : ''; ?>>
                                        <?php echo $val; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="tahun" id="tahun" class="form-select">
                                <?php for ($y = $tahun_sekarang; $y >= $tahun_awal; $y--): ?>
                                    <option value="<?php echo $y; ?>" <?php echo ($y == $tahun_filter) ? 'selected' : ''; ?>>
                                        <?php echo $y; ?>
                                    </option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="col-md-auto">
                            <button type="submit" class="btn btn-primary">Filter</button>
                        </div>
                        <div class="dropdown">
    <button class="btn btn-success dropdown-toggle" type="button" id="dropdownMenuButton1" data-bs-toggle="dropdown" aria-expanded="false">
        Ekspor Laporan
    </button>
    <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton1">
        <li><a class="dropdown-item" href="export_biaya.php?format=csv&bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>">Ekspor CSV</a></li>
        <li><a class="dropdown-item" href="export_biaya.php?format=xlsx&bulan=<?php echo $bulan_filter; ?>&tahun=<?php echo $tahun_filter; ?>">Ekspor XLSX</a></li>
    </ul>
</div>
                    </form>
               
                </div>
                <div class="card p-3 my-4 shadow-sm text-center bg-primary text-white">
                    <h2>Laporan Biaya Bulan <?php echo $bulan[$bulan_filter]; ?> Tahun <?php echo $tahun_filter; ?></h2>
                </div>

                <div class="card p-3 my-4 shadow-sm text-center">
                    <h4>Total Biaya: Rp <?php echo number_format($total_biaya, 0, ',', '.'); ?></h4>
                </div>
               
                <div class="card p-4 mt-4 shadow-sm">
                    <h3>Tambah Biaya Baru</h3>
                    <hr>
                    <form action="laporan_biaya.php" method="POST">
                        <input type="hidden" name="form_type" value="tambah_biaya">
                        <div class="mb-3">
                            <label for="tanggal" class="form-label">Tanggal Biaya</label>
                            <input type="date" class="form-control" id="tanggal" name="tanggal" required>
                        </div>
                        <div class="mb-3">
                            <label for="deskripsi" class="form-label">Deskripsi Biaya</label>
                            <input type="text" class="form-control" id="deskripsi" name="deskripsi" placeholder="Contoh: Biaya iklan Facebook" required>
                        </div>
                        <div class="mb-3">
                            <label for="jumlah" class="form-label">Jumlah (Rp)</label>
                            <input type="number" step="any" class="form-control" id="jumlah" name="jumlah" required>
                        </div>
                        <button type="submit" class="btn btn-primary">Simpan Biaya</button>
                    </form>
                </div>
                
               

                <div class="card p-4">
                    <h3>Daftar Biaya</h3>
                    <hr>
                    <table class="table table-striped">
                        <thead>
                            <tr>
                                <th>Tanggal</th>
                                <th>Deskripsi</th>
                                <th>Jumlah</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                            <?php while($row = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo $row['tanggal_masuk']; ?></td>
                                <td><?php echo htmlspecialchars($row['deskripsi']); ?></td>
                                <td>Rp <?php echo number_format($row['jumlah']); ?></td>
                                <td>
                                    <button class="btn btn-warning btn-sm me-2" data-bs-toggle="modal" data-bs-target="#editModal" 
                                            data-id="<?php echo $row['id']; ?>"
                                            data-tanggal="<?php echo $row['tanggal_masuk']; ?>"
                                            data-deskripsi="<?php echo htmlspecialchars($row['deskripsi']); ?>"
                                            data-jumlah="<?php echo $row['jumlah']; ?>">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <a href="laporan_biaya.php?action=hapus&id=<?php echo $row['id']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('Apakah Anda yakin ingin menghapus data ini?');">
                                        <i class="fas fa-trash-alt"></i> Hapus
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                            <?php else: ?>
                            <tr><td colspan="4" class="text-center">Belum ada data biaya.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <div class="modal fade" id="editModal" tabindex="-1" aria-labelledby="editModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form action="laporan_biaya.php" method="POST">
                    <input type="hidden" name="form_type" value="edit_biaya">
                    <input type="hidden" name="edit_id" id="edit_id">
                    <div class="modal-header">
                        <h5 class="modal-title" id="editModalLabel">Edit Biaya</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="edit_tanggal" class="form-label">Tanggal Biaya</label>
                            <input type="date" class="form-control" id="edit_tanggal" name="edit_tanggal" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_deskripsi" class="form-label">Deskripsi Biaya</label>
                            <input type="text" class="form-control" id="edit_deskripsi" name="edit_deskripsi" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_jumlah" class="form-label">Jumlah (Rp)</label>
                            <input type="number" step="any" class="form-control" id="edit_jumlah" name="edit_jumlah" required>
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script> 
        // JavaScript untuk mengisi modal edit dengan data yang dipilih
        var editModal = document.getElementById('editModal');
        editModal.addEventListener('show.bs.modal', function (event) {
            var button = event.relatedTarget;
            var id = button.getAttribute('data-id');
            var tanggal = button.getAttribute('data-tanggal');
            var deskripsi = button.getAttribute('data-deskripsi');
            var jumlah = button.getAttribute('data-jumlah');

            var modalIdInput = editModal.querySelector('#edit_id');
            var modalTanggalInput = editModal.querySelector('#edit_tanggal');
            var modalDeskripsiInput = editModal.querySelector('#edit_deskripsi');
            var modalJumlahInput = editModal.querySelector('#edit_jumlah');

            modalIdInput.value = id;
            modalTanggalInput.value = tanggal;
            modalDeskripsiInput.value = deskripsi;
            modalJumlahInput.value = jumlah;
        });
    </script>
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