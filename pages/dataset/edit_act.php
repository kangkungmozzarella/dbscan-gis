<?php
include '../../config/auth.php';
include '../../config/koneksi.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

// Check if form is submitted via POST
if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header("Location: index.php");
    exit();
}

// Tangkap data dari form
$id = $_POST['id'];
$provinsi = trim($_POST['provinsi']);
$latitude = $_POST['latitude'];
$longitude = $_POST['longitude'];
$tahun = $_POST['tahun'];
$jumlah_penduduk_ribu = $_POST['jumlah_penduduk_ribu'];
$laju_pertumbuhan_penduduk_per_tahun_persen = $_POST['laju_pertumbuhan_penduduk_per_tahun_persen'];
$persentase_penduduk = $_POST['persentase_penduduk'];
$kepadatan_penduduk_per_km2 = $_POST['kepadatan_penduduk_per_km2'];
$rasio_jenis_kelamin = $_POST['rasio_jenis_kelamin'];

// Validasi data
$errors = array();

// Validasi required fields
if (empty($provinsi)) $errors[] = "Nama provinsi tidak boleh kosong";
if (empty($tahun)) $errors[] = "Tahun tidak boleh kosong";
if ($latitude < -90 || $latitude > 90) $errors[] = "Latitude harus antara -90 sampai 90";
if ($longitude < -180 || $longitude > 180) $errors[] = "Longitude harus antara -180 sampai 180";
if ($tahun < 2020 || $tahun > 2025) $errors[] = "Tahun harus antara 2020-2025";

// Validasi angka tidak boleh negatif untuk beberapa field
if ($jumlah_penduduk_ribu < 0) $errors[] = "Jumlah penduduk tidak boleh negatif";
if ($kepadatan_penduduk_per_km2 < 0) $errors[] = "Kepadatan penduduk tidak boleh negatif";
if ($rasio_jenis_kelamin < 0) $errors[] = "Rasio jenis kelamin tidak boleh negatif";

// Jika ada error, redirect dengan pesan error
if (!empty($errors)) {
    $_SESSION['error'] = implode(', ', $errors);
    header("Location: edit.php?id=$id");
    exit();
}

// Begin transaction
mysqli_begin_transaction($koneksi);

try {
    // Ambil nama provinsi lama (sebelum diedit) untuk sinkronisasi lat/long ke tahun lain
    $old_query = "SELECT provinsi FROM tbl_dataset WHERE id = ?";
    $stmt_old = mysqli_prepare($koneksi, $old_query);
    mysqli_stmt_bind_param($stmt_old, "i", $id);
    mysqli_stmt_execute($stmt_old);
    mysqli_stmt_bind_result($stmt_old, $old_provinsi);
    mysqli_stmt_fetch($stmt_old);
    mysqli_stmt_close($stmt_old);

    // Check if data combination (provinsi + tahun) already exists, excluding current record
    $check_query = "SELECT id FROM tbl_dataset WHERE provinsi = ? AND tahun = ? AND id != ?";
    $stmt_check = mysqli_prepare($koneksi, $check_query);
    mysqli_stmt_bind_param($stmt_check, "sii", $provinsi, $tahun, $id);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);
    
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        mysqli_stmt_close($stmt_check);
        throw new Exception("Data untuk provinsi '$provinsi' tahun $tahun sudah ada!");
    }
    mysqli_stmt_close($stmt_check);
    
    // Update data dataset
    $query = "UPDATE tbl_dataset 
              SET provinsi = ?, 
                  latitude = ?, 
                  longitude = ?, 
                  tahun = ?,
                  jumlah_penduduk_ribu = ?,
                  laju_pertumbuhan_penduduk_per_tahun_persen = ?,
                  persentase_penduduk = ?,
                  kepadatan_penduduk_per_km2 = ?,
                  rasio_jenis_kelamin = ?,
                  updated_at = CURRENT_TIMESTAMP
              WHERE id = ?";
              
    $stmt = mysqli_prepare($koneksi, $query);
    
    if (!$stmt) {
        throw new Exception("Error preparing statement: " . mysqli_error($koneksi));
    }
    
    mysqli_stmt_bind_param($stmt, "sddiddddii", 
        $provinsi, 
        $latitude, 
        $longitude, 
        $tahun,
        $jumlah_penduduk_ribu,
        $laju_pertumbuhan_penduduk_per_tahun_persen,
        $persentase_penduduk,
        $kepadatan_penduduk_per_km2,
        $rasio_jenis_kelamin,
        $id
    );
    
    $result = mysqli_stmt_execute($stmt);
    
    if (!$result) {
        throw new Exception("Error executing query: " . mysqli_stmt_error($stmt));
    }
    
    // Check if any row was actually updated
    if (mysqli_stmt_affected_rows($stmt) == 0) {
        throw new Exception("Tidak ada data yang diupdate. Mungkin data tidak ditemukan.");
    }

    mysqli_stmt_close($stmt);

    // Sinkronkan koordinat ke baris provinsi yang sama di tahun lain
    $sync_query = "UPDATE tbl_dataset
                   SET latitude = ?, longitude = ?, updated_at = CURRENT_TIMESTAMP
                   WHERE provinsi = ? AND id != ?";
    $stmt_sync = mysqli_prepare($koneksi, $sync_query);
    mysqli_stmt_bind_param($stmt_sync, "ddsi", $latitude, $longitude, $old_provinsi, $id);
    mysqli_stmt_execute($stmt_sync);
    $synced_rows = mysqli_stmt_affected_rows($stmt_sync);
    mysqli_stmt_close($stmt_sync);

    // Commit transaksi jika semua berhasil
    mysqli_commit($koneksi);

    // Set success message
    $_SESSION['success'] = "Data $provinsi tahun $tahun berhasil diupdate!" .
        ($synced_rows > 0 ? " Koordinat juga disinkronkan ke $synced_rows data tahun lain." : "");
    
    // Redirect ke halaman index dengan pesan sukses
    header("Location: index.php");
    exit();
    
} catch (Exception $e) {
    // Rollback jika terjadi error
    mysqli_rollback($koneksi);
    
    // Set error message
    $_SESSION['error'] = "Gagal mengupdate data: " . $e->getMessage();
    
    // Log error for debugging
    error_log("Error in edit_act.php: " . $e->getMessage());
    
    // Redirect back to edit form
    header("Location: edit.php?id=$id");
    exit();
}

// Tutup koneksi
mysqli_close($koneksi);
?>