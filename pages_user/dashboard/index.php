<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>
<?php include '../../config/koneksi.php'; ?>

<!-- Tambahkan CSS Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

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
                <div class="card" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white;">
                    <div class="card-body">
                        <h5 class="fw-bold mb-2">Clustering Provinsi Indonesia Berdasarkan Karakteristik Demografis</h5>
                        <p class="mb-0">Analisis 34 Provinsi Indonesia menggunakan Algoritma DBSCAN dengan data demografis tahun 2020-2023</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Cards -->
        <div class="row">
            <!-- Card Total Provinsi -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="card-title fw-bold">Total Provinsi</h5>
                                <h3 class="fw-bold mb-0">34</h3>
                                <small class="text-muted">Seluruh Indonesia</small>
                            </div>
                            <div style="width: 50px; height: 50px; background-color: #007bff; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <i class="ti ti-map-pin text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Total Variabel -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="card-title fw-bold">Variabel Demografis</h5>
                                <h3 class="fw-bold mb-0">5</h3>
                                <small class="text-muted">Parameter clustering</small>
                            </div>
                            <div style="width: 50px; height: 50px; background-color: #28a745; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <i class="ti ti-clipboard-list text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Periode Data -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="card-title fw-bold">Periode Data</h5>
                                <h3 class="fw-bold mb-0">2020-2023</h3>
                                <small class="text-muted">4 Tahun data</small>
                            </div>
                            <div style="width: 50px; height: 50px; background-color: #ffc107; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
                                <i class="ti ti-calendar text-white fs-4"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card Total Dataset -->
            <div class="col-lg-3 col-md-6 col-sm-12 mb-4">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex align-items-center justify-content-between">
                            <div>
                                <h5 class="card-title fw-bold">Total Dataset</h5>
                                <h3 class="fw-bold mb-0">136</h3>
                                <small class="text-muted">Records</small>
                            </div>
                            <div style="width: 50px; height: 50px; background-color: #dc3545; display: flex; align-items: center; justify-content: center; border-radius: 50%;">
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
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Peta Provinsi Indonesia</h5>
                        <div id="map" style="height: 450px;"></div>
                    </div>
                </div>
            </div>

            <!-- Informasi Variabel -->
            <div class="col-lg-4 mb-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Variabel Demografis</h5>
                        <div class="list-group">
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Jumlah Penduduk</strong>
                                    <br><small class="text-muted">Dalam ribuan jiwa</small>
                                </div>
                                <span class="badge bg-primary rounded-pill">X1</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Laju Pertumbuhan</strong>
                                    <br><small class="text-muted">Persentase per tahun</small>
                                </div>
                                <span class="badge bg-success rounded-pill">X2</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Persentase Penduduk</strong>
                                    <br><small class="text-muted">Terhadap total nasional</small>
                                </div>
                                <span class="badge bg-info rounded-pill">X3</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>Kepadatan Penduduk</strong>
                                    <br><small class="text-muted">Per km²</small>
                                </div>
                                <span class="badge bg-warning rounded-pill">X4</span>
                            </div>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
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

        <!-- Statistik DBSCAN -->
        <div class="row">
            <div class="col-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-4">Informasi Algoritma DBSCAN</h5>
                        <div class="row text-center">
                            <div class="col-md-3">
                                <div class="p-3">
                                    <i class="ti ti-chart-dots fs-1 text-primary mb-2"></i>
                                    <h6 class="fw-bold">Density-Based</h6>
                                    <p class="text-muted small">Clustering berdasarkan kepadatan data</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3">
                                    <i class="ti ti-target fs-1 text-success mb-2"></i>
                                    <h6 class="fw-bold">Auto Cluster</h6>
                                    <p class="text-muted small">Menentukan jumlah cluster otomatis</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3">
                                    <i class="ti ti-alert-triangle fs-1 text-warning mb-2"></i>
                                    <h6 class="fw-bold">Noise Detection</h6>
                                    <p class="text-muted small">Dapat mendeteksi outlier/noise</p>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="p-3">
                                    <i class="ti ti-adjustments fs-1 text-info mb-2"></i>
                                    <h6 class="fw-bold">Parameter</h6>
                                    <p class="text-muted small">Eps & MinPts dapat disesuaikan</p>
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
    // Koordinat provinsi Indonesia (sample untuk beberapa provinsi)
    var provinces = [
        {name: "Aceh", lat: 4.695135, lng: 96.749397},
        {name: "Sumatera Utara", lat: 2.1153547, lng: 99.5450974},
        {name: "Sumatera Barat", lat: -0.7399397, lng: 100.8000051},
        {name: "DKI Jakarta", lat: -6.208763, lng: 106.845599},
        {name: "Jawa Barat", lat: -7.090911, lng: 107.990868},
        {name: "Jawa Tengah", lat: -7.150975, lng: 109.742872},
        {name: "Jawa Timur", lat: -8.1132287, lng: 112.2384017},
        {name: "Bali", lat: -8.4095178, lng: 115.188916},
        {name: "Kalimantan Barat", lat: -0.2787808, lng: 111.4752851},
        {name: "Kalimantan Timur", lat: 1.6406296, lng: 117.1436535},
        {name: "Sulawesi Utara", lat: 0.6999372, lng: 124.8413794},
        {name: "Sulawesi Selatan", lat: -3.6687994, lng: 119.9740534},
        {name: "Papua", lat: -4.269928, lng: 138.0803529},
        {name: "Papua Barat", lat: -1.3361154, lng: 133.1747162}
    ];

    // Inisialisasi peta dengan fokus ke Indonesia
    var map = L.map('map').setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="http://openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Tambahkan marker untuk setiap provinsi
    provinces.forEach(function(province) {
        var marker = L.marker([province.lat, province.lng]);
        marker.bindPopup('<b>Provinsi ' + province.name + '</b><br>Data demografis tersedia untuk clustering DBSCAN');
        marker.addTo(map);
    });
});
</script>

<?php include '../layout/footers.php'; ?>