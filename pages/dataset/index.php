<?php include '../../config/auth.php'; ?>
<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>
<?php include '../../config/koneksi.php'; ?>

<!-- Tambahkan CSS Leaflet -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

<!-- Main wrapper -->
<div class="body-wrapper">
    <!-- Breadcrumb -->
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-light rounded-3 p-3">
                        <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Dataset Demografis</li>
                    </ol>
                    <h4 class="fw-bold mt-2">Dataset Demografis Provinsi</h4>
                </nav>
            </div>
        </div>

        <!-- Session Messages -->
        <?php if(isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <?= $_SESSION['error']; unset($_SESSION['error']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>
        <?php if(isset($_SESSION['success'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <?= $_SESSION['success']; unset($_SESSION['success']); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Map Section -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Sebaran Data Provinsi Indonesia</h5>
                        <div id="map" style="height: 400px; border-radius: 8px;"></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Content -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <!-- Button Add Dataset & Upload -->
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h5 class="card-title fw-bold">Data Demografis</h5>
                                <small class="text-muted">Dataset provinsi Indonesia tahun 2020-2023 untuk clustering DBSCAN</small>
                            </div>
                            <div class="d-flex gap-2">
                                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#uploadModal">
                                    <i class="ti ti-upload"></i> Upload CSV
                                </button>
                                <a href="add.php" class="btn btn-primary">
                                    <i class="ti ti-plus"></i> Tambah Data
                                </a>
                            </div>
                        </div>

                        <!-- Filter -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select" id="filterTahun" onchange="filterTable()">
                                    <option value="">Semua Tahun</option>
                                    <option value="2020">2020</option>
                                    <option value="2021">2021</option>
                                    <option value="2022">2022</option>
                                    <option value="2023">2023</option>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <input type="text" class="form-control" id="searchProvinsi" placeholder="Cari Provinsi..." onkeyup="filterTable()">
                            </div>
                            <div class="col-md-6 text-end">
                                <span class="badge bg-info fs-6">
                                    Total Data: 
                                    <?php
                                    $count_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tbl_dataset");
                                    $count_result = mysqli_fetch_assoc($count_query);
                                    echo $count_result['total'];
                                    ?>
                                </span>
                            </div>
                        </div>

                        <!-- Dataset Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle" id="datasetTable">
                                <thead class="bg-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>Provinsi</th>
                                        <th>Tahun</th>
                                        <th>Jumlah Penduduk (ribu)</th>
                                        <th>Laju Pertumbuhan (%)</th>
                                        <th>Persentase Penduduk (%)</th>
                                        <th>Kepadatan (per km²)</th>
                                        <th>Rasio Gender</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Initialize row counter
                                    $no = 1;
                                    // Fetch data from tbl_dataset
                                    $sql = mysqli_query($koneksi, "SELECT * FROM tbl_dataset ORDER BY provinsi ASC, tahun ASC");
                                    while ($row = mysqli_fetch_assoc($sql)) {
                                    ?>
                                        <tr class="text-center">
                                            <td><?= $no++ ?></td>
                                            <td><?= htmlspecialchars($row['provinsi']); ?></td>
                                            <td><?= $row['tahun']; ?></td>
                                            <td><?= number_format($row['jumlah_penduduk_ribu'], 1); ?></td>
                                            <td><?= number_format($row['laju_pertumbuhan_penduduk_per_tahun_persen'], 2); ?></td>
                                            <td><?= number_format($row['persentase_penduduk'], 2); ?></td>
                                            <td><?= number_format($row['kepadatan_penduduk_per_km2']); ?></td>
                                            <td><?= number_format($row['rasio_jenis_kelamin'], 1); ?></td>
                                            <td>
                                                <div class="d-flex gap-1 justify-content-center">
                                                    <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning" title="Edit">
                                                        <i class="ti ti-edit"></i>
                                                    </a>
                                                    <a href="delete.php?id=<?= $row['id']; ?>" 
                                                       onclick="return confirm('Yakin ingin menghapus data <?= htmlspecialchars($row['provinsi']); ?> tahun <?= $row['tahun']; ?>?')" 
                                                       class="btn btn-sm btn-danger" title="Delete">
                                                        <i class="ti ti-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- End Dataset Table -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Upload Modal -->
<div class="modal fade" id="uploadModal" tabindex="-1" aria-labelledby="uploadModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="uploadModalLabel">Upload Dataset CSV</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="upload.php" method="POST" enctype="multipart/form-data">
                <div class="modal-body">
                    <div class="alert alert-info">
                        <h6 class="fw-bold">Format CSV yang Diperlukan:</h6>
                        <p class="mb-2">File CSV harus memiliki kolom berikut (sesuai urutan):</p>
                        <ol class="mb-2">
                            <li>Provinsi</li>
                            <li>Longitude</li>
                            <li>Latitude</li>
                            <li>Tahun</li>
                            <li>Jumlah_Penduduk_Ribu</li>
                            <li>Laju_Pertumbuhan_Penduduk_per_Tahun_Persen</li>
                            <li>Persentase_Penduduk</li>
                            <li>Kepadatan_Penduduk_per_km2</li>
                            <li>Rasio_Jenis_Kelamin</li>
                        </ol>
                        <small class="text-muted">Pastikan file menggunakan delimiter koma (,) dan encoding UTF-8</small>
                    </div>
                    
                    <div class="mb-3">
                        <label for="csvFile" class="form-label fw-bold">Pilih File CSV</label>
                        <input type="file" class="form-control" id="csvFile" name="csv_file" accept=".csv" required>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="replaceData" name="replace_data" value="1">
                        <label class="form-check-label" for="replaceData">
                            <strong>Replace existing data</strong> (hapus semua data lama dan ganti dengan data baru)
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">
                        <i class="ti ti-upload"></i> Upload CSV
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Script Maps -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    // Inisialisasi peta dengan fokus ke Indonesia
    var map = L.map('map').setView([-2.5489, 118.0149], 5);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="http://openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    // Tambahkan marker dari database
    <?php
    $map_query = mysqli_query($koneksi, "SELECT DISTINCT provinsi, longitude, latitude FROM tbl_dataset");
    while($location = mysqli_fetch_array($map_query)) {
        if ($location['latitude'] && $location['longitude']) {
            // Hitung total data untuk provinsi ini
            $count_query = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tbl_dataset WHERE provinsi = '" . mysqli_real_escape_string($koneksi, $location['provinsi']) . "'");
            $count_data = mysqli_fetch_assoc($count_query);
            
            echo "var marker = L.marker([" . $location['latitude'] . ", " . $location['longitude'] . "]);";
            echo "marker.bindPopup('<b>" . htmlspecialchars($location['provinsi']) . "</b><br>Data tersedia: " . $count_data['total'] . " records<br>Koordinat: " . $location['latitude'] . ", " . $location['longitude'] . "');";
            echo "marker.addTo(map);";
        }
    }
    ?>
});

// Filter table function
function filterTable() {
    const tahunFilter = document.getElementById('filterTahun').value;
    const provinsiFilter = document.getElementById('searchProvinsi').value.toLowerCase();
    const table = document.getElementById('datasetTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        const provinsiCell = rows[i].cells[1].textContent.toLowerCase();
        const tahunCell = rows[i].cells[2].textContent;
        
        const provinsiMatch = provinsiCell.includes(provinsiFilter);
        const tahunMatch = tahunFilter === '' || tahunCell === tahunFilter;
        
        if (provinsiMatch && tahunMatch) {
            rows[i].style.display = '';
        } else {
            rows[i].style.display = 'none';
        }
    }
}
</script>

<?php include '../layout/footers.php'; ?>