<?php
include '../../config_user/auth.php';
include '../layout/headers.php';
include '../layout/sidebars.php'; 
include '../../config/koneksi.php';
include 'pola_helper.php';

// Tambahkan CSS Leaflet
echo '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />';
echo '<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>';

// Validasi input
if (!isset($_POST['tahun'])) {
    $_SESSION['error'] = 'Parameter tidak lengkap!';
    header('Location: index.php');
    exit;
}

$tahun = (int)$_POST['tahun'];
$mode = ($_POST['mode'] ?? 'manual') === 'auto' ? 'auto' : 'manual';

$eps = null;
$min_samples = null;

if ($mode === 'manual') {
    if (!isset($_POST['eps']) || !isset($_POST['min_samples'])) {
        $_SESSION['error'] = 'Parameter tidak lengkap!';
        header('Location: index.php');
        exit;
    }

    $eps = (float)$_POST['eps'];
    $min_samples = (int)$_POST['min_samples'];

    // Validasi range parameter
    if ($eps < 0.1 || $eps > 5.0 || $min_samples < 2 || $min_samples > 20) {
        $_SESSION['error'] = 'Parameter di luar jangkauan yang diizinkan!';
        header('Location: index.php');
        exit;
    }
}

// Mulai waktu eksekusi
$start_time = microtime(true);
$history_id = null;
$auto_search_info = null; // diisi jika mode otomatis menemukan kombinasi 3 cluster

// Fungsi untuk normalisasi data menggunakan Min-Max Scaling
function normalizeData($data, $column) {
    $values = array_column($data, $column);
    $min_val = min($values);
    $max_val = max($values);
    
    if ($max_val == $min_val) return array_fill(0, count($values), 0.5); // Jika semua nilai sama
    
    $normalized = [];
    foreach ($values as $value) {
        $normalized[] = ($value - $min_val) / ($max_val - $min_val);
    }
    return $normalized;
}

// Fungsi untuk menghitung jarak Euclidean
function euclideanDistance($point1, $point2) {
    $sum = 0;
    for ($i = 0; $i < count($point1); $i++) {
        $sum += pow($point1[$i] - $point2[$i], 2);
    }
    return sqrt($sum);
}

// Fungsi DBSCAN yang diperbaiki
function dbscan($data, $eps, $min_samples) {
    $n = count($data);
    $labels = array_fill(0, $n, -1); // -1 = unvisited
    $cluster_id = 0;
    
    for ($i = 0; $i < $n; $i++) {
        if ($labels[$i] != -1) continue; // Sudah diproses
        
        // Cari neighbors
        $neighbors = [];
        for ($j = 0; $j < $n; $j++) {
            if (euclideanDistance($data[$i], $data[$j]) <= $eps) {
                $neighbors[] = $j;
            }
        }
        
        // Jika tidak memenuhi min_samples, tandai sebagai noise
        if (count($neighbors) < $min_samples) {
            $labels[$i] = -2; // Noise
            continue;
        }
        
        // Mulai cluster baru
        $labels[$i] = $cluster_id;
        
        // Expand cluster
        $seeds = $neighbors;
        $k = 0;
        while ($k < count($seeds)) {
            $q = $seeds[$k];
            
            // Jika noise, ubah ke border point
            if ($labels[$q] == -2) {
                $labels[$q] = $cluster_id;
            }
            
            // Jika sudah diproses, skip
            if ($labels[$q] != -1) {
                $k++;
                continue;
            }
            
            // Assign ke cluster
            $labels[$q] = $cluster_id;
            
            // Cari neighbors dari q
            $q_neighbors = [];
            for ($j = 0; $j < $n; $j++) {
                if (euclideanDistance($data[$q], $data[$j]) <= $eps) {
                    $q_neighbors[] = $j;
                }
            }
            
            // Jika q adalah core point, tambahkan neighbors ke seeds
            if (count($q_neighbors) >= $min_samples) {
                foreach ($q_neighbors as $neighbor) {
                    if (!in_array($neighbor, $seeds)) {
                        $seeds[] = $neighbor;
                    }
                }
            }
            
            $k++;
        }
        
        $cluster_id++;
    }
    
    return $labels;
}

