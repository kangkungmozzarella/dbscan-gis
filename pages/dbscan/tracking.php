<?php
include '../../config/auth.php';
include '../layout/headers.php';
include '../layout/sidebars.php';
include '../../config/koneksi.php';

// Ambil semua history completed, pilih 1 per tahun (terbaru)
$history_sql = "SELECT h.* FROM tbl_clustering_history h
                INNER JOIN (
                    SELECT tahun, MAX(id) as max_id FROM tbl_clustering_history
                    WHERE status = 'completed'
                    GROUP BY tahun
                ) latest ON h.id = latest.max_id
                ORDER BY h.tahun ASC";
$history_result = mysqli_query($koneksi, $history_sql);
$histories = [];
while ($row = mysqli_fetch_assoc($history_result)) {
    $histories[$row['tahun']] = $row;
}
$years = array_keys($histories);

// Ambil semua provinsi + koordinat (ambil 1 representatif per provinsi)
$prov_result = mysqli_query($koneksi, "SELECT provinsi, AVG(latitude) as lat, AVG(longitude) as lng FROM tbl_dataset GROUP BY provinsi ORDER BY provinsi ASC");
$all_provinces = [];
$prov_coords   = [];
while ($row = mysqli_fetch_assoc($prov_result)) {
    $all_provinces[]                 = $row['provinsi'];
    $prov_coords[$row['provinsi']]   = ['lat' => (float)$row['lat'], 'lng' => (float)$row['lng']];
}

// Ambil semua hasil cluster per history
$matrix = []; // matrix[provinsi][tahun] = ['cluster_id'=>x, 'kategori'=>y]
if (!empty($histories)) {
    $history_ids = implode(',', array_column($histories, 'id'));
    $result_sql  = "SELECT r.*, h.tahun FROM tbl_cluster_result r
                    JOIN tbl_clustering_history h ON r.history_id = h.id
                    WHERE r.history_id IN ($history_ids)";
    $result_q = mysqli_query($koneksi, $result_sql);
    while ($row = mysqli_fetch_assoc($result_q)) {
        $matrix[$row['provinsi']][$row['tahun']] = [
            'cluster_id' => $row['cluster_id'],
            'kategori'   => $row['kategori'],
        ];
    }
}

$kat_badge  = ['tinggi' => 'danger', 'sedang' => 'warning', 'rendah' => 'success', 'noise' => 'info'];
$kat_label  = ['tinggi' => 'Tinggi', 'sedang' => 'Sedang', 'rendah' => 'Rendah', 'noise' => 'Noise'];
?>

<link rel="stylesheet" href="https://unpkg.com/leaflet@1.7.1/dist/leaflet.css" />
<script src="https://unpkg.com/leaflet@1.7.1/dist/leaflet.js"></script>

