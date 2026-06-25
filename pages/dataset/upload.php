<?php
include '../../config/auth.php';
include '../../config/koneksi.php';

// Check if form is submitted
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['csv_file'])) {
    
    $uploadDir = '../../uploads/';
    $fileName = $_FILES['csv_file']['name'];
    $fileTmp = $_FILES['csv_file']['tmp_name'];
    $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
    $replaceData = isset($_POST['replace_data']) ? true : false;
    
    // Validate file extension
    if ($fileExt != 'csv') {
        $_SESSION['error'] = 'File harus berformat CSV!';
        header("Location: index.php");
        exit();
    }
    
    // Validate file size (max 5MB)
    if ($_FILES['csv_file']['size'] > 5000000) {
        $_SESSION['error'] = 'Ukuran file terlalu besar! Maksimal 5MB.';
        header("Location: index.php");
        exit();
    }
    
    // Create uploads directory if not exists
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0777, true);
    }
    
    // Move uploaded file
    $uploadFile = $uploadDir . time() . '_' . $fileName;
    if (move_uploaded_file($fileTmp, $uploadFile)) {
        
        // Read CSV file
        $csvData = array();
        if (($handle = fopen($uploadFile, "r")) !== FALSE) {
            $row = 0;
            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                if ($row == 0) {
                    // Skip header row
                    $header = $data;
                    $row++;
                    continue;
                }
                $csvData[] = $data;
                $row++;
            }
            fclose($handle);
        }
        
        if (empty($csvData)) {
            $_SESSION['error'] = 'File CSV kosong atau tidak valid!';
            header("Location: index.php");
            exit();
        }
        
        // Validate CSV structure (should have 9 columns)
        $firstRow = $csvData[0];
        if (count($firstRow) != 9) {
            $_SESSION['error'] = 'Format CSV tidak sesuai! Harus memiliki 9 kolom.';
            header("Location: index.php");
            exit();
        }
        
        // Begin transaction
        mysqli_begin_transaction($koneksi);
        
        try {
            // If replace data is checked, delete existing data
            if ($replaceData) {
                $deleteQuery = "DELETE FROM tbl_dataset";
                if (!mysqli_query($koneksi, $deleteQuery)) {
                    throw new Exception("Gagal menghapus data lama: " . mysqli_error($koneksi));
                }
            }
            
            // Insert new data
            $successCount = 0;
            $errorCount = 0;
            $errorMessages = array();
            
            foreach ($csvData as $row) {
                // Validate required fields
                if (empty($row[0]) || empty($row[3])) { // provinsi dan tahun wajib
                    $errorCount++;
                    continue;
                }
                
                // Clean and validate data
                $provinsi = mysqli_real_escape_string($koneksi, trim($row[0]));
                $longitude = !empty($row[1]) ? floatval($row[1]) : 0;
                $latitude = !empty($row[2]) ? floatval($row[2]) : 0;
                $tahun = intval($row[3]);
                $jumlah_penduduk = !empty($row[4]) ? floatval($row[4]) : 0;
                $laju_pertumbuhan = !empty($row[5]) ? floatval($row[5]) : 0;
                $persentase_penduduk = !empty($row[6]) ? floatval($row[6]) : 0;
                $kepadatan = !empty($row[7]) ? intval($row[7]) : 0;
                $rasio_gender = !empty($row[8]) ? floatval($row[8]) : 0;
                
                // Validate year range
                if ($tahun < 2020 || $tahun > 2025) {
                    $errorCount++;
                    $errorMessages[] = "Tahun tidak valid untuk provinsi $provinsi: $tahun";
                    continue;
                }
                
                // Check if data already exists (if not replacing)
                if (!$replaceData) {
                    $checkQuery = "SELECT id FROM tbl_dataset WHERE provinsi = '$provinsi' AND tahun = $tahun";
                    $checkResult = mysqli_query($koneksi, $checkQuery);
                    if (mysqli_num_rows($checkResult) > 0) {
                        // Update existing data
                        $updateQuery = "UPDATE tbl_dataset SET 
                                       longitude = $longitude,
                                       latitude = $latitude,
                                       jumlah_penduduk_ribu = $jumlah_penduduk,
                                       laju_pertumbuhan_penduduk_per_tahun_persen = $laju_pertumbuhan,
                                       persentase_penduduk = $persentase_penduduk,
                                       kepadatan_penduduk_per_km2 = $kepadatan,
                                       rasio_jenis_kelamin = $rasio_gender,
                                       updated_at = CURRENT_TIMESTAMP
                                       WHERE provinsi = '$provinsi' AND tahun = $tahun";
                        
                        if (mysqli_query($koneksi, $updateQuery)) {
                            $successCount++;
                        } else {
                            $errorCount++;
                            $errorMessages[] = "Gagal update data $provinsi $tahun: " . mysqli_error($koneksi);
                        }
                        continue;
                    }
                }
                
                // Insert new data
                $insertQuery = "INSERT INTO tbl_dataset 
                               (provinsi, longitude, latitude, tahun, jumlah_penduduk_ribu, 
                                laju_pertumbuhan_penduduk_per_tahun_persen, persentase_penduduk, 
                                kepadatan_penduduk_per_km2, rasio_jenis_kelamin, created_at) 
                               VALUES 
                               ('$provinsi', $longitude, $latitude, $tahun, $jumlah_penduduk, 
                                $laju_pertumbuhan, $persentase_penduduk, $kepadatan, $rasio_gender, 
                                CURRENT_TIMESTAMP)";
                
                if (mysqli_query($koneksi, $insertQuery)) {
                    $successCount++;
                } else {
                    $errorCount++;
                    $errorMessages[] = "Gagal insert data $provinsi $tahun: " . mysqli_error($koneksi);
                }
            }
            
            // Commit transaction
            mysqli_commit($koneksi);
            
            // Set success message
            $message = "Upload berhasil! $successCount data berhasil diproses.";
            if ($errorCount > 0) {
                $message .= " $errorCount data gagal diproses.";
            }
            $_SESSION['success'] = $message;
            
            // Log the errors if any
            if (!empty($errorMessages)) {
                $_SESSION['upload_errors'] = $errorMessages;
            }
            
        } catch (Exception $e) {
            // Rollback transaction
            mysqli_rollback($koneksi);
            $_SESSION['error'] = 'Gagal mengupload data: ' . $e->getMessage();
        }
        
        // Delete uploaded file
        unlink($uploadFile);
        
    } else {
        $_SESSION['error'] = 'Gagal mengupload file!';
    }
    
} else {
    $_SESSION['error'] = 'File tidak valid!';
}

header("Location: index.php");
exit();
?>