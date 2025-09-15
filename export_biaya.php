<?php
session_start();
if (!isset($_SESSION['loggedin'])) {
    header("Location: login.php");
    exit;
}
include 'koneksi.php';

// Load PhpSpreadsheet library
require 'vendor/autoload.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

// Get filter parameters from the URL
$user_id = $_SESSION['user_id'];
$bulan_filter = $_GET['bulan'] ?? '';
$tahun_filter = $_GET['tahun'] ?? '';
$format = $_GET['format'] ?? 'csv'; // Default format is CSV

// Prepare SQL query with dynamic filters
$params_type = 'i';
$params_vars = [&$user_id];
$sql = "SELECT tanggal_masuk, deskripsi, jumlah FROM biaya WHERE user_id = ?";

if (!empty($bulan_filter) && !empty($tahun_filter)) {
    $sql .= " AND YEAR(tanggal_masuk) = ? AND MONTH(tanggal_masuk) = ?";
    $params_type .= "ii";
    $params_vars[] = &$tahun_filter;
    $params_vars[] = &$bulan_filter;
}
$sql .= " ORDER BY tanggal_masuk DESC";

// Execute the query
$stmt = $conn->prepare($sql);
call_user_func_array([$stmt, 'bind_param'], array_merge([$params_type], $params_vars));
$stmt->execute();
$result = $stmt->get_result();

// Fetch all data into an array
$data_to_export = [];
while ($row = $result->fetch_assoc()) {
    $data_to_export[] = $row;
}
$stmt->close();

// Check the requested format and export accordingly
if ($format == 'csv') {
    $filename = "laporan_biaya_" . date('Y-m-d_H-i-s') . ".csv";
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="' . $filename . '"');

    $output = fopen('php://output', 'w');
    $header = ['Tanggal', 'Deskripsi', 'Jumlah (Rp)'];
    fputcsv($output, $header);

    foreach ($data_to_export as $row) {
        fputcsv($output, array_values($row));
    }

    fclose($output);
} elseif ($format == 'xlsx') {
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle('Laporan Biaya');

    $header = ['Tanggal', 'Deskripsi', 'Jumlah (Rp)'];
    $sheet->fromArray($header, NULL, 'A1');

    $row_num = 2;
    foreach ($data_to_export as $row) {
        $sheet->fromArray($row, NULL, 'A' . $row_num);
        $row_num++;
    }

    $writer = new Xlsx($spreadsheet);
    $filename = "laporan_biaya_" . date('Y-m-d_H-i-s') . ".xlsx";

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Cache-Control: max-age=0');
    $writer->save('php://output');
}

exit();
?>