<div class="body-wrapper">
<div class="container-fluid py-4">

    <!-- Breadcrumb -->
    <nav aria-label="breadcrumb" class="mb-3">
        <ol class="breadcrumb bg-light p-3 rounded">
            <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="./" class="text-decoration-none">Analisis DBSCAN</a></li>
            <li class="breadcrumb-item active">Tracking Cluster</li>
        </ol>
        <h4 class="fw-bold">Tracking Perubahan Cluster per Tahun</h4>
    </nav>

    <?php if (empty($years)): ?>
    <div class="alert alert-warning">
        <i class="ti ti-alert-triangle me-2"></i>
        Belum ada data hasil clustering yang tersimpan. Jalankan analisis DBSCAN terlebih dahulu untuk setiap tahun.
    </div>
    <?php else: ?>

    <!-- Info -->
    <div class="alert alert-info mb-4">
        <i class="ti ti-info-circle me-2"></i>
        Menampilkan perkembangan cluster tiap provinsi dari tahun <strong><?= min($years) ?></strong>
        sampai <strong><?= max($years) ?></strong>.
        Data diambil dari analisis terbaru per tahun.
        <?php if (count($all_provinces) > 0 && count(current($matrix) ?: []) == 0): ?>
        <br><strong>Catatan:</strong> Untuk data lama, re-run analisis DBSCAN agar hasil tersimpan ke tabel tracking.
        <?php endif; ?>
    </div>

    <!-- Stat cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card text-center border-0 shadow-sm">
                <div class="card-body">
                    <h3 class="fw-bold text-primary"><?= count($years) ?></h3>
                    <p class="text-muted mb-0">Tahun Dianalisis</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-0 shadow-sm">
                <div class="card-body">
                    <h3 class="fw-bold text-primary"><?= count($all_provinces) ?></h3>
                    <p class="text-muted mb-0">Total Provinsi</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-0 shadow-sm">
                <div class="card-body">
                    <?php
                    $changed = 0;
                    foreach ($all_provinces as $prov) {
                        $cats = [];
                        foreach ($years as $y) {
                            if (isset($matrix[$prov][$y])) $cats[] = $matrix[$prov][$y]['kategori'];
                        }
                        if (count(array_unique($cats)) > 1) $changed++;
                    }
                    ?>
                    <h3 class="fw-bold text-warning"><?= $changed ?></h3>
                    <p class="text-muted mb-0">Provinsi Berubah Cluster</p>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card text-center border-0 shadow-sm">
                <div class="card-body">
                    <h3 class="fw-bold text-success"><?= count($all_provinces) - $changed ?></h3>
                    <p class="text-muted mb-0">Provinsi Stabil</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-body d-flex align-items-center gap-3 flex-wrap">
            <label class="fw-bold mb-0">Filter Kategori:</label>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="f_tinggi" value="tinggi" checked onchange="filterTable()">
                <label class="form-check-label" for="f_tinggi"><span class="badge bg-danger">Tinggi</span></label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="f_sedang" value="sedang" checked onchange="filterTable()">
                <label class="form-check-label" for="f_sedang"><span class="badge bg-warning">Sedang</span></label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="f_rendah" value="rendah" checked onchange="filterTable()">
                <label class="form-check-label" for="f_rendah"><span class="badge bg-success">Rendah</span></label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="checkbox" id="f_noise" value="noise" checked onchange="filterTable()">
                <label class="form-check-label" for="f_noise"><span class="badge bg-info">Noise</span></label>
            </div>
            <div class="ms-auto form-check form-switch">
                <input class="form-check-input" type="checkbox" id="f_changed" onchange="filterTable()">
                <label class="form-check-label fw-bold" for="f_changed">Hanya yang berubah</label>
            </div>
        </div>
    </div>

    <!-- Peta Tracking -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-light d-flex align-items-center justify-content-between flex-wrap gap-2">
            <h6 class="fw-bold mb-0"><i class="ti ti-map-pin me-2"></i>Peta Sebaran Cluster per Tahun</h6>
            <div class="d-flex gap-2 flex-wrap" id="yearBtnGroup">
                <?php foreach ($years as $i => $y): ?>
                <button class="btn btn-sm <?= $i === 0 ? 'btn-primary' : 'btn-outline-secondary' ?> year-btn"
                        data-year="<?= $y ?>" onclick="switchYear(<?= $y ?>)"><?= $y ?></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="card-body p-0">
            <div id="trackingMap" style="height:420px; width:100%;"></div>
        </div>
        <div class="card-footer bg-light d-flex flex-wrap gap-3 align-items-center">
            <span class="fw-bold small">Keterangan:</span>
            <span><span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:#dc3545;vertical-align:middle;" class="me-1"></span>Tinggi</span>
            <span><span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:#ffc107;vertical-align:middle;" class="me-1"></span>Sedang</span>
            <span><span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:#198754;vertical-align:middle;" class="me-1"></span>Rendah</span>
            <span><span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:#0dcaf0;vertical-align:middle;" class="me-1"></span>Noise</span>
            <span><span style="display:inline-block;width:14px;height:14px;border-radius:50%;background:#6c757d;vertical-align:middle;" class="me-1"></span>Belum ada data</span>
            <span class="ms-auto text-muted small"><i class="ti ti-arrows-exchange me-1"></i>= berubah dari tahun sebelumnya</span>
        </div>
    </div>

    <!-- Tabel Matrix -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-light">
            <h6 class="fw-bold mb-0"><i class="ti ti-table me-2"></i>Matrix Cluster Provinsi per Tahun</h6>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-bordered table-sm mb-0" id="trackingTable">
                    <thead class="table-dark text-center">
                        <tr>
                            <th style="min-width:180px; position:sticky; left:0; z-index:2; background:#212529;">Provinsi</th>
                            <?php foreach ($years as $y): ?>
                            <th style="min-width:110px;"><?= $y ?><br><small class="fw-normal opacity-75">ε=<?= $histories[$y]['eps'] ?> m=<?= $histories[$y]['min_samples'] ?></small></th>
                            <?php endforeach; ?>
                            <th style="min-width:80px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($all_provinces as $prov):
                            $prov_cats = [];
                            foreach ($years as $y) {
                                if (isset($matrix[$prov][$y])) $prov_cats[] = $matrix[$prov][$y]['kategori'];
                            }
                            $is_changed = count(array_unique($prov_cats)) > 1;
                            $has_data   = !empty($prov_cats);
                        ?>
                        <tr class="tracking-row <?= $is_changed ? 'row-changed' : 'row-stable' ?>" data-changed="<?= $is_changed ? '1' : '0' ?>">
                            <td style="position:sticky; left:0; z-index:1; background:#fff; font-weight:600;">
                                <?= htmlspecialchars($prov) ?>
                                <?php if ($is_changed): ?>
                                <i class="ti ti-arrows-exchange text-warning ms-1" title="Cluster berubah"></i>
                                <?php endif; ?>
                            </td>
                            <?php foreach ($years as $y):
                                $cell = $matrix[$prov][$y] ?? null;
                            ?>
                            <td class="text-center">
                                <?php if ($cell): ?>
                                    <?php $badge = $kat_badge[$cell['kategori']] ?? 'secondary'; ?>
                                    <span class="badge bg-<?= $badge ?> kat-badge" data-kat="<?= $cell['kategori'] ?>">
                                        <?= $kat_label[$cell['kategori']] ?? ucfirst($cell['kategori']) ?>
                                    </span>
                                <?php else: ?>
                                    <span class="text-muted small">—</span>
                                <?php endif; ?>
                            </td>
                            <?php endforeach; ?>
                            <td class="text-center">
                                <?php if (!$has_data): ?>
                                    <span class="badge bg-secondary">Belum ada</span>
                                <?php elseif ($is_changed): ?>
                                    <span class="badge bg-warning text-dark">Berubah</span>
                                <?php else: ?>
                                    <span class="badge bg-success">Stabil</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Chart: Jumlah Provinsi per Kategori per Tahun -->
    <?php if (count($years) >= 2): ?>
    <div class="row mb-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light">
                    <h6 class="fw-bold mb-0"><i class="ti ti-chart-line me-2"></i>Tren Jumlah Provinsi per Cluster</h6>
                </div>
                <div class="card-body">
                    <div id="chartTren"></div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-light">
                    <h6 class="fw-bold mb-0"><i class="ti ti-arrows-exchange me-2"></i>Provinsi Berubah Cluster</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" style="max-height:320px; overflow-y:auto;">
                        <?php foreach ($all_provinces as $prov):
                            $cats = [];
                            foreach ($years as $y) {
                                if (isset($matrix[$prov][$y])) $cats[$y] = $matrix[$prov][$y]['kategori'];
                            }
                            if (count(array_unique($cats)) <= 1) continue;
                        ?>
                        <div class="list-group-item py-2">
                            <div class="fw-bold small"><?= htmlspecialchars($prov) ?></div>
                            <div class="d-flex flex-wrap gap-1 mt-1">
                                <?php foreach ($cats as $y => $kat): ?>
                                <span class="badge bg-<?= $kat_badge[$kat] ?? 'secondary' ?>"><?= $y ?>: <?= $kat_label[$kat] ?? $kat ?></span>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php if ($changed == 0): ?>
                        <div class="list-group-item text-muted text-center py-4">Tidak ada provinsi yang berubah cluster</div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <?php endif; ?>
