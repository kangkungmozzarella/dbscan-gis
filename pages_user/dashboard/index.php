<?php include '../../config_user/auth.php'; ?>
<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>
<?php include '../../config/koneksi.php'; ?>

<!-- Tambahkan CSS Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

<?php
// Statistik diambil langsung dari database (bukan hardcode)
$stat_query = mysqli_query($koneksi, "SELECT COUNT(DISTINCT provinsi) as total_provinsi, COUNT(*) as total_dataset, MIN(tahun) as min_tahun, MAX(tahun) as max_tahun FROM tbl_dataset");
$stat = mysqli_fetch_assoc($stat_query);
$total_provinsi = $stat['total_provinsi'] ?? 0;
$total_dataset = $stat['total_dataset'] ?? 0;
$periode_data = ($stat['min_tahun'] && $stat['max_tahun']) ? $stat['min_tahun'] . '-' . $stat['max_tahun'] : '-';
$jumlah_tahun = ($stat['min_tahun'] && $stat['max_tahun']) ? ($stat['max_tahun'] - $stat['min_tahun'] + 1) : 0;

// Data provinsi (tahun terbaru) untuk peta
$map_data = [];
if ($stat['max_tahun']) {
    $map_query = mysqli_query($koneksi, "SELECT provinsi, latitude, longitude, jumlah_penduduk_ribu, kepadatan_penduduk_per_km2 FROM tbl_dataset WHERE tahun = '{$stat['max_tahun']}' ORDER BY provinsi ASC");
    while ($row = mysqli_fetch_assoc($map_query)) {
        $map_data[] = $row;
    }
}
?>

