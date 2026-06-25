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
    header("Location: add.php");
    exit();
}

// Begin transaction
mysqli_begin_transaction($koneksi);

try {
    // Check if data combination (provinsi + tahun) already exists
    $check_query = "SELECT id FROM tbl_dataset WHERE provinsi = ? AND tahun = ?";
    $stmt_check = mysqli_prepare($koneksi, $check_query);
    mysqli_stmt_bind_param($stmt_check, "si", $provinsi, $tahun);
    mysqli_stmt_execute($stmt_check);
    mysqli_stmt_store_result($stmt_check);
    
    if (mysqli_stmt_num_rows($stmt_check) > 0) {
        mysqli_stmt_close($stmt_check);
        throw new Exception("Data untuk provinsi '$provinsi' tahun $tahun sudah ada!");
    }
    mysqli_stmt_close($stmt_check);
    
    // Insert data dataset
    $query = "INSERT INTO tbl_dataset 
              (provinsi, latitude, longitude, tahun, jumlah_penduduk_ribu, 
               laju_pertumbuhan_penduduk_per_tahun_persen, persentase_penduduk, 
               kepadatan_penduduk_per_km2, rasio_jenis_kelamin, created_at) 
              VALUES 
              (?, ?, ?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)";
              
    $stmt = mysqli_prepare($koneksi, $query);
    
    if (!$stmt) {
        throw new Exception("Error preparing statement: " . mysqli_error($koneksi));
    }
    
    mysqli_stmt_bind_param($stmt, "sddiddddd", 
        $provinsi, 
        $latitude, 
        $longitude, 
        $tahun,
        $jumlah_penduduk_ribu,
        $laju_pertumbuhan_penduduk_per_tahun_persen,
        $persentase_penduduk,
        $kepadatan_penduduk_per_km2,
        $rasio_jenis_kelamin
    );
    
    $result = mysqli_stmt_execute($stmt);
    
    if (!$result) {
        throw new Exception("Error executing query: " . mysqli_stmt_error($stmt));
    }
    
    // Get id_dataset yang baru saja diinsert
    $id_dataset = mysqli_insert_id($koneksi);
    
    // Debug log
    error_log("Dataset berhasil ditambahkan dengan ID: " . $id_dataset);
    error_log("Provinsi: " . $provinsi . ", Tahun: " . $tahun);
    
    // Commit transaksi jika semua berhasil
    mysqli_commit($koneksi);
    mysqli_stmt_close($stmt);
    
    // Set success message
    $_SESSION['success'] = "Data demografis $provinsi tahun $tahun berhasil ditambahkan!";
    
    // Redirect ke halaman index dengan pesan sukses
    header("Location: index.php");
    exit();
    
} catch (Exception $e) {
    // Rollback jika terjadi error
    mysqli_rollback($koneksi);
    
    // Set error message
    $_SESSION['error'] = "Gagal menambahkan data: " . $e->getMessage();
    
    // Log error for debugging
    error_log("Error in add_act.php: " . $e->getMessage());
    
    // Redirect back to add form
    header("Location: add.php");
    exit();
}

// Tutup koneksi
mysqli_close($koneksi);
?>