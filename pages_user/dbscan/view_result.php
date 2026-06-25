<?php
include '../../config_user/auth.php';
include '../layout/headers.php';
include '../layout/sidebars.php'; 
include '../../config/koneksi.php';
include 'pola_helper.php';

// Tambahkan CSS Leaflet
echo '<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />';
echo '<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>';

// Validasi parameter ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['error'] = 'ID history tidak valid!';
    header('Location: index.php');
    exit;
}

$history_id = (int)$_GET['id'];

// Ambil data history
$history_query = "SELECT * FROM tbl_clustering_history WHERE id = '$history_id'";
$history_result = mysqli_query($koneksi, $history_query);

if (!$history_result || mysqli_num_rows($history_result) == 0) {
    $_SESSION['error'] = 'Data history tidak ditemukan!';
    header('Location: index.php');
    exit;
}

$history = mysqli_fetch_assoc($history_result);

// Ambil data dataset untuk tahun tersebut
$data_query = "SELECT * FROM tbl_dataset WHERE tahun = '{$history['tahun']}' ORDER BY provinsi ASC";
$data_result = mysqli_query($koneksi, $data_query);

if (!$data_result || mysqli_num_rows($data_result) == 0) {
    $_SESSION['error'] = 'Data dataset tidak ditemukan untuk tahun ' . $history['tahun'] . '!';
    header('Location: index.php');
    exit;
}

$dataset = [];
while ($row = mysqli_fetch_assoc($data_result)) {
    $dataset[] = $row;
}

// Fungsi normalisasi
function normalizeData($data, $column) {
    $values = array_column($data, $column);
    $min_val = min($values);
    $max_val = max($values);
    
    if ($max_val == $min_val) return array_fill(0, count($values), 0.5);
    
    $normalized = [];
    foreach ($values as $value) {
        $normalized[] = ($value - $min_val) / ($max_val - $min_val);
    }
    return $normalized;
}

// Fungsi jarak Euclidean
function euclideanDistance($point1, $point2) {
    $sum = 0;
    for ($i = 0; $i < count($point1); $i++) {
        $sum += pow($point1[$i] - $point2[$i], 2);
    }
    return sqrt($sum);
}

