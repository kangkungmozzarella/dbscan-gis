<?php
include '../../config/auth.php';
include '../../config/koneksi.php';

$id = $_POST['id'];
$name = mysqli_real_escape_string($koneksi, $_POST['name']);
$username = mysqli_real_escape_string($koneksi, $_POST['username']);
$password = mysqli_real_escape_string($koneksi, $_POST['password']);
$role = mysqli_real_escape_string($koneksi, $_POST['role']);

// Jika password tidak diubah, gunakan password yang sudah ada
if (empty($password)) {
    $query = "UPDATE tbl_user SET name='$name', username='$username', role='$role' WHERE id='$id'";
} else {
    // Jika password diubah, update password juga
    $query = "UPDATE tbl_user SET name='$name', username='$username', password='$password', role='$role' WHERE id='$id'";
}

mysqli_query($koneksi, $query);
header("Location: index.php");