// Fungsi untuk menghitung Davies-Bouldin Index yang diperbaiki
function calculateDBI($data, $labels) {
    $unique_labels = array_unique($labels);
    $clusters = [];
    
    // Hapus noise points (-2) dari evaluasi
    $unique_labels = array_filter($unique_labels, function($label) {
        return $label >= 0;
    });
    
    if (count($unique_labels) <= 1) return 0; // Tidak bisa dihitung jika cluster <= 1
    
    // Hitung centroid dan within-cluster scatter untuk setiap cluster
    foreach ($unique_labels as $label) {
        $cluster_points = [];
        for ($i = 0; $i < count($labels); $i++) {
            if ($labels[$i] == $label) {
                $cluster_points[] = $data[$i];
            }
        }
        
        if (empty($cluster_points)) continue;
        
        // Hitung centroid
        $centroid = array_fill(0, count($data[0]), 0);
        foreach ($cluster_points as $point) {
            for ($j = 0; $j < count($point); $j++) {
                $centroid[$j] += $point[$j];
            }
        }
        for ($j = 0; $j < count($centroid); $j++) {
            $centroid[$j] /= count($cluster_points);
        }
        
        // Hitung within-cluster scatter
        $scatter = 0;
        foreach ($cluster_points as $point) {
            $scatter += euclideanDistance($point, $centroid);
        }
        $scatter /= count($cluster_points);
        
        $clusters[$label] = [
            'centroid' => $centroid,
            'scatter' => $scatter,
            'size' => count($cluster_points)
        ];
    }
    
    if (count($clusters) <= 1) return 0;
    
    // Hitung DBI
    $dbi_sum = 0;
    foreach ($clusters as $i => $cluster_i) {
        $max_ratio = 0;
        foreach ($clusters as $j => $cluster_j) {
            if ($i != $j) {
                $centroid_distance = euclideanDistance($cluster_i['centroid'], $cluster_j['centroid']);
                if ($centroid_distance > 0) {
                    $ratio = ($cluster_i['scatter'] + $cluster_j['scatter']) / $centroid_distance;
                    $max_ratio = max($max_ratio, $ratio);
                }
            }
        }
        $dbi_sum += $max_ratio;
    }
    
    return count($clusters) > 0 ? $dbi_sum / count($clusters) : 0;
}