</div>
</div>

<script>
// Data matrix dari PHP
var matrixData = <?= json_encode($matrix) ?>;
var coordsData = <?= json_encode($prov_coords) ?>;
var yearsData  = <?= json_encode($years) ?>;

var katColor = { tinggi: '#dc3545', sedang: '#ffc107', rendah: '#198754', noise: '#0dcaf0' };
var trackingMap, markersLayer;

function initTrackingMap() {
    trackingMap = L.map('trackingMap', { zoomControl: true, scrollWheelZoom: false }).setView([-2.5, 118], 5);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '© OpenStreetMap contributors', maxZoom: 10
    }).addTo(trackingMap);
    markersLayer = L.layerGroup().addTo(trackingMap);

    if (yearsData.length > 0) switchYear(yearsData[0]);
}

function switchYear(year) {
    markersLayer.clearLayers();

    var prevYear = null;
    var yIdx = yearsData.indexOf(year);
    if (yIdx > 0) prevYear = yearsData[yIdx - 1];

    // Update tombol aktif
    document.querySelectorAll('.year-btn').forEach(function(btn) {
        var isActive = parseInt(btn.dataset.year) === year;
        btn.className = 'btn btn-sm year-btn ' + (isActive ? 'btn-primary' : 'btn-outline-secondary');
    });

    Object.keys(coordsData).forEach(function(prov) {
        var coord = coordsData[prov];
        if (!coord || !coord.lat || !coord.lng) return;

        var cell    = (matrixData[prov] && matrixData[prov][year]) ? matrixData[prov][year] : null;
        var prevCell = (prevYear && matrixData[prov] && matrixData[prov][prevYear]) ? matrixData[prov][prevYear] : null;

        var color   = cell ? (katColor[cell.kategori] || '#6c757d') : '#6c757d';
        var changed = cell && prevCell && cell.kategori !== prevCell.kategori;

        var marker = L.circleMarker([coord.lat, coord.lng], {
            radius: 9,
            fillColor: color,
            color: changed ? '#fff' : color,
            weight: changed ? 3 : 1,
            opacity: 1,
            fillOpacity: 0.85,
        });

        var kat    = cell ? (cell.kategori.charAt(0).toUpperCase() + cell.kategori.slice(1)) : '—';
        var prevKat = prevCell ? (prevCell.kategori.charAt(0).toUpperCase() + prevCell.kategori.slice(1)) : null;
        var changeInfo = changed ? '<br><span style="color:#ffc107;">⇄ Berubah dari ' + prevKat + ' (' + prevYear + ')</span>' : '';
        if (!cell) changeInfo = '<br><span class="text-muted">Belum ada data untuk tahun ini</span>';

        marker.bindTooltip('<b>' + prov + '</b><br>Tahun: ' + year + '<br>Kategori: <b>' + kat + '</b>' + changeInfo, {
            permanent: false, direction: 'top', className: 'leaflet-tooltip'
        });

        markersLayer.addLayer(marker);
    });
}