<style>
.stat-card {
    border: none;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    overflow: hidden;
}
.stat-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 10px 24px rgba(0,0,0,0.1);
}
.stat-icon-circle {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.dashboard-banner {
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    border-radius: 14px;
    color: #fff;
    position: relative;
    overflow: hidden;
}
.dashboard-banner::after {
    content: "";
    position: absolute;
    right: -40px;
    top: -40px;
    width: 180px;
    height: 180px;
    border-radius: 50%;
    background: rgba(255,255,255,0.08);
}
.section-card {
    border: none;
    border-radius: 14px;
    box-shadow: 0 2px 10px rgba(0,0,0,0.06);
}
.variabel-item {
    border: none;
    border-left: 4px solid var(--vc, #667eea);
    border-radius: 10px;
    background: #f8f9fc;
    margin-bottom: 10px;
    transition: background 0.2s ease;
}
.variabel-item:hover {
    background: #eef0fb;
}
.algo-info-box {
    border-radius: 12px;
    padding: 1.25rem 0.75rem;
    height: 100%;
    transition: transform 0.2s ease;
}
.algo-info-box:hover {
    transform: translateY(-3px);
}
.algo-icon-circle {
    width: 56px;
    height: 56px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    margin: 0 auto 12px auto;
}
</style>

<div class="body-wrapper">
    <div class="container-fluid py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb bg-light p-3 rounded">
                <li class="breadcrumb-item">
                    <a href="../dashboard/" class="text-decoration-none">Dashboard</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Overview</li>
            </ol>
            <h4 class="fw-bold">Dashboard - Web GIS Clustering DBSCAN</h4>
        </nav>

        <!-- Research Info Banner -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="card dashboard-banner">
                    <div class="card-body position-relative">
                        <h5 class="fw-bold mb-2"><i class="ti ti-map-2 me-1"></i> Clustering Provinsi Indonesia Berdasarkan Karakteristik Demografis</h5>
                        <p class="mb-0 opacity-90">Analisis <?= $total_provinsi ?> Provinsi Indonesia menggunakan Algoritma DBSCAN dengan data demografis tahun <?= $periode_data ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cards -->
        <div class="row">
            <!-- Card Total Provinsi -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Provinsi</h6>
                                <h3 class="fw-bold mb-0"><?= $total_provinsi ?></h3>
                                <small class="text-muted">Seluruh Indonesia</small>
                            </div>
                            <div class="stat-icon-circle" style="background: linear-gradient(135deg, #667eea 0%, #5a67d8 100%);">
                                <i class="ti ti-map-pin text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Total Variabel -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Variabel Demografis</h6>
                                <h3 class="fw-bold mb-0">5</h3>
                                <small class="text-muted">Parameter clustering</small>
                            </div>
                            <div class="stat-icon-circle" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                                <i class="ti ti-clipboard-list text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Periode Data -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Periode Data</h6>
                                <h3 class="fw-bold mb-0"><?= $periode_data ?></h3>
                                <small class="text-muted"><?= $jumlah_tahun ?> Tahun data</small>
                            </div>
                            <div class="stat-icon-circle" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%);">
                                <i class="ti ti-calendar text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Total Dataset -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card stat-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h6 class="text-muted text-uppercase fw-bold mb-1" style="font-size: 0.75rem; letter-spacing: 0.5px;">Total Dataset</h6>
                                <h3 class="fw-bold mb-0"><?= $total_dataset ?></h3>
                                <small class="text-muted">Records</small>
                            </div>
                            <div class="stat-icon-circle" style="background: linear-gradient(135deg, #eb3349 0%, #f45c43 100%);">
                                <i class="ti ti-database text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Peta & Informasi Variabel -->
        <div class="row">
            <!-- Peta Provinsi Indonesia -->
            <div class="col-lg-8 mb-4">
                <div class="card section-card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between mb-3">
                            <h5 class="card-title fw-bold mb-0">Peta Provinsi Indonesia</h5>
                            <span class="badge bg-light text-dark border">Data Tahun <?= $stat['max_tahun'] ?? '-' ?></span>
                        </div>
                        <div id="map" style="height: 450px; border-radius: 10px;"></div>
                    </div>
                </div>
            </div>

            <!-- Informasi Variabel -->
            <div class="col-lg-4 mb-4">
                <div class="card section-card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Variabel Demografis</h5>
                        <div class="list-group list-group-flush">
                            <div class="list-group-item variabel-item p-3" style="--vc:#667eea;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Jumlah Penduduk</strong>
                                        <br><small class="text-muted">Dalam ribuan jiwa</small>
                                    </div>
                                    <span class="badge bg-primary rounded-pill">X1</span>
                                </div>
                            </div>
                            <div class="list-group-item variabel-item p-3" style="--vc:#38ef7d;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Laju Pertumbuhan</strong>
                                        <br><small class="text-muted">Persentase per tahun</small>
                                    </div>
                                    <span class="badge bg-success rounded-pill">X2</span>
                                </div>
                            </div>
                            <div class="list-group-item variabel-item p-3" style="--vc:#0dcaf0;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Persentase Penduduk</strong>
                                        <br><small class="text-muted">Terhadap total nasional</small>
                                    </div>
                                    <span class="badge bg-info rounded-pill">X3</span>
                                </div>
                            </div>
                            <div class="list-group-item variabel-item p-3" style="--vc:#ffd200;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Kepadatan Penduduk</strong>
                                        <br><small class="text-muted">Per km²</small>
                                    </div>
                                    <span class="badge bg-warning rounded-pill">X4</span>
                                </div>
                            </div>
                            <div class="list-group-item variabel-item p-3" style="--vc:#f45c43;">
                                <div class="d-flex justify-content-between align-items-center">
                                    <div>
                                        <strong>Rasio Jenis Kelamin</strong>
                                        <br><small class="text-muted">Laki-laki per 100 perempuan</small>
                                    </div>
                                    <span class="badge bg-danger rounded-pill">X5</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistik DBSCAN -->
        <div class="row">
            <div class="col-12">
                <div class="card section-card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Informasi Algoritma DBSCAN</h5>
                        <div class="row text-center g-3">
                            <div class="col-md-3">
                                <div class="algo-info-box" style="background: #eef1fd;">
                                    <div class="algo-icon-circle" style="background: linear-gradient(135deg, #667eea 0%, #5a67d8 100%);">
                                        <i class="ti ti-chart-dots fs-4 text-white"></i>
                                    </div>
                                    <h6 class="fw-bold">Density-Based</h6>
                                    <p class="text-muted small mb-0">Clustering berdasarkan kepadatan data</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="algo-info-box" style="background: #eafaf1;">
                                    <div class="algo-icon-circle" style="background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);">
                                        <i class="ti ti-target fs-4 text-white"></i>
                                    </div>
                                    <h6 class="fw-bold">Auto Cluster</h6>
                                    <p class="text-muted small mb-0">Menentukan jumlah cluster otomatis</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="algo-info-box" style="background: #fff7e6;">
                                    <div class="algo-icon-circle" style="background: linear-gradient(135deg, #f7971e 0%, #ffd200 100%);">
                                        <i class="ti ti-alert-triangle fs-4 text-white"></i>
                                    </div>
                                    <h6 class="fw-bold">Noise Detection</h6>
                                    <p class="text-muted small mb-0">Dapat mendeteksi outlier/noise</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="algo-info-box" style="background: #e7f7fb;">
                                    <div class="algo-icon-circle" style="background: linear-gradient(135deg, #0dcaf0 0%, #0a9bbf 100%);">
                                        <i class="ti ti-adjustments fs-4 text-white"></i>
                                    </div>
                                    <h6 class="fw-bold">Parameter</h6>
                                    <p class="text-muted small mb-0">Eps & MinPts dapat disesuaikan</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Script Maps -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Data seluruh provinsi (tahun terbaru) diambil langsung dari database
    var provinces = [
        <?php foreach ($map_data as $p): ?>
        {
            name: "<?= addslashes($p['provinsi']) ?>",
            lat: <?= $p['latitude'] ?>,
            lng: <?= $p['longitude'] ?>,
            penduduk: <?= $p['jumlah_penduduk_ribu'] ?>,
            kepadatan: <?= $p['kepadatan_penduduk_per_km2'] ?>
        },
        <?php endforeach; ?>
    ];

    // Inisialisasi peta dengan fokus ke Indonesia
    var map = L.map('map').setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="http://openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Tambahkan marker untuk setiap provinsi
    provinces.forEach(function(province) {
        var marker = L.circleMarker([province.lat, province.lng], {
            color: 'white',
            weight: 2,
            fillColor: '#667eea',
            fillOpacity: 0.85,
            radius: 7
        });
        marker.bindPopup(
            '<b>' + province.name + '</b><br>' +
            'Penduduk: ' + province.penduduk.toLocaleString() + ' ribu<br>' +
            'Kepadatan: ' + province.kepadatan.toLocaleString() + '/km²'
        );
        marker.addTo(map);
    });
});
</script>

<?php include '../layout/footers.php'; ?>
