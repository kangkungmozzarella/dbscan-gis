<?php
// Pemetaan provinsi ke pulau/wilayah kepulauan, untuk analisis pola regional

function get_provinsi_pulau_map() {
    return [
        'Aceh' => 'Sumatera', 'Sumatera Utara' => 'Sumatera', 'Sumatera Barat' => 'Sumatera',
        'Riau' => 'Sumatera', 'Jambi' => 'Sumatera', 'Sumatera Selatan' => 'Sumatera',
        'Bengkulu' => 'Sumatera', 'Lampung' => 'Sumatera',
        'Kepulauan Bangka Belitung' => 'Sumatera', 'Kepulauan Riau' => 'Sumatera',

        'DKI Jakarta' => 'Jawa', 'Jawa Barat' => 'Jawa', 'Jawa Tengah' => 'Jawa',
        'DI Yogyakarta' => 'Jawa', 'Jawa Timur' => 'Jawa', 'Banten' => 'Jawa',

        'Bali' => 'Bali & Nusa Tenggara', 'Nusa Tenggara Barat' => 'Bali & Nusa Tenggara',
        'Nusa Tenggara Timur' => 'Bali & Nusa Tenggara',

        'Kalimantan Barat' => 'Kalimantan', 'Kalimantan Tengah' => 'Kalimantan',
        'Kalimantan Selatan' => 'Kalimantan', 'Kalimantan Timur' => 'Kalimantan',
        'Kalimantan Utara' => 'Kalimantan',

        'Sulawesi Utara' => 'Sulawesi', 'Sulawesi Tengah' => 'Sulawesi',
        'Sulawesi Selatan' => 'Sulawesi', 'Sulawesi Tenggara' => 'Sulawesi',
        'Gorontalo' => 'Sulawesi', 'Sulawesi Barat' => 'Sulawesi',

        'Maluku' => 'Maluku & Papua', 'Maluku Utara' => 'Maluku & Papua',
        'Papua' => 'Maluku & Papua', 'Papua Barat' => 'Maluku & Papua',
        'Papua Selatan' => 'Maluku & Papua', 'Papua Tengah' => 'Maluku & Papua',
        'Papua Pegunungan' => 'Maluku & Papua', 'Papua Barat Daya' => 'Maluku & Papua',
    ];
}

function compute_pola_pulau($raw_data, $cluster_labels, $cluster_categories) {
    $map = get_provinsi_pulau_map();
    $order = ['Sumatera', 'Jawa', 'Bali & Nusa Tenggara', 'Kalimantan', 'Sulawesi', 'Maluku & Papua'];
    $islands = [];
    foreach ($order as $pulau) {
        $islands[$pulau] = ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0, 'noise' => 0, 'total' => 0, 'provinsi' => []];
    }

    foreach ($raw_data as $i => $row) {
        $pulau = $map[$row['provinsi']] ?? 'Lainnya';
        if (!isset($islands[$pulau])) {
            $islands[$pulau] = ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0, 'noise' => 0, 'total' => 0, 'provinsi' => []];
        }
        $label = $cluster_labels[$i];
        $kategori = ($label == -2) ? 'noise' : ($cluster_categories[$label] ?? 'rendah');
        $islands[$pulau][$kategori]++;
        $islands[$pulau]['total']++;
        $islands[$pulau]['provinsi'][] = [
            'nama'     => $row['provinsi'],
            'kategori' => $kategori,
            'lat'      => $row['latitude'],
            'lng'      => $row['longitude'],
        ];
    }
    return $islands;
}

function dominan_kategori_pulau($stat) {
    $cats = ['tinggi' => $stat['tinggi'], 'sedang' => $stat['sedang'], 'rendah' => $stat['rendah'], 'noise' => $stat['noise']];
    $max = max($cats);
    if ($max == 0) return null;
    $top = array_keys(array_filter($cats, fn($v) => $v === $max));
    return count($top) > 1 ? 'campuran' : $top[0];
}