// Fungsi DBSCAN
function dbscan($data, $eps, $min_samples) {
    $n = count($data);
    $labels = array_fill(0, $n, -1);
    $cluster_id = 0;
    
    for ($i = 0; $i < $n; $i++) {
        if ($labels[$i] != -1) continue;
        
        $neighbors = [];
        for ($j = 0; $j < $n; $j++) {
            if (euclideanDistance($data[$i], $data[$j]) <= $eps) {
                $neighbors[] = $j;
            }
        }
        
        if (count($neighbors) < $min_samples) {
            $labels[$i] = -2;
            continue;
        }
        
        $labels[$i] = $cluster_id;
        $seeds = $neighbors;
        $k = 0;
        while ($k < count($seeds)) {
            $q = $seeds[$k];
            
            if ($labels[$q] == -2) {
                $labels[$q] = $cluster_id;
            }
            
            if ($labels[$q] != -1) {
                $k++;
                continue;
            }
            
            $labels[$q] = $cluster_id;
            
            $q_neighbors = [];
            for ($j = 0; $j < $n; $j++) {
                if (euclideanDistance($data[$q], $data[$j]) <= $eps) {
                    $q_neighbors[] = $j;
                }
            }
            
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

// Proses ulang clustering
$columns = ['jumlah_penduduk_ribu', 'laju_pertumbuhan_penduduk_per_tahun_persen', 'persentase_penduduk', 'kepadatan_penduduk_per_km2', 'rasio_jenis_kelamin'];
$normalized_data = [];

foreach ($columns as $column) {
    $normalized_values = normalizeData($dataset, $column);
    for ($i = 0; $i < count($dataset); $i++) {
        $normalized_data[$i][$column] = $normalized_values[$i];
    }
}

$clustering_data = [];
foreach ($normalized_data as $row) {
    $clustering_data[] = array_values($row);
}

$cluster_labels = dbscan($clustering_data, $history['eps'], $history['min_samples']);

// Analisis hasil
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

// Tentukan kategori cluster
$cluster_categories = [];
if (count($cluster_counts) > 0) {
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
    
    if (!empty($cluster_means)) {
        arsort($cluster_means);
        $sorted_clusters = array_keys($cluster_means);
        
        $categories = ['tinggi', 'sedang', 'rendah'];
        $category_index = 0;
        foreach ($sorted_clusters as $cluster_id) {
            if ($category_index < count($categories)) {
                $cluster_categories[$cluster_id] = $categories[$category_index];
                $category_index++;
            } else {
                $cluster_categories[$cluster_id] = 'rendah';
            }
        }
    }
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
                        <li class="breadcrumb-item active" aria-current="page">View Result - Tahun <?= $history['tahun'] ?></li>
                    </ol>
                    <h4 class="fw-bold mt-2">Hasil Clustering Tersimpan - Tahun <?= $history['tahun'] ?></h4>
                </nav>
            </div>
        </div>

        <!-- Info Alert -->
        <div class="row">
            <div class="col-lg-12">
                <div class="alert alert-info">
                    <h6 class="fw-bold mb-2"><i class="ti ti-info-circle"></i> Informasi</h6>
                    <p class="mb-0">Anda sedang melihat hasil clustering yang telah disimpan sebelumnya. Data ditampilkan berdasarkan history analisis tanggal <?= date('d/m/Y H:i', strtotime($history['created_at'])) ?>.</p>
                </div>
            </div>
        </div>

        <!-- Parameter Info -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card border-success">
                    <div class="card-header bg-success text-white">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="ti ti-chart-line"></i> Hasil Clustering Tersimpan
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Tahun</h6>
                                    <h3 class="text-primary"><?= $history['tahun'] ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Epsilon (ε)</h6>
                                    <h3 class="text-info"><?= $history['eps'] ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Min Samples</h6>
                                    <h3 class="text-warning"><?= $history['min_samples'] ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Total Clusters</h6>
                                    <h3 class="text-success"><?= $history['total_clusters'] ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">DBI Score</h6>
                                    <h3 class="text-danger"><?= number_format($history['dbi_score'], 4) ?></h3>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <div class="text-center">
                                    <h6 class="fw-bold text-muted">Status</h6>
                                    <span class="badge bg-<?= $history['status'] == 'completed' ? 'success' : 'warning' ?> fs-6">
                                        <?= ucfirst($history['status']) ?>
                                    </span>
                                    <br><small class="text-muted">Waktu: <?= $history['execution_time'] ?>s</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Proses Algoritma DBSCAN -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="ti ti-settings-cog"></i> Proses Algoritma DBSCAN
                        </h5>
                    </div>
                    <div class="card-body">
                        <p class="text-muted">Detail proses algoritma DBSCAN dengan parameter ε = <?= $history['eps'] ?> dan min_samples = <?= $history['min_samples'] ?></p>
                        
                        <!-- Core Points Analysis -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary">Identifikasi Core Points</h6>
                            <?php
                            $core_points = [];
                            $neighbor_counts = [];
                            
                            for ($i = 0; $i < count($clustering_data); $i++) {
                                $neighbors = 0;
                                for ($j = 0; $j < count($clustering_data); $j++) {
                                    if (euclideanDistance($clustering_data[$i], $clustering_data[$j]) <= $history['eps']) {
                                        $neighbors++;
                                    }
                                }
                                $neighbor_counts[$i] = $neighbors;
                                if ($neighbors >= $history['min_samples']) {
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
                                            <h4><?= $history['eps'] ?></h4>
                                            <p class="mb-0">Radius (ε)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Cluster Formation -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary">Pembentukan Cluster</h6>
                            <div class="row">
                                <?php foreach ($cluster_counts as $cluster_id => $count): ?>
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

                        <!-- Noise Detection -->
                        <div class="mb-4">
                            <h6 class="fw-bold text-primary">Deteksi Noise Points</h6>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card bg-primary text-white">
                                        <div class="card-body text-center">
                                            <h4><?= $noise_count ?></h4>
                                            <p class="mb-0">Noise Points</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card bg-light text-dark border-primary">
                                        <div class="card-body text-center">
                                            <h4><?= round(($noise_count / count($dataset)) * 100, 1) ?>%</h4>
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
                                            <span class="badge bg-primary fs-6"><?= $dataset[$i]['provinsi'] ?></span>
                                        </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php else: ?>
                            <div class="alert alert-success mt-3">
                                <p class="mb-0"><strong>Tidak ada noise points!</strong> Semua provinsi berhasil dikelompokkan.</p>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Ringkasan Hasil Clustering -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="ti ti-chart-pie"></i> Ringkasan Hasil Clustering
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="row">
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
                                <div class="card bg-primary text-white">
                                    <div class="card-body text-center">
                                        <h3 class="fw-bold"><?= $noise_count ?></h3>
                                        <p class="mb-0">Noise Points</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Detail Hasil Clustering -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="ti ti-list"></i> Detail Hasil Clustering
                        </h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover">
                                <thead class="bg-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>Provinsi</th>
                                        <th>Cluster ID</th>
                                        <th>Kategori</th>
                                        <th>Jumlah Penduduk (ribu)</th>
                                        <th>Laju Pertumbuhan (%)</th>
                                        <th>Persentase (%)</th>
                                        <th>Kepadatan (per km²)</th>
                                        <th>Rasio Gender</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    foreach ($cluster_labels as $i => $label): 
                                        if ($label == -2) {
                                            $category = 'noise';
                                            $badge_class = 'primary';
                                        } else {
                                            $category = isset($cluster_categories[$label]) ? $cluster_categories[$label] : 'unknown';
                                            $badge_class = $color_map[$category] ?? 'primary';
                                        }
                                    ?>
                                    <tr class="text-center">
                                        <td><?= $i + 1 ?></td>
                                        <td class="text-start fw-bold"><?= $dataset[$i]['provinsi'] ?></td>
                                        <td>
                                            <?php if ($label >= 0): ?>
                                                <span class="badge bg-primary"><?= $label + 1 ?></span>
                                            <?php else: ?>
                                                <span class="badge bg-primary">Noise</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $badge_class ?>"><?= ucfirst($category) ?></span>
                                        </td>
                                        <td><?= number_format($dataset[$i]['jumlah_penduduk_ribu'], 1) ?></td>
                                        <td><?= number_format($dataset[$i]['laju_pertumbuhan_penduduk_per_tahun_persen'], 2) ?></td>
                                        <td><?= number_format($dataset[$i]['persentase_penduduk'], 2) ?></td>
                                        <td><?= number_format($dataset[$i]['kepadatan_penduduk_per_km2']) ?></td>
                                        <td><?= number_format($dataset[$i]['rasio_jenis_kelamin'], 1) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Visualisasi Peta -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-header bg-light">
                        <h5 class="card-title fw-bold mb-0">
                            <i class="ti ti-map"></i> Visualisasi Peta Clustering
                        </h5>
                    </div>
                    <div class="card-body">
                        <div id="resultMap" style="height: 500px; border-radius: 8px;"></div>
                        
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
                                        <div class="bg-primary rounded-circle" style="width: 20px; height: 20px;"></div>
                                        <span class="ms-2">Noise Points</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?= render_pola_pulau_section($dataset, $cluster_labels, $cluster_categories, $history['tahun']) ?>

        <!-- Navigation -->
        <div class="row mt-4">
            <div class="col-lg-12 text-center">
                <a href="index.php" class="btn btn-primary px-4">
                    <i class="ti ti-arrow-left"></i> Kembali ke Daftar Analisis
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
    var map = L.map('resultMap').setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap contributors'
    }).addTo(map);

    var clusterData = [
        <?php
        foreach ($cluster_labels as $i => $label) {
            $province = $dataset[$i];
            
            if ($label == -2) {
                $color = 'blue';
                $category = 'Noise Point';
            } else {
                $category = isset($cluster_categories[$label]) ? $cluster_categories[$label] : 'unknown';
                switch ($category) {
                    case 'tinggi': $color = 'red'; break;
                    case 'sedang': $color = 'orange'; break;
                    case 'rendah': $color = 'green'; break;
                    default: $color = 'blue';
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
                <small><strong>Cluster:</strong> ${province.cluster >= 0 ? province.cluster : 'Noise'}</small><br>
                <small><strong>Kategori:</strong> 
                    <span class="badge bg-${province.color === 'red' ? 'danger' : province.color === 'orange' ? 'warning' : province.color === 'green' ? 'success' : 'primary'}">${province.category}</span>
                </small><br><br>
                <small><strong>Data Demografis:</strong></small><br>
                <small>• Penduduk: ${province.jumlah_penduduk.toLocaleString()} ribu</small><br>
                <small>• Pertumbuhan: ${province.laju_pertumbuhan}%</small><br>
                <small>• Persentase: ${province.persentase_penduduk}%</small><br>
                <small>• Kepadatan: ${province.kepadatan.toLocaleString()}/km²</small><br>
                <small>• Rasio Gender: ${province.rasio_gender}</small>
            </div>
        `;

        marker.bindPopup(popupContent, {
            maxWidth: 300,
            className: 'custom-popup'
        });
        
        marker.addTo(map);
    });
});
</script>

<style>
.custom-popup .leaflet-popup-content-wrapper {
    border-radius: 8px;
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

@media print {
    .sidebar, .navbar, .breadcrumb, .btn {
        display: none !important;
    }
    
    .card {
        break-inside: avoid;
        margin-bottom: 1rem;
    }
    
    #resultMap {
        height: 400px !important;
    }
}
</style>

<?php include '../layout/footers.php'; ?>