try {
    // Step 1: Ambil data mentah
    $query = "SELECT * FROM tbl_dataset WHERE tahun = '$tahun' ORDER BY provinsi ASC";
    $result = mysqli_query($koneksi, $query);
    
    if (!$result) {
        throw new Exception("Error fetching data: " . mysqli_error($koneksi));
    }
    
    $raw_data = [];
    $provinsi_names = [];
    
    while ($row = mysqli_fetch_assoc($result)) {
        $raw_data[] = [
            'provinsi' => $row['provinsi'],
            'jumlah_penduduk_ribu' => (float)$row['jumlah_penduduk_ribu'],
            'laju_pertumbuhan_penduduk_per_tahun_persen' => (float)$row['laju_pertumbuhan_penduduk_per_tahun_persen'],
            'persentase_penduduk' => (float)$row['persentase_penduduk'],
            'kepadatan_penduduk_per_km2' => (float)$row['kepadatan_penduduk_per_km2'],
            'rasio_jenis_kelamin' => (float)$row['rasio_jenis_kelamin'],
            'longitude' => (float)$row['longitude'],
            'latitude' => (float)$row['latitude']
        ];
        $provinsi_names[] = $row['provinsi'];
    }
    
    if (empty($raw_data)) {
        throw new Exception("Data tidak ditemukan untuk tahun $tahun");
    }
    
    // Step 2: Normalisasi data
    $columns = ['jumlah_penduduk_ribu', 'laju_pertumbuhan_penduduk_per_tahun_persen', 'persentase_penduduk', 'kepadatan_penduduk_per_km2', 'rasio_jenis_kelamin'];
    $normalized_data = [];
    
    foreach ($columns as $column) {
        $normalized_values = normalizeData($raw_data, $column);
        for ($i = 0; $i < count($raw_data); $i++) {
            $normalized_data[$i][$column] = $normalized_values[$i];
        }
    }
    
    // Siapkan data untuk clustering (hanya fitur numerik)
    $clustering_data = [];
    foreach ($normalized_data as $i => $row) {
        $clustering_data[] = array_values($row);
    }

    // Jika mode otomatis: cari kombinasi eps & min_samples yang menghasilkan tepat 3 cluster
    if ($mode === 'auto') {
        $best_combo = null;
        for ($try_eps = 0.1; $try_eps <= 3.0; $try_eps += 0.05) {
            $try_eps = round($try_eps, 2);
            for ($try_ms = 2; $try_ms <= 15; $try_ms++) {
                $try_labels = dbscan($clustering_data, $try_eps, $try_ms);
                $try_cluster_ids = [];
                foreach ($try_labels as $l) {
                    if ($l >= 0) $try_cluster_ids[$l] = true;
                }
                if (count($try_cluster_ids) == 3) {
                    $try_dbi = calculateDBI($clustering_data, $try_labels);
                    if ($best_combo === null || $try_dbi < $best_combo['dbi']) {
                        $best_combo = ['eps' => $try_eps, 'min_samples' => $try_ms, 'dbi' => $try_dbi];
                    }
                }
            }
        }

        if ($best_combo === null) {
            throw new Exception("Tidak ditemukan kombinasi parameter yang menghasilkan tepat 3 cluster untuk tahun $tahun. Silakan coba mode manual.");
        }

        $eps = $best_combo['eps'];
        $min_samples = $best_combo['min_samples'];
        $auto_search_info = $best_combo;
    }

    // Insert history record (setelah eps & min_samples final)
    $insert_history = mysqli_query($koneksi, "INSERT INTO tbl_clustering_history (tahun, eps, min_samples, status) VALUES ('$tahun', '$eps', '$min_samples', 'processing')");
    if (!$insert_history) {
        throw new Exception("Error inserting history: " . mysqli_error($koneksi));
    }
    $history_id = mysqli_insert_id($koneksi);

    // Step 3: Jalankan DBSCAN
    $cluster_labels = dbscan($clustering_data, $eps, $min_samples);
    
    // Step 4: Analisis hasil
    $unique_clusters = array_unique($cluster_labels);
    $noise_count = 0;
    $cluster_counts = [];
    
    foreach ($cluster_labels as $label) {
        if ($label == -2) {
            $noise_count++;
        } else if ($label >= 0) {
            if (!isset($cluster_counts[$label])) $cluster_counts[$label] = 0;
            $cluster_counts[$label]++;
        }
    }
    
    $total_clusters = count($cluster_counts);
    
    // Step 5: Hitung DBI
    $dbi_score = calculateDBI($clustering_data, $cluster_labels);
    
    // Step 6: Tentukan kategori cluster (Tinggi, Sedang, Rendah)
    $cluster_categories = [];
    if ($total_clusters > 0) {
        // Hitung rata-rata nilai untuk setiap cluster
        $cluster_means = [];
        foreach ($cluster_counts as $cluster_id => $count) {
            $cluster_sum = array_fill(0, 5, 0);
            $cluster_size = 0;
            
            for ($i = 0; $i < count($cluster_labels); $i++) {
                if ($cluster_labels[$i] == $cluster_id) {
                    for ($j = 0; $j < 5; $j++) {
                        $cluster_sum[$j] += $clustering_data[$i][$j];
                    }
                    $cluster_size++;
                }
            }
            
            if ($cluster_size > 0) {
                $cluster_means[$cluster_id] = array_sum($cluster_sum) / (5 * $cluster_size);
            }
        }
        
        // Urutkan cluster berdasarkan nilai rata-rata
        arsort($cluster_means);
        $sorted_clusters = array_keys($cluster_means);
        
        // Assign kategori
        $categories = ['tinggi', 'sedang', 'rendah'];
        $category_index = 0;
        foreach ($sorted_clusters as $cluster_id) {
            if ($category_index < count($categories)) {
                $cluster_categories[$cluster_id] = $categories[$category_index];
                $category_index++;
            } else {
                // Jika ada lebih dari 3 cluster, yang sisanya masuk kategori rendah
                $cluster_categories[$cluster_id] = 'rendah';
            }
        }
    }
    
    // Update history dengan hasil
    $end_time = microtime(true);
    $execution_time = round($end_time - $start_time, 2);
    
    $update_query = "UPDATE tbl_clustering_history SET 
                     dbi_score = '$dbi_score', 
                     total_clusters = '$total_clusters', 
                     noise_points = '$noise_count',
                     execution_time = '$execution_time',
                     status = 'completed',
                     updated_at = NOW()
                     WHERE id = '$history_id'";
    $update_result = mysqli_query($koneksi, $update_query);
    
    if (!$update_result) {
        throw new Exception("Error updating history: " . mysqli_error($koneksi));
    }

    // Step 7: Simpan hasil per provinsi ke tbl_cluster_result
    mysqli_query($koneksi, "DELETE FROM tbl_cluster_result WHERE history_id = '$history_id'");
    foreach ($cluster_labels as $i => $label) {
        $prov_name   = mysqli_real_escape_string($koneksi, $raw_data[$i]['provinsi']);
        $cluster_val = ($label == -2) ? -1 : ($label + 1);
        $kat_val     = ($label == -2) ? 'noise' : ($cluster_categories[$label] ?? 'rendah');
        mysqli_query($koneksi, "INSERT INTO tbl_cluster_result (history_id, provinsi, cluster_id, kategori)
                                VALUES ('$history_id', '$prov_name', '$cluster_val', '$kat_val')");
    }

} catch (Exception $e) {
    // Update status jika error (kalau history record sudah dibuat)
    if ($history_id !== null) {
        mysqli_query($koneksi, "UPDATE tbl_clustering_history SET status = 'failed' WHERE id = '$history_id'");
    }
    $_SESSION['error'] = 'Error: ' . $e->getMessage();
    header('Location: index.php');
    exit;
}
?>

<!-- Main wrapper -->
<div class="body-wrapper">
    <!-- Breadcrumb -->
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-light rounded-3 p-3">
                        <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none">Analisis DBSCAN</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Hasil Clustering Tahun <?= $tahun ?></li>
                    </ol>
                    <h4 class="fw-bold mt-2">Hasil Analisis DBSCAN - Tahun <?= $tahun ?></h4>
                </nav>
            </div>
        </div>

        <!-- Parameter Info -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card border-primary">
                    <div class="card-header bg-primary text-white">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="ti ti-settings"></i> Parameter & Hasil Clustering
                        </h5>
                    </div>
                    <div class="card-body">
                        <?php if ($mode === 'auto' && $auto_search_info): ?>
                        <div class="alert alert-success mb-3">
                            <i class="ti ti-wand"></i> <strong>Mode Otomatis:</strong> Sistem menemukan kombinasi ε = <?= $auto_search_info['eps'] ?> dan min_samples = <?= $auto_search_info['min_samples'] ?> yang menghasilkan tepat <strong>3 cluster</strong> dengan DBI terbaik (<?= number_format($auto_search_info['dbi'], 4) ?>).
                        </div>
                        <?php endif; ?>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Tahun</h6>
                                    <h3 class="text-primary"><?= $tahun ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Epsilon (ε)</h6>
                                    <h3 class="text-info"><?= $eps ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Min Samples</h6>
                                    <h3 class="text-warning"><?= $min_samples ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Total Clusters</h6>
                                    <h3 class="text-success"><?= $total_clusters ?></h3>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">DBI Score</h6>
                                    <h3 class="text-danger"><?= number_format($dbi_score, 4) ?></h3>
                                    <small class="text-muted">Waktu: <?= $execution_time ?>s</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 1: Data Awal -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <span class="badge bg-primary me-2">1</span>Data Awal Tahun <?= $tahun ?>
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Dataset demografis provinsi Indonesia yang akan digunakan untuk clustering</p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="bg-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>Provinsi</th>
                                        <th>Jumlah Penduduk (ribu)</th>
                                        <th>Laju Pertumbuhan (%)</th>
                                        <th>Persentase Penduduk (%)</th>
                                        <th>Kepadatan (per km²)</th>
                                        <th>Rasio Gender</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($raw_data as $i => $row): ?>
                                    <tr class="text-center">
                                        <td><?= $i + 1 ?></td>
                                        <td class="text-start"><?= $row['provinsi'] ?></td>
                                        <td><?= number_format($row['jumlah_penduduk_ribu'], 1) ?></td>
                                        <td><?= number_format($row['laju_pertumbuhan_penduduk_per_tahun_persen'], 2) ?></td>
                                        <td><?= number_format($row['persentase_penduduk'], 2) ?></td>
                                        <td><?= number_format($row['kepadatan_penduduk_per_km2']) ?></td>
                                        <td><?= number_format($row['rasio_jenis_kelamin'], 1) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 2: Data Normalisasi -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <span class="badge bg-info me-2">2</span>Data Setelah Normalisasi (Min-Max Scaling)
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Data telah dinormalisasi menggunakan Min-Max Scaling ke rentang [0, 1] untuk memastikan semua fitur memiliki skala yang sama</p>
                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="bg-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>Provinsi</th>
                                        <th>Jumlah Penduduk</th>
                                        <th>Laju Pertumbuhan</th>
                                        <th>Persentase Penduduk</th>
                                        <th>Kepadatan</th>
                                        <th>Rasio Gender</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($normalized_data as $i => $row): ?>
                                    <tr class="text-center">
                                        <td><?= $i + 1 ?></td>
                                        <td class="text-start"><?= $raw_data[$i]['provinsi'] ?></td>
                                        <td><?= number_format($row['jumlah_penduduk_ribu'], 4) ?></td>
                                        <td><?= number_format($row['laju_pertumbuhan_penduduk_per_tahun_persen'], 4) ?></td>
                                        <td><?= number_format($row['persentase_penduduk'], 4) ?></td>
                                        <td><?= number_format($row['kepadatan_penduduk_per_km2'], 4) ?></td>
                                        <td><?= number_format($row['rasio_jenis_kelamin'], 4) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 3: Proses Algoritma DBSCAN -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <span class="badge bg-warning me-2">3</span>Proses Algoritma DBSCAN
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Detail proses algoritma DBSCAN dengan parameter ε = <?= $eps ?> dan min_samples = <?= $min_samples ?></p>
                        
                        <!-- Proses 3.1: Identifikasi Core Points -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary">3.1. Identifikasi Core Points</h6>
                            <p class="text-muted mb-3">Mencari titik-titik yang memiliki minimal <?= $min_samples ?> tetangga dalam radius ε = <?= $eps ?></p>
                            
                            <?php
                            // Hitung core points untuk visualisasi
                            $core_points = [];
                            $neighbor_counts = [];
                            
                            for ($i = 0; $i < count($clustering_data); $i++) {
                                $neighbors = 0;
                                for ($j = 0; $j < count($clustering_data); $j++) {
                                    if (euclideanDistance($clustering_data[$i], $clustering_data[$j]) <= $eps) {
                                        $neighbors++;
                                    }
                                }
                                $neighbor_counts[$i] = $neighbors;
                                if ($neighbors >= $min_samples) {
                                    $core_points[] = $i;
                                }
                            }
                            ?>
                            
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="card bg-success text-white text-center">
                                        <div class="card-body">
                                            <h4><?= count($core_points) ?></h4>
                                            <p class="mb-0">Core Points</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-info text-white text-center">
                                        <div class="card-body">
                                            <h4><?= count($clustering_data) - count($core_points) ?></h4>
                                            <p class="mb-0">Border/Noise Points</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="card bg-primary text-white text-center">
                                        <div class="card-body">
                                            <h4><?= round($eps, 1) ?></h4>
                                            <p class="mb-0">Radius (ε)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="table-responsive mt-3">
                                <table class="table table-sm table-bordered">
                                    <thead class="bg-light">
                                        <tr class="text-center">
                                            <th>Provinsi</th>
                                            <th>Jumlah Tetangga</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($raw_data as $i => $data): ?>
                                        <tr class="text-center">
                                            <td class="text-start"><?= $data['provinsi'] ?></td>
                                            <td><?= $neighbor_counts[$i] ?></td>
                                            <td>
                                                <?php if (in_array($i, $core_points)): ?>
                                                    <span class="badge bg-success">Core Point</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Border/Noise</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        
                        <!-- Proses 3.2: Pembentukan Cluster -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary">3.2. Pembentukan Cluster</h6>
                            <p class="text-muted mb-3">Menghubungkan core points yang berdekatan untuk membentuk cluster</p>
                            
                            <div class="alert alert-info">
                                <h6 class="fw-bold">Proses Cluster Expansion:</h6>
                                <ol class="mb-0">
                                    <li>Pilih core point yang belum diproses</li>
                                    <li>Buat cluster baru dan masukkan core point tersebut</li>
                                    <li>Cari semua tetangga dalam radius ε</li>
                                    <li>Jika tetangga adalah core point, tambahkan tetangganya juga</li>
                                    <li>Ulangi hingga tidak ada core point baru yang dapat ditambahkan</li>
                                </ol>
                            </div>
                            
                            <div class="row">
                                <?php 
                                $cluster_info = [];
                                foreach ($cluster_counts as $cluster_id => $count) {
                                    $cluster_info[$cluster_id] = $count;
                                }
                                ?>
                                <?php foreach ($cluster_info as $cluster_id => $count): ?>
                                <div class="col-md-3">
                                    <div class="card border-primary">
                                        <div class="card-body text-center">
                                            <h5 class="text-primary">Cluster <?= $cluster_id + 1 ?></h5>
                                            <h4><?= $count ?> provinsi</h4>
                                            <small class="text-muted">
                                                <?= isset($cluster_categories[$cluster_id]) ? ucfirst($cluster_categories[$cluster_id]) : 'Unknown' ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        
                        <!-- Proses 3.3: Deteksi Noise -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary">3.3. Deteksi Noise Points</h6>
                            <p class="text-muted mb-3">Mengidentifikasi provinsi yang tidak masuk ke cluster manapun</p>
                            
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card bg-secondary text-white">
                                        <div class="card-body text-center">
                                            <h4><?= $noise_count ?></h4>
                                            <p class="mb-0">Noise Points Terdeteksi</p>
                                        </div>
                                    </div>
                                </div>
                               <div class="col-md-6">
    <div class="card bg-light text-dark border-secondary">
        <div class="card-body text-center">
            <h4><?= round(($noise_count / count($raw_data)) * 100, 1) ?>%</h4>
            <p class="mb-0">Persentase Noise</p>
        </div>
    </div>
</div>
                            </div>
                            
                            <?php if ($noise_count > 0): ?>
                            <div class="mt-3">
                                <h6 class="fw-bold">Provinsi Noise Points:</h6>
                                <div class="row">
                                    <?php foreach ($cluster_labels as $i => $label): ?>
                                        <?php if ($label == -2): ?>
                                        <div class="col-md-3 mb-2">
                                            <span class="badge bg-secondary fs-6"><?= $raw_data[$i]['provinsi'] ?></span>
                                        </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-success mt-3">
                                <p class="mb-0"><strong>Tidak ada noise points!</strong> Semua provinsi berhasil dikelompokkan ke dalam cluster.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 4: Hasil Clustering -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <span class="badge bg-success me-2">4</span>Hasil Clustering DBSCAN
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Hasil pengelompokan provinsi menggunakan algoritma DBSCAN dengan parameter ε = <?= $eps ?> dan min_samples = <?= $min_samples ?></p>
                        
                        <!-- Cluster Summary -->
                        <div class="row mb-4">
                            <?php 
                            $color_map = ['tinggi' => 'danger', 'sedang' => 'warning', 'rendah' => 'success'];
                            foreach (['tinggi', 'sedang', 'rendah'] as $category): 
                                $count = 0;
                                foreach ($cluster_categories as $cluster_id => $cat) {
                                    if ($cat == $category) $count += $cluster_counts[$cluster_id];
                                }
                            ?>
                            <div class="col-md-3">
                                <div class="card bg-<?= $color_map[$category] ?> text-white">
                                    <div class="card-body text-center">
                                        <h3 class="fw-bold"><?= $count ?></h3>
                                        <p class="mb-0">Cluster <?= ucfirst($category) ?></p>
                                    </div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                            <div class="col-md-3">
                                <div class="card bg-secondary text-white">
                                    <div class="card-body text-center">
                                        <h3 class="fw-bold"><?= $noise_count ?></h3>
                                        <p class="mb-0">Noise Points</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="table-responsive">
                            <table class="table table-bordered table-sm">
                                <thead class="bg-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>Provinsi</th>
                                        <th>Cluster ID</th>
                                        <th>Kategori Cluster</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    foreach ($cluster_labels as $i => $label): 
                                        if ($label == -2) {
                                            $category = 'noise';
                                            $badge_class = 'secondary';
                                            $status = 'Noise Point';
                                        } else {
                                            $category = isset($cluster_categories[$label]) ? $cluster_categories[$label] : 'unknown';
                                            $badge_class = $color_map[$category] ?? 'secondary';
                                            $status = 'Cluster Member';
                                        }
                                    ?>
                                    <tr class="text-center">
                                        <td><?= $i + 1 ?></td>
                                        <td class="text-start"><?= $raw_data[$i]['provinsi'] ?></td>
                                        <td>
                                            <?php if ($label >= 0): ?>
                                                <span class="badge bg-primary"><?= $label + 1 ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">Noise</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($category) ?></span>
                                        </td>
                                        <td><?= $status ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 5: Evaluasi Clustering - Davies-Bouldin Index -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <span class="badge bg-warning me-2">5</span>Evaluasi Clustering - Davies-Bouldin Index
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-8">
                                <p class="text-muted">Davies-Bouldin Index (DBI) digunakan untuk mengukur kualitas clustering. Semakin rendah nilai DBI, semakin baik kualitas clustering.</p>
                                <div class="alert alert-info">
                                    <h6 class="fw-bold">Interpretasi DBI:</h6>
                                    <ul class="mb-0">
                                        <li><strong>DBI < 0.5:</strong> Clustering sangat baik</li>
                                        <li><strong>0.5 ≤ DBI < 1.0:</strong> Clustering baik</li>
                                        <li><strong>1.0 ≤ DBI < 1.5:</strong> Clustering cukup</li>
                                        <li><strong>DBI ≥ 1.5:</strong> Clustering kurang baik</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="card bg-light">
                                    <div class="card-body text-center">
                                        <h2 class="fw-bold text-danger"><?= number_format($dbi_score, 6) ?></h2>
                                        <h5 class="text-muted">Davies-Bouldin Index</h5>
                                        <p class="mb-0">
                                            <?php if ($dbi_score < 0.5): ?>
                                                <span class="badge bg-success">Sangat Baik</span>
                                            <?php elseif ($dbi_score < 1.0): ?>
                                                <span class="badge bg-info">Baik</span>
                                            <?php elseif ($dbi_score < 1.5): ?>
                                                <span class="badge bg-warning">Cukup</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger">Kurang Baik</span>
                                            <?php endif; ?>
                                        </p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Step 6: Visualisasi Sebaran Cluster -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <span class="badge bg-secondary me-2">6</span>Visualisasi Sebaran Cluster
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Peta menunjukkan sebaran geografis hasil clustering demografis provinsi Indonesia tahun <?= $tahun ?></p>
                        <div id="clusterMap" style="height: 500px; border-radius: 8px;"></div>
                        
                        <!-- Legend -->
                        <div class="row mt-3">
                            <div class="col-md-12">
                                <div class="d-flex justify-content-center gap-4">
                                    <div class="d-flex align-items-center">
                                        <div class="bg-danger rounded-circle" style="width: 20px; height: 20px;"></div>
                                        <span class="ms-2">Cluster Tinggi</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-warning rounded-circle" style="width: 20px; height: 20px;"></div>
                                        <span class="ms-2">Cluster Sedang</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <div class="bg-success rounded-circle" style="width: 20px; height: 20px;"></div>
                                        <span class="ms-2">Cluster Rendah</span>
                                    </div>
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle" style="width: 20px; height: 20px; background-color: gray;"></div>
                                        <span class="ms-2">Noise Points</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?= render_pola_pulau_section($raw_data, $cluster_labels, $cluster_categories, $tahun) ?>

        <!-- Navigation -->
        <div class="row mt-4">
            <div class="col-lg-12 text-center">
                <a href="index.php" class="btn btn-primary px-4">
                    <i class="ti ti-arrow-left"></i> Kembali ke Analisis
                </a>
                <button onclick="window.print()" class="btn btn-secondary px-4">
                    <i class="ti ti-printer"></i> Print Hasil
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Script untuk Peta -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi peta
    var map = L.map('clusterMap').setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="http://openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Data clustering results untuk peta
    var clusterData = [
        <?php
        foreach ($cluster_labels as $i => $label) {
            $province = $raw_data[$i];
            
            // Tentukan warna marker berdasarkan cluster
            if ($label == -2) {
                $color = 'gray';
                $category = 'Noise Point';
            } else {
                $category = isset($cluster_categories[$label]) ? $cluster_categories[$label] : 'unknown';
                switch ($category) {
                    case 'tinggi':
                        $color = 'red';
                        break;
                    case 'sedang':
                        $color = 'orange';
                        break;
                    case 'rendah':
                        $color = 'green';
                        break;
                    default:
                        $color = 'gray';
                }
            }
            
            echo "{
                provinsi: '" . addslashes($province['provinsi']) . "',
                lat: " . $province['latitude'] . ",
                lng: " . $province['longitude'] . ",
                cluster: " . ($label >= 0 ? $label + 1 : -1) . ",
                category: '$category',
                color: '$color',
                jumlah_penduduk: " . $province['jumlah_penduduk_ribu'] . ",
                laju_pertumbuhan: " . $province['laju_pertumbuhan_penduduk_per_tahun_persen'] . ",
                persentase_penduduk: " . $province['persentase_penduduk'] . ",
                kepadatan: " . $province['kepadatan_penduduk_per_km2'] . ",
                rasio_gender: " . $province['rasio_jenis_kelamin'] . "
            },";
        }
        ?>
    ];

    // Tambahkan marker untuk setiap provinsi
    clusterData.forEach(function(province) {
        var marker = L.circleMarker([province.lat, province.lng], {
            color: 'white',
            weight: 2,
            fillColor: province.color,
            fillOpacity: 0.8,
            radius: 8
        });

        var popupContent = `
            <div class="p-2">
                <h6 class="fw-bold text-primary mb-2">${province.provinsi}</h6>
                <div class="row">
                    <div class="col-12">
                        <small><strong>Cluster:</strong> ${province.cluster >= 0 ? province.cluster : 'Noise'}</small><br>
                        <small><strong>Kategori:</strong> 
                            <span class="badge bg-${province.color === 'red' ? 'danger' : province.color === 'orange' ? 'warning' : province.color === 'green' ? 'success' : 'secondary'}">${province.category}</span>
                        </small><br><br>
                        <small><strong>Data Demografis:</strong></small><br>
                        <small>• Penduduk: ${province.jumlah_penduduk.toLocaleString()} ribu</small><br>
                        <small>• Pertumbuhan: ${province.laju_pertumbuhan}%</small><br>
                        <small>• Persentase: ${province.persentase_penduduk}%</small><br>
                        <small>• Kepadatan: ${province.kepadatan.toLocaleString()}/km²</small><br>
                        <small>• Rasio Gender: ${province.rasio_gender}</small>
                    </div>
                </div>
            </div>
        `;

        marker.bindPopup(popupContent, {
            maxWidth: 300,
            className: 'custom-popup'
        });
        
        marker.addTo(map);
    });
});