window.addEventListener('load', function () {
    initTrackingMap();
    <?php if (count($years) >= 2):
        // Hitung jumlah per kategori per tahun
        $tren = ['tinggi' => [], 'sedang' => [], 'rendah' => [], 'noise' => []];
        foreach ($years as $y) {
            $cnt = ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0, 'noise' => 0];
            foreach ($all_provinces as $prov) {
                if (isset($matrix[$prov][$y])) {
                    $kat = $matrix[$prov][$y]['kategori'];
                    if (isset($cnt[$kat])) $cnt[$kat]++;
                }
            }
            foreach ($tren as $k => &$arr) $arr[] = $cnt[$k];
        }
    ?>
    new ApexCharts(document.getElementById('chartTren'), {
        chart: { type: 'line', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
        series: [
            { name: 'Tinggi', data: <?= json_encode($tren['tinggi']) ?>, color: '#dc3545' },
            { name: 'Sedang', data: <?= json_encode($tren['sedang']) ?>, color: '#ffc107' },
            { name: 'Rendah', data: <?= json_encode($tren['rendah']) ?>, color: '#198754' },
            { name: 'Noise',  data: <?= json_encode($tren['noise'])  ?>, color: '#0dcaf0' },
        ],
        xaxis: { categories: <?= json_encode($years) ?>, title: { text: 'Tahun' } },
        yaxis: { title: { text: 'Jumlah Provinsi' }, min: 0, forceNiceScale: true },
        stroke: { width: 3, curve: 'smooth' },
        markers: { size: 6 },
        legend: { position: 'top' },
        tooltip: { y: { formatter: function(v){ return v + ' provinsi'; } } },
        grid: { borderColor: '#f1f1f1' },
    }).render();
    <?php endif; ?>
});

function filterTable() {
    var showKats = [];
    ['tinggi','sedang','rendah','noise'].forEach(function(k){
        if (document.getElementById('f_'+k).checked) showKats.push(k);
    });
    var onlyChanged = document.getElementById('f_changed').checked;

    document.querySelectorAll('#trackingTable tbody tr').forEach(function(row) {
        var isChanged = row.dataset.changed === '1';
        if (onlyChanged && !isChanged) { row.style.display = 'none'; return; }

        // Cek apakah baris ini punya badge yang sesuai filter
        var badges = row.querySelectorAll('.kat-badge');
        var hasMatch = false;
        badges.forEach(function(b){ if (showKats.includes(b.dataset.kat)) hasMatch = true; });
        row.style.display = (badges.length === 0 || hasMatch) ? '' : 'none';
    });
}
</script>

<?php include '../layout/footers.php'; ?>
