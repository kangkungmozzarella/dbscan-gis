<?php
include '../../config_user/auth.php';
include '../../config/koneksi.php';

// Cek apakah ada data history
$count_query = "SELECT COUNT(*) as total FROM tbl_clustering_history";
$count_result = mysqli_query($koneksi, $count_query);
$count_data = mysqli_fetch_assoc($count_result);

if ($count_data['total'] == 0) {
    $_SESSION['error'] = 'Tidak ada history yang dapat dihapus!';
    header('Location: index.php');
    exit;
}

// Hapus semua data history
$delete_query = "DELETE FROM tbl_clustering_history";
$delete_result = mysqli_query($koneksi, $delete_query);

if ($delete_result) {
    $deleted_count = mysqli_affected_rows($koneksi);
    $_SESSION['success'] = "Berhasil menghapus {$deleted_count} history clustering!";
} else {
    $_SESSION['error'] = 'Gagal menghapus history: ' . mysqli_error($koneksi);
}

// Reset auto increment ID (opsional, untuk membersihkan urutan ID)
$reset_query = "ALTER TABLE tbl_clustering_history AUTO_INCREMENT = 1";
mysqli_query($koneksi, $reset_query);

// Redirect kembali ke halaman index
header('Location: index.php');
exit;
?>