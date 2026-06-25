<?php include '../../config/auth.php'; ?>
<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>
<?php include '../../config/koneksi.php'; ?>

<div class="body-wrapper">
    <div class="container-fluid py-4">
        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb bg-light p-3 rounded">
                <li class="breadcrumb-item">
                    <a href="../dashboard/" class="text-decoration-none">Dashboard</a>
                </li>
                <li class="breadcrumb-item">
                    <a href="index.php" class="text-decoration-none">Dataset Demografis</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Tambah Data</li>
            </ol>
            <h4 class="fw-bold">Tambah Data Demografis</h4>
        </nav>

        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Form Tambah Data Demografis Provinsi</h5>

                        <form action="add_act.php" method="POST">

                            <!-- Nama Provinsi -->
                            <div class="mb-3">
                                <label for="provinsi" class="form-label fw-bold">Nama Provinsi</label>
                                <input type="text" name="provinsi" class="form-control" required
                                       placeholder="Contoh: DKI Jakarta">
                                <small class="text-muted">Nama lengkap provinsi di Indonesia</small>
                            </div>

                            <!-- Koordinat -->
                            <div class="mb-3">
                                <label class="form-label fw-bold">Pilih Lokasi di Peta</label>
                                <small class="text-muted d-block mb-2">Klik pada peta untuk mengisi koordinat secara otomatis, atau isi manual di bawah</small>
                                <div id="pickMap" style="height: 350px; border-radius: 8px; border: 2px solid #dee2e6;"></div>
                            </div>
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="latitude" class="form-label fw-bold">Latitude</label>
                                    <input type="number" step="0.0000001" name="latitude" id="latitude" class="form-control" required
                                           placeholder="Contoh: -6.2087634">
                                    <small class="text-muted">Koordinat lintang (desimal)</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="longitude" class="form-label fw-bold">Longitude</label>
                                    <input type="number" step="0.0000001" name="longitude" id="longitude" class="form-control" required
                                           placeholder="Contoh: 106.8455990">
                                    <small class="text-muted">Koordinat bujur (desimal)</small>
                                </div>
                            </div>

                            <!-- Tahun -->
                            <div class="mb-3">
                                <label for="tahun" class="form-label fw-bold">Tahun</label>
                                <select name="tahun" class="form-select" required>
                                    <option value="">Pilih Tahun</option>
                                    <?php for($i = 2020; $i <= 2025; $i++): ?>
                                        <option value="<?= $i ?>"><?= $i ?></option>
                                    <?php endfor; ?>
                                </select>
                            </div>

                            <!-- Variabel Demografis -->
                            <h6 class="fw-bold mt-4 mb-3">Data Demografis</h6>
                            
                            <!-- Jumlah Penduduk -->
                            <div class="mb-3">
                                <label for="jumlah_penduduk_ribu" class="form-label fw-bold">Jumlah Penduduk (dalam ribuan)</label>
                                <input type="number" step="0.1" name="jumlah_penduduk_ribu" class="form-control" required
                                       placeholder="Contoh: 5274.9">
                                <small class="text-muted">Satuan: ribuan jiwa</small>
                            </div>

                            <!-- Laju Pertumbuhan -->
                            <div class="mb-3">
                                <label for="laju_pertumbuhan_penduduk_per_tahun_persen" class="form-label fw-bold">Laju Pertumbuhan Penduduk per Tahun (%)</label>
                                <input type="number" step="0.01" name="laju_pertumbuhan_penduduk_per_tahun_persen" class="form-control" required
                                       placeholder="Contoh: 1.56">
                                <small class="text-muted">Satuan: persen per tahun</small>
                            </div>

                            <!-- Persentase Penduduk -->
                            <div class="mb-3">
                                <label for="persentase_penduduk" class="form-label fw-bold">Persentase Penduduk</label>
                                <input type="number" step="0.01" name="persentase_penduduk" class="form-control" required
                                       placeholder="Contoh: 1.95">
                                <small class="text-muted">Persentase terhadap total penduduk Indonesia</small>
                            </div>

                            <!-- Kepadatan Penduduk -->
                            <div class="mb-3">
                                <label for="kepadatan_penduduk_per_km2" class="form-label fw-bold">Kepadatan Penduduk per km²</label>
                                <input type="number" name="kepadatan_penduduk_per_km2" class="form-control" required
                                       placeholder="Contoh: 91">
                                <small class="text-muted">Satuan: jiwa per km²</small>
                            </div>

                            <!-- Rasio Jenis Kelamin -->
                            <div class="mb-3">
                                <label for="rasio_jenis_kelamin" class="form-label fw-bold">Rasio Jenis Kelamin</label>
                                <input type="number" step="0.1" name="rasio_jenis_kelamin" class="form-control" required
                                       placeholder="Contoh: 100.8">
                                <small class="text-muted">Jumlah laki-laki per 100 perempuan</small>
                            </div>

                            <!-- Buttons -->
                            <div class="d-flex justify-content-end mt-4">
                                <button type="submit" class="btn btn-primary me-2">
                                    <i class="ti ti-device-floppy"></i> Simpan Data
                                </button>
                                <a href="index.php" class="btn btn-secondary">
                                    <i class="ti ti-arrow-left"></i> Batal
                                </a>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var latInput = document.getElementById('latitude');
    var lngInput = document.getElementById('longitude');

    var map = L.map('pickMap').setView([-2.5489, 118.0149], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; <a href="http://openstreetmap.org/copyright">OpenStreetMap</a> contributors'
    }).addTo(map);

    var marker = null;

    function setMarker(lat, lng) {
        if (marker) {
            marker.setLatLng([lat, lng]);
        } else {
            marker = L.marker([lat, lng], { draggable: true }).addTo(map);
            marker.on('dragend', function() {
                var pos = marker.getLatLng();
                latInput.value = pos.lat.toFixed(7);
                lngInput.value = pos.lng.toFixed(7);
            });
        }
    }

    map.on('click', function(e) {
        var lat = e.latlng.lat;
        var lng = e.latlng.lng;
        latInput.value = lat.toFixed(7);
        lngInput.value = lng.toFixed(7);
        setMarker(lat, lng);
    });

    // Sinkronkan marker jika koordinat diisi/diubah manual
    function syncFromInputs() {
        var lat = parseFloat(latInput.value);
        var lng = parseFloat(lngInput.value);
        if (!isNaN(lat) && !isNaN(lng)) {
            setMarker(lat, lng);
            map.setView([lat, lng], 6);
        }
    }
    latInput.addEventListener('change', syncFromInputs);
    lngInput.addEventListener('change', syncFromInputs);
});
</script>

<?php include '../layout/footers.php'; ?>