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
        $islands[$pulau]['provinsi'][] = ['nama' => $row['provinsi'], 'kategori' => $kategori];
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
                    <div class="accordion mb-4" id="accordionPulau<?= preg_replace('/[^0-9]/', '', $tahun) ?>">
                        <?php $idx = 0; foreach ($islands as $nama_pulau => $stat): if ($stat['total'] == 0) continue; $idx++; $accId = 'pulau' . preg_replace('/[^0-9]/', '', $tahun) . '_' . $idx; ?>
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#<?= $accId ?>">
                                    <?= htmlspecialchars($nama_pulau) ?> (<?= $stat['total'] ?> provinsi)
                                </button>
                            </h2>
                            <div id="<?= $accId ?>" class="accordion-collapse collapse">
                                <div class="accordion-body">
                                    <?php foreach ($stat['provinsi'] as $p): ?>
                                        <span class="badge bg-<?= $color_map[$p['kategori']] ?> me-2 mb-2"><?= htmlspecialchars($p['nama']) ?> - <?= ucfirst($p['kategori']) ?></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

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
