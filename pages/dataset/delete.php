<?php
include '../../config/auth.php';
include '../../config/koneksi.php';

// Check if user is logged in
if (!isset($_SESSION['username'])) {
    header("Location: ../../index.php");
    exit();
}

if (isset($_GET['id'])) {
    $id = $_GET['id'];
    
    // Validate that id is a number
    if (!is_numeric($id)) {
        $_SESSION['error'] = "ID tidak valid!";
        header("Location: index.php");
        exit();
    }

    // Begin transaction
    mysqli_begin_transaction($koneksi);

    try {
        // First, get the data to show in success message
        $get_query = "SELECT provinsi, tahun FROM tbl_dataset WHERE id = ?";
        $stmt_get = mysqli_prepare($koneksi, $get_query);
        mysqli_stmt_bind_param($stmt_get, "i", $id);
        mysqli_stmt_execute($stmt_get);
        $result = mysqli_stmt_get_result($stmt_get);
        $data = mysqli_fetch_assoc($result);
        
        if (!$data) {
            mysqli_stmt_close($stmt_get);
            throw new Exception("Data tidak ditemukan!");
        }
        
        $provinsi = $data['provinsi'];
        $tahun = $data['tahun'];
        mysqli_stmt_close($stmt_get);

        // Delete data from tbl_dataset
        $query_delete = "DELETE FROM tbl_dataset WHERE id = ?";
        $stmt_delete = mysqli_prepare($koneksi, $query_delete);
        mysqli_stmt_bind_param($stmt_delete, "i", $id);
        $result = mysqli_stmt_execute($stmt_delete);
        
        if (!$result) {
            throw new Exception("Gagal menghapus data: " . mysqli_stmt_error($stmt_delete));
        }
        
        // Check if any row was actually deleted
        if (mysqli_stmt_affected_rows($stmt_delete) == 0) {
            throw new Exception("Data tidak ditemukan atau sudah terhapus!");
        }

        // Commit transaction if all successful
        mysqli_commit($koneksi);
        mysqli_stmt_close($stmt_delete);
        
        // Set success message
        $_SESSION['success'] = "Data $provinsi tahun $tahun berhasil dihapus!";
        
        // Log the deletion
        error_log("Dataset deleted: ID=$id, Provinsi=$provinsi, Tahun=$tahun, User=" . $_SESSION['username']);

        // Redirect to index page with success message
        header("Location: index.php");
        exit();
        
    } catch (Exception $e) {
        // Rollback if error occurs
        mysqli_rollback($koneksi);
        
        // Set error message
        $_SESSION['error'] = "Gagal menghapus data: " . $e->getMessage();
        
        // Log error for debugging
        error_log("Error in delete.php: " . $e->getMessage());
        
        // Close statements if they exist
        if (isset($stmt_get)) mysqli_stmt_close($stmt_get);
        if (isset($stmt_delete)) mysqli_stmt_close($stmt_delete);
        
        // Redirect back to index
        header("Location: index.php");
        exit();
    }

    // Close connection
    mysqli_close($koneksi);
    
} else {
    // No ID provided, redirect to index
    $_SESSION['error'] = "ID data tidak ditemukan!";
    header("Location: index.php");
    exit();
}
?>