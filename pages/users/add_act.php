<?php
include '../../config/auth.php';
include '../../config/koneksi.php';

// Tangkap input dari form
$name = $_POST['name'];
$username = $_POST['username'];
$password = $_POST['password'];
$role = $_POST['role'];

// Insert data ke database dengan prepared statement
$stmt = $koneksi->prepare("INSERT INTO tbl_user (name, username, password, role) VALUES (?, ?, ?, ?)");
$stmt->bind_param("ssss", $name, $username, $password, $role);

if ($stmt->execute()) {
    // Redirect ke index.php setelah berhasil menambahkan user
    header("location:index.php?alert=added");
} else {
    // Jika terjadi error
    echo "Error: " . $stmt->error;
}

$stmt->close();
$koneksi->close();
