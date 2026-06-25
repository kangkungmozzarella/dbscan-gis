<?php
include '../../config_user/auth.php';
include '../../config/koneksi.php';

// Validasi parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'ID history tidak valid!';
    header('Location: index.php');
    exit;
}

$id = (int)$_GET['id'];

// Ambil data history sebelum dihapus untuk konfirmasi
$check_query = "SELECT tahun, eps, min_samples FROM tbl_clustering_history WHERE id = '$id'";
$check_result = mysqli_query($koneksi, $check_query);

if (!$check_result || mysqli_num_rows($check_result) == 0) {
    $_SESSION['error'] = 'Data history tidak ditemukan!';
    header('Location: index.php');
    exit;
}

$history_data = mysqli_fetch_assoc($check_result);

// Hapus data history
$delete_query = "DELETE FROM tbl_clustering_history WHERE id = '$id'";
$delete_result = mysqli_query($koneksi, $delete_query);

if ($delete_result) {
    $_SESSION['success'] = "History clustering tahun {$history_data['tahun']} (ε={$history_data['eps']}, min_samples={$history_data['min_samples']}) berhasil dihapus!";
} else {
    $_SESSION['error'] = 'Gagal menghapus history: ' . mysqli_error($koneksi);
}

// Redirect kembali ke halaman index
header('Location: index.php');
exit;
?>