function deskripsi_kategori($kategori) {
    $deskripsi = [
        'tinggi' => 'padat penduduk dan/atau pertumbuhan demografis yang dinamis',
        'sedang' => 'karakteristik demografis menengah, mendekati rata-rata nasional',
        'rendah' => 'kepadatan penduduk lebih jarang dan pertumbuhan yang relatif moderat',
        'noise' => 'karakteristik demografis yang menyimpang dari pola provinsi lain di wilayah tersebut (outlier)',
    ];
    return $deskripsi[$kategori] ?? 'pola yang tidak terklasifikasi';
}

function render_pola_pulau_section($raw_data, $cluster_labels, $cluster_categories, $tahun) {
    $islands = compute_pola_pulau($raw_data, $cluster_labels, $cluster_categories);
    $color_map = ['tinggi' => 'danger', 'sedang' => 'warning', 'rendah' => 'success', 'noise' => 'secondary', 'campuran' => 'dark'];

    $total_nasional = ['tinggi' => 0, 'sedang' => 0, 'rendah' => 0, 'noise' => 0, 'total' => 0];
    foreach ($islands as $stat) {
        $total_nasional['tinggi'] += $stat['tinggi'];
        $total_nasional['sedang'] += $stat['sedang'];
        $total_nasional['rendah'] += $stat['rendah'];
        $total_nasional['noise'] += $stat['noise'];
        $total_nasional['total'] += $stat['total'];
    }

    $pulau_tinggi_terbanyak = null; $max_tinggi = -1;
    $pulau_rendah_terbanyak = null; $max_rendah = -1;
    foreach ($islands as $nama_pulau => $stat) {
        if ($stat['total'] == 0) continue;
        if ($stat['tinggi'] > $max_tinggi) { $max_tinggi = $stat['tinggi']; $pulau_tinggi_terbanyak = $nama_pulau; }
        if ($stat['rendah'] > $max_rendah) { $max_rendah = $stat['rendah']; $pulau_rendah_terbanyak = $nama_pulau; }
    }

    ob_start();
    ?>
    <div class="row mt-4">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-header bg-light">
                    <h5 class="card-title fw-bold mb-0">
                        <span class="badge bg-dark me-2">7</span>Pola Sebaran Cluster per Pulau & Nasional - Tahun <?= htmlspecialchars($tahun) ?>
                    </h5>
                </div>
                <div class="card-body">
                    <p class="text-muted">Hasil clustering dikelompokkan berdasarkan wilayah kepulauan untuk melihat pola karakteristik demografis tiap region.</p>

                    <!-- Tabel Ringkasan per Pulau -->
                    <div class="table-responsive mb-4">
                        <table class="table table-bordered table-sm">
                            <thead class="bg-light">
                                <tr class="text-center">
                                    <th>No</th>
                                    <th>Pulau / Wilayah</th>
                                    <th>Jumlah Provinsi</th>
                                    <th>Cluster Tinggi</th>
                                    <th>Cluster Sedang</th>
                                    <th>Cluster Rendah</th>
                                    <th>Noise</th>
                                    <th>Pola Dominan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1; foreach ($islands as $nama_pulau => $stat): if ($stat['total'] == 0) continue; ?>
                                <?php $dominan = dominan_kategori_pulau($stat); ?>
                                <tr class="text-center">
                                    <td><?= $no++ ?></td>
                                    <td class="text-start fw-bold"><?= htmlspecialchars($nama_pulau) ?></td>
                                    <td><?= $stat['total'] ?></td>
                                    <td><span class="badge bg-danger"><?= $stat['tinggi'] ?></span></td>
                                    <td><span class="badge bg-warning"><?= $stat['sedang'] ?></span></td>
                                    <td><span class="badge bg-success"><?= $stat['rendah'] ?></span></td>
                                    <td><span class="badge bg-secondary"><?= $stat['noise'] ?></span></td>
                                    <td>
                                        <?php if ($dominan === 'campuran'): ?>
                                            <span class="badge bg-dark">Campuran (Seri)</span>
                                        <?php elseif ($dominan): ?>
                                            <span class="badge bg-<?= $color_map[$dominan] ?>">Mayoritas <?= ucfirst($dominan) ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Tidak ada dominasi</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr class="text-center fw-bold bg-light">
                                    <td colspan="2">Total Nasional</td>
                                    <td><?= $total_nasional['total'] ?></td>
                                    <td><?= $total_nasional['tinggi'] ?></td>
                                    <td><?= $total_nasional['sedang'] ?></td>
                                    <td><?= $total_nasional['rendah'] ?></td>
                                    <td><?= $total_nasional['noise'] ?></td>
                                    <td>-</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <!-- Detail Provinsi per Pulau -->
                    <?php
                    $island_centers = [
                        'Sumatera'             => ['lat' => -0.5,  'lng' => 102.0, 'zoom' => 5],
                        'Jawa'                 => ['lat' => -7.3,  'lng' => 110.0, 'zoom' => 7],
                        'Bali & Nusa Tenggara' => ['lat' => -8.6,  'lng' => 117.5, 'zoom' => 6],
                        'Kalimantan'           => ['lat' =>  0.5,  'lng' => 114.0, 'zoom' => 5],
                        'Sulawesi'             => ['lat' => -2.0,  'lng' => 121.5, 'zoom' => 5],
                        'Maluku & Papua'       => ['lat' => -4.0,  'lng' => 133.0, 'zoom' => 5],
                    ];
                    $cluster_color_js = ['tinggi' => 'red', 'sedang' => 'orange', 'rendah' => 'green', 'noise' => '#0dcaf0'];
                    $tahun_id = preg_replace('/[^0-9]/', '', $tahun);
                    $maps_js = [];
                    ?>
                    <div class="accordion mb-4" id="accordionPulau<?= $tahun_id ?>">
                        <?php $idx = 0; foreach ($islands as $nama_pulau => $stat): if ($stat['total'] == 0) continue; $idx++;
                            $accId  = 'pulau' . $tahun_id . '_' . $idx;
                            $mapId  = 'minimap_' . $tahun_id . '_' . $idx;
                            $center = $island_centers[$nama_pulau] ?? ['lat' => -2.5, 'lng' => 118.0, 'zoom' => 4];

                            // Kumpulkan data marker untuk JS
                            $markers_js = [];
                            foreach ($stat['provinsi'] as $p) {
                                $markers_js[] = [
                                    'lat'      => (float)$p['lat'],
                                    'lng'      => (float)$p['lng'],
                                    'nama'     => $p['nama'],
                                    'kategori' => ucfirst($p['kategori']),
                                    'color'    => $cluster_color_js[$p['kategori']] ?? 'gray',
                                ];
                            }
                            $maps_js[] = ['id' => $mapId, 'accId' => $accId, 'center' => $center, 'markers' => $markers_js];
                        ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $accId ?>">
                                    <strong><?= htmlspecialchars($nama_pulau) ?></strong>&nbsp;(<?= $stat['total'] ?> provinsi)
                                </button>
                            </h2>
                            <div id="<?= $accId ?>" class="accordion-collapse collapse" data-bs-parent="#accordionPulau<?= $tahun_id ?>">
                                <div class="accordion-body">

                                    <!-- Mini Peta Pulau -->
                                    <p class="fw-bold mb-1 text-muted" style="font-size:0.85rem;">Peta Sebaran Cluster – <?= htmlspecialchars($nama_pulau) ?></p>
                                    <div id="<?= $mapId ?>" style="height:380px; border-radius:10px; border:1px solid #dee2e6;" class="mb-3"></div>

                                    <!-- Legenda mini peta -->
                                    <div class="d-flex flex-wrap gap-3 mb-3">
                                        <?php foreach (['tinggi'=>'danger','sedang'=>'warning','rendah'=>'success','noise'=>'secondary'] as $kat=>$col): if ($stat[$kat] == 0) continue; ?>
                                        <span><span style="display:inline-block;width:12px;height:12px;border-radius:50%;background:<?= $cluster_color_js[$kat] ?? '#0dcaf0' ?>;vertical-align:middle;"></span> <?= ucfirst($kat) ?></span>
                                        <?php endforeach; ?>
                                    </div>

                                    <!-- Daftar per Kategori Cluster -->
                                    <?php foreach (['tinggi'=>'danger','sedang'=>'warning','rendah'=>'success','noise'=>'secondary'] as $kat=>$col):
                                        $list = array_filter($stat['provinsi'], fn($p) => $p['kategori'] === $kat);
                                        if (empty($list)) continue; ?>
                                    <div class="mb-2">
                                        <div class="fw-bold mb-1">
                                            <span class="badge bg-<?= $col ?>"><?= ucfirst($kat) ?></span>
                                            <span class="text-muted" style="font-size:0.85rem;">(<?= count($list) ?> provinsi)</span>
                                        </div>
                                        <div class="ps-2">
                                            <?php foreach ($list as $p): ?>
                                                <span class="badge bg-<?= $col ?> bg-opacity-25 text-dark border border-<?= $col ?> me-1 mb-1"><?= htmlspecialchars($p['nama']) ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>

                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- JS: Inisialisasi mini peta per pulau -->
                    <script>
                    (function() {
                        var miniMaps = <?php
                            $out = [];
                            foreach ($maps_js as $m) {
                                $out[] = [
                                    'id'      => $m['id'],
                                    'accId'   => $m['accId'],
                                    'lat'     => $m['center']['lat'],
                                    'lng'     => $m['center']['lng'],
                                    'zoom'    => $m['center']['zoom'],
                                    'markers' => $m['markers'],
                                ];
                            }
                            echo json_encode($out);
                        ?>;

                        var leafletMaps = {};

                        function initMiniMap(cfg) {
                            if (leafletMaps[cfg.id]) return;
                            var m = L.map(cfg.id, {
                                center: [cfg.lat, cfg.lng],
                                zoom: cfg.zoom,
                                dragging: false,
                                zoomControl: false,
                                scrollWheelZoom: false,
                                doubleClickZoom: false,
                                touchZoom: false,
                            });
                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                attribution: '&copy; OpenStreetMap'
                            }).addTo(m);
                            cfg.markers.forEach(function(mk) {
                                L.circleMarker([mk.lat, mk.lng], {
                                    color: 'white', weight: 1.5,
                                    fillColor: mk.color, fillOpacity: 0.9, radius: 7
                                }).bindTooltip('<b>' + mk.nama + '</b><br>' + mk.kategori, {sticky: true}).addTo(m);
                            });
                            leafletMaps[cfg.id] = m;
                        }

                        miniMaps.forEach(function(cfg) {
                            var accEl = document.getElementById(cfg.accId);
                            if (accEl) {
                                accEl.addEventListener('shown.bs.collapse', function() {
                                    initMiniMap(cfg);
                                    if (leafletMaps[cfg.id]) leafletMaps[cfg.id].invalidateSize();
                                });
                            }
                        });
                    })();
                    </script>

                    <!-- Ringkasan Nasional -->
                    <h6 class="fw-bold text-primary">Pola Keseluruhan Indonesia</h6>
                    <div class="row mb-3">
                        <div class="col-md-3">
                            <div class="card bg-danger text-white text-center">
                                <div class="card-body">
                                    <h4><?= $total_nasional['tinggi'] ?></h4>
                                    <p class="mb-0"><?= $total_nasional['total'] ? round($total_nasional['tinggi'] / $total_nasional['total'] * 100, 1) : 0 ?>% Tinggi</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white text-center">
                                <div class="card-body">
                                    <h4><?= $total_nasional['sedang'] ?></h4>
                                    <p class="mb-0"><?= $total_nasional['total'] ? round($total_nasional['sedang'] / $total_nasional['total'] * 100, 1) : 0 ?>% Sedang</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white text-center">
                                <div class="card-body">
                                    <h4><?= $total_nasional['rendah'] ?></h4>
                                    <p class="mb-0"><?= $total_nasional['total'] ? round($total_nasional['rendah'] / $total_nasional['total'] * 100, 1) : 0 ?>% Rendah</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-secondary text-white text-center">
                                <div class="card-body">
                                    <h4><?= $total_nasional['noise'] ?></h4>
                                    <p class="mb-0"><?= $total_nasional['total'] ? round($total_nasional['noise'] / $total_nasional['total'] * 100, 1) : 0 ?>% Noise</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Grafik Distribusi Cluster -->
                    <?php
                    $chart_id_bar   = 'chart_bar_'   . $tahun_id;
                    $chart_id_donut = 'chart_donut_' . $tahun_id;

                    $chart_islands  = [];
                    $chart_tinggi   = [];
                    $chart_sedang   = [];
                    $chart_rendah   = [];
                    $chart_noise    = [];
                    foreach ($islands as $nama_pulau => $stat) {
                        if ($stat['total'] == 0) continue;
                        $chart_islands[] = $nama_pulau;
                        $chart_tinggi[]  = $stat['tinggi'];
                        $chart_sedang[]  = $stat['sedang'];
                        $chart_rendah[]  = $stat['rendah'];
                        $chart_noise[]   = $stat['noise'];
                    }
                    ?>
                    <div class="row mb-4">
                        <!-- Stacked Bar per Pulau -->
                        <div class="col-lg-7 mb-3">
                            <div class="card h-100">
                                <div class="card-header bg-light">
                                    <h6 class="fw-bold mb-0">Distribusi Cluster per Pulau – Tahun <?= htmlspecialchars($tahun) ?></h6>
                                </div>
                                <div class="card-body">
                                    <div id="<?= $chart_id_bar ?>"></div>
                                </div>
                            </div>
                        </div>
                        <!-- Donut Nasional -->
                        <div class="col-lg-5 mb-3">
                            <div class="card h-100">
                                <div class="card-header bg-light">
                                    <h6 class="fw-bold mb-0">Komposisi Cluster Nasional – Tahun <?= htmlspecialchars($tahun) ?></h6>
                                </div>
                                <div class="card-body d-flex align-items-center justify-content-center">
                                    <div id="<?= $chart_id_donut ?>" style="width:100%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <script>
                    window.addEventListener('load', function() {
                        var COLORS = { tinggi:'#dc3545', sedang:'#ffc107', rendah:'#198754', noise:'#0dcaf0' };

                        // Stacked Horizontal Bar
                        new ApexCharts(document.getElementById('<?= $chart_id_bar ?>'), {
                            chart: { type: 'bar', height: 320, stacked: true, toolbar: { show: false },
                                     fontFamily: 'inherit' },
                            plotOptions: { bar: { horizontal: true, borderRadius: 3, dataLabels: { total: { enabled: true, style: { fontSize: '12px', fontWeight: 600 } } } } },
                            series: [
                                { name: 'Tinggi', data: <?= json_encode($chart_tinggi) ?>, color: COLORS.tinggi },
                                { name: 'Sedang', data: <?= json_encode($chart_sedang) ?>, color: COLORS.sedang },
                                { name: 'Rendah', data: <?= json_encode($chart_rendah) ?>, color: COLORS.rendah },
                                { name: 'Noise',  data: <?= json_encode($chart_noise)  ?>, color: COLORS.noise  },
                            ],
                            xaxis: { categories: <?= json_encode($chart_islands) ?>, labels: { formatter: function(v){ return parseInt(v) + ' prov'; } } },
                            legend: { position: 'top' },
                            tooltip: { y: { formatter: function(v){ return v + ' provinsi'; } } },
                            grid: { borderColor: '#f1f1f1' },
                            fill: { opacity: 1 },
                        }).render();

                        // Donut Nasional
                        new ApexCharts(document.getElementById('<?= $chart_id_donut ?>'), {
                            chart: { type: 'donut', height: 320, toolbar: { show: false }, fontFamily: 'inherit' },
                            series: [<?= $total_nasional['tinggi'] ?>, <?= $total_nasional['sedang'] ?>, <?= $total_nasional['rendah'] ?>, <?= $total_nasional['noise'] ?>],
                            labels: ['Cluster Tinggi', 'Cluster Sedang', 'Cluster Rendah', 'Noise'],
                            colors: [COLORS.tinggi, COLORS.sedang, COLORS.rendah, COLORS.noise],
                            legend: { position: 'bottom' },
                            dataLabels: { formatter: function(val, opts) { return opts.w.globals.series[opts.seriesIndex] + ' prov (' + Math.round(val) + '%)'; } },
                            tooltip: { y: { formatter: function(v){ return v + ' provinsi'; } } },
                            plotOptions: { pie: { donut: { size: '65%', labels: { show: true, total: { show: true, label: 'Total', formatter: function(w){ return w.globals.seriesTotals.reduce(function(a,b){return a+b;},0) + ' prov'; } } } } } },
                        }).render();
                    });
                    </script>

                    <div class="alert alert-info">
                        <h6 class="fw-bold"><i class="ti ti-notes"></i> Penjelasan Pola</h6>
                        <p>
                            Dari hasil clustering tahun <?= htmlspecialchars($tahun) ?>, secara nasional terdapat
                            <strong><?= $total_nasional['tinggi'] ?> provinsi</strong> pada klaster <strong>Tinggi</strong>,
                            <strong><?= $total_nasional['sedang'] ?> provinsi</strong> pada klaster <strong>Sedang</strong>, dan
                            <strong><?= $total_nasional['rendah'] ?> provinsi</strong> pada klaster <strong>Rendah</strong>
                            <?= $total_nasional['noise'] > 0 ? "(serta {$total_nasional['noise']} provinsi terdeteksi sebagai noise/outlier)" : "" ?>.
                        </p>
                        <ul class="mb-0">
                            <?php foreach ($islands as $nama_pulau => $stat): if ($stat['total'] == 0) continue; $dominan = dominan_kategori_pulau($stat); ?>
                                <li>
                                    <strong><?= htmlspecialchars($nama_pulau) ?></strong> (<?= $stat['total'] ?> provinsi):
                                    <?php if ($dominan === 'campuran'): ?>
                                        tidak menunjukkan dominasi tunggal karena terjadi seri antar klaster (lebih dari satu kategori dengan jumlah provinsi sama banyak).
                                    <?php elseif ($dominan): ?>
                                        didominasi klaster <strong><?= ucfirst($dominan) ?></strong>, mencerminkan
                                        <?= deskripsi_kategori($dominan) ?>.
                                    <?php else: ?>
                                        tidak menunjukkan dominasi klaster tertentu (tersebar merata atau seluruhnya noise).
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <?php if ($pulau_tinggi_terbanyak && $max_tinggi > 0): ?>
                        <p class="mt-2 mb-0">
                            Secara keseluruhan, wilayah <strong><?= htmlspecialchars($pulau_tinggi_terbanyak) ?></strong> menyumbang provinsi klaster Tinggi terbanyak,
                            sementara wilayah <strong><?= htmlspecialchars($pulau_rendah_terbanyak) ?></strong> menyumbang provinsi klaster Rendah terbanyak.
                            Pola ini menunjukkan adanya kesenjangan demografis antar wilayah kepulauan di Indonesia.
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <?php
    return ob_get_clean();
}
