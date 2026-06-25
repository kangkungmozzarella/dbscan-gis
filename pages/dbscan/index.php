<?php include '../../config/auth.php'; ?>
<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>
<?php include '../../config/koneksi.php'; ?>

<!-- Main wrapper -->
<div class="body-wrapper">
    <!-- Breadcrumb -->
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-light rounded-3 p-3">
                        <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">Analisis DBSCAN</li>
                    </ol>
                    <h4 class="fw-bold mt-2">Analisis Clustering DBSCAN</h4>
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

        <!-- Form Analisis DBSCAN -->
        <div class="row">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Parameter Analisis DBSCAN</h5>
                        <p class="text-muted mb-4">Pilih tahun dan parameter untuk melakukan clustering demografis provinsi Indonesia</p>
                        
                        <form action="algoritma.php" method="POST" class="needs-validation" novalidate>
                            <div class="row mb-3">
                                <div class="col-md-12">
                                    <label class="form-label fw-bold">Mode Analisis</label>
                                    <div class="d-flex gap-4 flex-wrap">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="mode" id="modeManual" value="manual" checked>
                                            <label class="form-check-label" for="modeManual">
                                                Manual (atur ε & min_samples sendiri)
                                            </label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="mode" id="modeAuto" value="auto">
                                            <label class="form-check-label" for="modeAuto">
                                                Otomatis &ndash; Cari 3 Cluster (Tinggi/Sedang/Rendah)
                                            </label>
                                        </div>
                                    </div>
                                    <small class="text-muted">Mode otomatis akan mencari kombinasi ε & min_samples yang menghasilkan tepat 3 cluster dengan kualitas (DBI) terbaik.</small>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="mb-3">
                                        <label for="tahun" class="form-label fw-bold">Pilih Tahun</label>
                                        <select class="form-select" id="tahun" name="tahun" required>
                                            <option value="">-- Pilih Tahun --</option>
                                            <?php
                                            $tahun_query = mysqli_query($koneksi, "SELECT DISTINCT tahun FROM tbl_dataset ORDER BY tahun ASC");
                                            while($tahun_row = mysqli_fetch_assoc($tahun_query)) {
                                                echo "<option value='" . $tahun_row['tahun'] . "'>" . $tahun_row['tahun'] . "</option>";
                                            }
                                            ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Silakan pilih tahun untuk analisis.
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4" id="epsGroup">
                                    <div class="mb-3">
                                        <label for="eps" class="form-label fw-bold">Epsilon (ε)</label>
                                        <input type="number" class="form-control" id="eps" name="eps"
                                               step="0.1" min="0.1" max="5.0" value="0.5" required>
                                        <div class="form-text">Jarak maksimum antar titik dalam satu cluster (0.1 - 5.0)</div>
                                        <div class="invalid-feedback">
                                            Masukkan nilai epsilon yang valid (0.1 - 5.0).
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4" id="minSamplesGroup">
                                    <div class="mb-3">
                                        <label for="min_samples" class="form-label fw-bold">Min Samples</label>
                                        <input type="number" class="form-control" id="min_samples" name="min_samples"
                                               min="2" max="20" value="2" required>
                                        <div class="form-text">Jumlah minimum titik untuk membentuk cluster (2 - 20)</div>
                                        <div class="invalid-feedback">
                                            Masukkan nilai min samples yang valid (2 - 20).
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row">
                                <div class="col-md-12">
                                    <div class="d-flex gap-2">
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="ti ti-chart-dots"></i> Jalankan Analisis DBSCAN
                                        </button>
                                        <button type="reset" class="btn btn-secondary px-4">
                                            <i class="ti ti-refresh"></i> Reset
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <!-- Info Parameter -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold mb-3">Informasi Parameter DBSCAN</h5>
                        <div class="row">
                            <div class="col-md-6">
                                <div class="alert alert-info">
                                    <h6 class="fw-bold mb-2"><i class="ti ti-info-circle"></i> Epsilon (ε)</h6>
                                    <p class="mb-1">Menentukan radius area pencarian neighbor untuk setiap titik data.</p>
                                    <ul class="mb-0">
                                        <li>Nilai kecil: Cluster lebih kecil dan ketat</li>
                                        <li>Nilai besar: Cluster lebih besar dan longgar</li>
                                        <li>Rekomendasi: 0.3 - 1.0 untuk data demografis</li>
                                    </ul>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="alert alert-warning">
                                    <h6 class="fw-bold mb-2"><i class="ti ti-users"></i> Min Samples</h6>
                                    <p class="mb-1">Jumlah minimum titik yang diperlukan untuk membentuk dense region.</p>
                                    <ul class="mb-0">
                                        <li>Nilai kecil: Lebih sensitif, banyak cluster kecil</li>
                                        <li>Nilai besar: Kurang sensitif, cluster lebih besar</li>
                                        <li>Rekomendasi: 3-5 untuk 34 provinsi</li>
                                    </ul>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- History Analisis -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h5 class="card-title fw-bold">Riwayat Analisis DBSCAN</h5>
                                <small class="text-muted">History clustering yang pernah dilakukan</small>
                            </div>
                            <div>
                                <span class="badge bg-info fs-6">
                                    Total History: 
                                    <?php
                                    $count_history = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM tbl_clustering_history");
                                    $count_result = mysqli_fetch_assoc($count_history);
                                    echo $count_result['total'];
                                    ?>
                                </span>
                            </div>
                        </div>

                        <!-- Filter History -->
                        <div class="row mb-3">
                            <div class="col-md-3">
                                <select class="form-select" id="filterTahunHistory" onchange="filterHistoryTable()">
                                    <option value="">Semua Tahun</option>
                                    <option value="2020">2020</option>
                                    <option value="2021">2021</option>
                                    <option value="2022">2022</option>
                                    <option value="2023">2023</option>
                                </select>
                            </div>
                            <div class="col-md-9 text-end">
                                <button class="btn btn-outline-danger btn-sm" onclick="confirmDeleteAllHistory()">
                                    <i class="ti ti-trash"></i> Hapus Semua History
                                </button>
                            </div>
                        </div>

                        <!-- History Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle" id="historyTable">
                                <thead class="bg-light">
                                    <tr class="text-center">
                                        <th>No</th>
                                        <th>Tahun</th>
                                        <th>Epsilon (ε)</th>
                                        <th>Min Samples</th>
                                        <th>DBI Score</th>
                                        <th>Total Clusters</th>
                                        <th>Tanggal Analisis</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Initialize row counter
                                    $no = 1;
                                    // Fetch history data
                                    $history_sql = mysqli_query($koneksi, "SELECT * FROM tbl_clustering_history ORDER BY created_at DESC");
                                    
                                    if(mysqli_num_rows($history_sql) > 0) {
                                        while ($history = mysqli_fetch_assoc($history_sql)) {
                                    ?>
                                            <tr class="text-center">
                                                <td><?= $no++ ?></td>
                                                <td><?= $history['tahun']; ?></td>
                                                <td><?= $history['eps']; ?></td>
                                                <td><?= $history['min_samples']; ?></td>
                                                <td>
                                                    <?php if($history['dbi_score']): ?>
                                                        <span class="badge bg-success"><?= number_format($history['dbi_score'], 4); ?></span>
                                                    <?php else: ?>
                                                        <span class="badge bg-secondary">-</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <span class="badge bg-primary"><?= $history['total_clusters']; ?></span>
                                                </td>
                                                <td><?= date('d/m/Y H:i', strtotime($history['created_at'])); ?></td>
                                                <td>
                                                    <div class="d-flex gap-1 justify-content-center">
                                                        <a href="view_result.php?id=<?= $history['id']; ?>" 
                                                           class="btn btn-sm btn-info" title="Lihat Hasil">
                                                            <i class="ti ti-eye"></i>
                                                        </a>
                                                        <a href="delete_history.php?id=<?= $history['id']; ?>" 
                                                           onclick="return confirm('Yakin ingin menghapus history analisis tahun <?= $history['tahun']; ?>?')" 
                                                           class="btn btn-sm btn-danger" title="Hapus">
                                                            <i class="ti ti-trash"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php 
                                        }
                                    } else {
                                    ?>
                                        <tr>
                                            <td colspan="8" class="text-center py-4">
                                                <div class="text-muted">
                                                    <i class="ti ti-chart-dots fs-1 mb-2"></i>
                                                    <p>Belum ada riwayat analisis DBSCAN.</p>
                                                    <p>Silakan jalankan analisis pertama Anda!</p>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- End History Table -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- JavaScript -->
<script>
// Form validation
(function() {
    'use strict';
    window.addEventListener('load', function() {
        var forms = document.getElementsByClassName('needs-validation');
        var validation = Array.prototype.filter.call(forms, function(form) {
            form.addEventListener('submit', function(event) {
                if (form.checkValidity() === false) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            }, false);
        });
    }, false);
})();

// Filter history table
function filterHistoryTable() {
    const tahunFilter = document.getElementById('filterTahunHistory').value;
    const table = document.getElementById('historyTable');
    const rows = table.getElementsByTagName('tbody')[0].getElementsByTagName('tr');
    
    for (let i = 0; i < rows.length; i++) {
        // Skip empty state row
        if (rows[i].cells.length === 1) continue;
        
        const tahunCell = rows[i].cells[1].textContent;
        const tahunMatch = tahunFilter === '' || tahunCell === tahunFilter;
        
        if (tahunMatch) {
            rows[i].style.display = '';
        } else {
            rows[i].style.display = 'none';
        }
    }
}

// Confirm delete all history
function confirmDeleteAllHistory() {
    if(confirm('Apakah Anda yakin ingin menghapus semua riwayat analisis? Tindakan ini tidak dapat dibatalkan.')) {
        window.location.href = 'delete_all_history.php';
    }
}

// Reset form
document.querySelector('button[type="reset"]').addEventListener('click', function() {
    document.querySelector('.needs-validation').classList.remove('was-validated');
    toggleModeAnalisis();
});

// Toggle Mode Analisis (Manual vs Otomatis 3 Cluster)
function toggleModeAnalisis() {
    var isAuto = document.getElementById('modeAuto').checked;
    var epsGroup = document.getElementById('epsGroup');
    var msGroup = document.getElementById('minSamplesGroup');
    var epsInput = document.getElementById('eps');
    var msInput = document.getElementById('min_samples');

    if (isAuto) {
        epsGroup.style.display = 'none';
        msGroup.style.display = 'none';
        epsInput.required = false;
        msInput.required = false;
    } else {
        epsGroup.style.display = '';
        msGroup.style.display = '';
        epsInput.required = true;
        msInput.required = true;
    }
}
document.getElementById('modeManual').addEventListener('change', toggleModeAnalisis);
document.getElementById('modeAuto').addEventListener('change', toggleModeAnalisis);
toggleModeAnalisis();
</script>

<?php include '../layout/footers.php'; ?>