// Print functionality
window.addEventListener('beforeprint', function() {
    // Resize map before printing
    setTimeout(function() {
        if (window.map) {
            window.map.invalidateSize();
        }
    }, 100);
});
</script>

<!-- Custom CSS untuk popup dan print -->
<style>
.custom-popup .leaflet-popup-content-wrapper {
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.custom-popup .leaflet-popup-content {
    margin: 0;
    min-width: 250px;
}

@media print {
    .sidebar, .navbar, .breadcrumb, .btn {
        display: none !important;
    }
    
    .card {
        break-inside: avoid;
        margin-bottom: 1rem;
    }
    
    .table {
        font-size: 10px;
    }
    
    #clusterMap {
        height: 400px !important;
        width: 100% !important;
    }
    
    .no-print {
        display: none !important;
    }
}

/* Responsive table */
@media (max-width: 768px) {
    .table-responsive {
        font-size: 12px;
    }
}

/* Loading animation */
.loading-spinner {
    display: inline-block;
    width: 20px;
    height: 20px;
    border: 3px solid rgba(255,255,255,.3);
    border-radius: 50%;
    border-top-color: #fff;
    animation: spin 1s ease-in-out infinite;
}

@keyframes spin {
    to { transform: rotate(360deg); }
}

/* Cluster badge animations */
.badge {
    transition: all 0.3s ease;
}

.badge:hover {
    transform: scale(1.1);
}

/* Card hover effects */
.card {
    transition: all 0.3s ease;
}

.card:hover {
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
    transform: translateY(-2px);
}

/* Map container styling */
#clusterMap {
    border: 2px solid #dee2e6;
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

/* Alert styling */
.alert {
    border-left: 4px solid;
}

.alert-info {
    border-left-color: #0dcaf0;
}

/* Table styling */
.table th {
    background-color: #f8f9fa;
    font-weight: 600;
    border-top: none;
}

.table-sm td, .table-sm th {
    padding: 0.5rem;
}

/* Badge color customization */
.bg-danger { background-color: #dc3545 !important; }
.bg-warning { background-color: #ffc107 !important; }
.bg-success { background-color: #198754 !important; }
.bg-dark { background-color: #212529 !important; }
.bg-primary { background-color: #0d6efd !important; }
.bg-info { background-color: #0dcaf0 !important; }
</style>

<?php include '../layout/footers.php'; ?>