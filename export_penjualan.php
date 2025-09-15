<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// --- BAGIAN UNTUK MEMUAT LIBRARY HARUS ADA DI SINI ---
// Pindahkan 'require' dan 'use' ke atas agar tidak ada error sintaks
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// ---------------------------------------------------

$user_id = $_SESSION['user_id'];
$bulan_filter = $_GET['bulan'] ?? '';
$tahun_filter = $_GET['tahun'] ?? '';
$toko_filter = $_GET['toko'] ?? '';
$format = $_GET['format'] ?? 'csv'; // Default format adalah CSV

// Siapkan query SQL
$params_type = 'i';
$params_vars = [&$user_id];
$sql = "SELECT tanggal_pesanan, nama_produk, sku, nama_toko, id_transaksi, harga_jual, harga_modal, (harga_jual - harga_modal) AS keuntungan, metode_pembayaran FROM penjualan WHERE user_id = ?";

if (!empty($bulan_filter) && !empty($tahun_filter)) {
    $sql .= " AND YEAR(tanggal_pesanan) = ? AND MONTH(tanggal_pesanan) = ?";
    $params_type .= "ii";
    $params_vars[] = &$tahun_filter;
    $params_vars[] = &$bulan_filter;
}

if (!empty($toko_filter)) {
    $sql .= " AND nama_toko = ?";
    $params_type .= "s";
    $params_vars[] = &$toko_filter;
}
$sql .= " ORDER BY tanggal_pesanan DESC";

$stmt = $conn->prepare($sql);
call_user_func_array([$stmt, 'bind_param'], array_merge([$params_type], $params_vars));
$stmt->execute();
$result = $stmt->get_result();

$data_to_export = [];
while ($row = $result->fetch_assoc()) {
    $data_to_export[] = $row;
}
$stmt->close();

if ($format == 'csv') {
    $filename = "laporan_penjualan_" . date('Y-m-d_H-i-s') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    $header = ['Tanggal', 'Nama Produk', 'SKU', 'Nama Toko', 'ID Transaksi', 'Harga Jual (Rp)', 'Harga Modal (Rp)', 'Keuntungan (Rp)', 'Metode Pembayaran'];
    fputcsv($output, $header);

    foreach ($data_to_export as $row) {
        fputcsv($output, array_values($row));
    }

    fclose($output);
} elseif ($format == 'xlsx') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Laporan Penjualan');

    $header = ['Tanggal', 'Nama Produk', 'SKU', 'Nama Toko', 'ID Transaksi', 'Harga Jual (Rp)', 'Harga Modal (Rp)', 'Keuntungan (Rp)', 'Metode Pembayaran'];
    $sheet->fromArray($header, NULL, 'A1');

    $row_num = 2;
    foreach ($data_to_export as $row) {
        $sheet->fromArray($row, NULL, 'A' . $row_num);
        $row_num++;
    }

    $writer = new Xlsx($spreadsheet);
    $filename = "laporan_penjualan_" . date('Y-m-d_H-i-s') . ".xlsx";

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
}

exit();
?>