<?php include '../../config_user/auth.php'; ?>
<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>

<div class="body-wrapper">
   <div class="container-fluid py-4">
       <!-- Breadcrumb -->
       <nav aria-label="breadcrumb" class="mb-4">
           <ol class="breadcrumb bg-light p-3 rounded">
               <li class="breadcrumb-item">
                   <a href="../dashboard/" class="text-decoration-none">Dashboard</a>
               </li>
               <li class="breadcrumb-item active" aria-current="page">Tentang</li>
           </ol>
           <h4 class="fw-bold">Tentang Sistem</h4>
       </nav>

       <!-- Content -->
       <div class="row">
           <div class="col-12">
               <div class="card mb-4">
                   <div class="card-body">
                       <h5 class="card-title fw-bold mb-4">Pemanfaatan Web GIS untuk Clustering Provinsi di Indonesia Berdasarkan Karakteristik Demografis Menggunakan Algoritma Density-Based Spatial Clustering of Applications with Noise (DBSCAN)</h5>
                       
                       <h6 class="fw-bold">Tujuan Penelitian</h6>
                       <p>Sistem ini dikembangkan untuk melakukan analisis pengelompokan (clustering) provinsi di Indonesia berdasarkan karakteristik demografis menggunakan algoritma DBSCAN. Tujuan penelitian ini adalah untuk mengidentifikasi pola dan karakteristik demografis yang serupa antar provinsi, serta memvisualisasikannya dalam bentuk Web GIS yang interaktif.</p>

                       <h6 class="fw-bold mt-4">Algoritma DBSCAN (Density-Based Spatial Clustering of Applications with Noise)</h6>
                       <p>DBSCAN adalah algoritma clustering berbasis kepadatan yang dapat menemukan cluster dengan bentuk arbitrer dan mengidentifikasi noise points. Algoritma ini dipilih karena:</p>
                       <ul>
                           <li>Tidak memerlukan penentuan jumlah cluster di awal (berbeda dengan K-means)</li>
                           <li>Mampu mendeteksi outlier/noise points dalam data</li>
                           <li>Dapat menemukan cluster dengan bentuk yang tidak beraturan</li>
                           <li>Cocok untuk data spasial dan geografis</li>
                           <li>Robust terhadap data dengan noise dan outlier</li>
                       </ul>

                       <h6 class="fw-bold mt-4">Karakteristik Demografis yang Dianalisis</h6>
                       <div class="row">
                           <div class="col-md-6">
                               <div class="card bg-light mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Variabel Demografis</h6>
                                       <ul class="mb-0">
                                           <li>Jumlah Penduduk (dalam ribuan)</li>
                                           <li>Laju Pertumbuhan Penduduk per Tahun (%)</li>
                                           <li>Persentase Penduduk (%)</li>
                                           <li>Kepadatan Penduduk per km²</li>
                                           <li>Rasio Jenis Kelamin</li>
                                       </ul>
                                   </div>
                               </div>
                           </div>
                           <div class="col-md-6">
                               <div class="card bg-light mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Rentang Waktu</h6>
                                       <ul class="mb-0">
                                           <li>Data Tahun 2020-2023</li>
                                           <li>Analisis per tahun untuk melihat evolusi</li>
                                           <li>34 Provinsi di Indonesia</li>
                                           <li>Total 136 records data</li>
                                       </ul>
                                   </div>
                               </div>
                           </div>
                       </div>

                       <h6 class="fw-bold mt-4">Langkah-langkah Algoritma DBSCAN</h6>
                       <div class="table-responsive">
                           <table class="table table-bordered">
                               <thead class="bg-light">
                                   <tr>
                                       <th width="10%">Langkah</th>
                                       <th width="30%">Tahapan</th>
                                       <th>Deskripsi</th>
                                   </tr>
                               </thead>
                               <tbody>
                                   <tr>
                                       <td>1</td>
                                       <td>Preprocessing Data</td>
                                       <td>Normalisasi data demografis menggunakan Min-Max Scaling ke rentang [0,1] untuk memastikan semua variabel memiliki skala yang sama.</td>
                                   </tr>
                                   <tr>
                                       <td>2</td>
                                       <td>Inisialisasi Parameter</td>
                                       <td>Menentukan parameter epsilon (ε) = 0.5 dan minimum samples = 3 berdasarkan karakteristik dataset provinsi Indonesia.</td>
                                   </tr>
                                   <tr>
                                       <td>3</td>
                                       <td>Identifikasi Core Points</td>
                                       <td>Mencari titik-titik yang memiliki minimal 3 tetangga dalam radius ε = 0.5 untuk membentuk inti cluster.</td>
                                   </tr>
                                   <tr>
                                       <td>4</td>
                                       <td>Cluster Formation</td>
                                       <td>Membentuk cluster dengan menggabungkan core points dan border points yang saling terhubung.</td>
                                   </tr>
                                   <tr>
                                       <td>5</td>
                                       <td>Noise Detection</td>
                                       <td>Mengidentifikasi titik-titik yang tidak masuk ke cluster manapun sebagai noise points (outlier).</td>
                                   </tr>
                               </tbody>
                           </table>
                       </div>

                       <h6 class="fw-bold mt-4">Parameter Optimal yang Digunakan</h6>
                       <div class="row">
                           <div class="col-md-6">
                               <div class="alert alert-info">
                                   <h6 class="fw-bold mb-2">Epsilon (ε) = 0.5</h6>
                                   <p class="mb-1">Radius maksimum untuk mencari tetangga dalam ruang fitur ternormalisasi.</p>
                                   <small>Nilai ini optimal untuk data demografis 5 dimensi yang telah dinormalisasi.</small>
                               </div>
                           </div>
                           <div class="col-md-6">
                               <div class="alert alert-warning">
                                   <h6 class="fw-bold mb-2">Min Samples = 3</h6>
                                   <p class="mb-1">Jumlah minimum titik dalam radius ε untuk membentuk core point.</p>
                                   <small>Nilai ini sesuai untuk dataset 34 provinsi Indonesia.</small>
                               </div>
                           </div>
                       </div>

                       <h6 class="fw-bold mt-4">Kategori Cluster yang Dihasilkan</h6>
                       <div class="row">
                           <div class="col-md-3">
                               <div class="card text-center bg-danger text-white mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Cluster Tinggi</h6>
                                       <p class="card-text">Provinsi dengan karakteristik demografis tinggi</p>
                                   </div>
                               </div>
                           </div>
                           <div class="col-md-3">
                               <div class="card text-center bg-warning text-dark mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Cluster Sedang</h6>
                                       <p class="card-text">Provinsi dengan karakteristik demografis sedang</p>
                                   </div>
                               </div>
                           </div>
                           <div class="col-md-3">
                               <div class="card text-center bg-success text-white mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Cluster Rendah</h6>
                                       <p class="card-text">Provinsi dengan karakteristik demografis rendah</p>
                                   </div>
                               </div>
                           </div>
                           <div class="col-md-3">
                               <div class="card text-center bg-secondary text-white mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Noise Points</h6>
                                       <p class="card-text">Provinsi dengan karakteristik unik (outlier)</p>
                                   </div>
                               </div>
                           </div>
                       </div>

                       <h6 class="fw-bold mt-4">Fitur Sistem Web GIS</h6>
                       <div class="row">
                           <div class="col-md-6">
                               <div class="card bg-light mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Data Management</h6>
                                       <ul class="mb-0">
                                           <li>Manajemen dataset demografis provinsi</li>
                                           <li>Upload data CSV otomatis</li>
                                           <li>Filter dan pencarian data</li>
                                           <li>Visualisasi peta sebaran data</li>
                                       </ul>
                                   </div>
                               </div>
                           </div>
                           <div class="col-md-6">
                               <div class="card bg-light mb-3">
                                   <div class="card-body">
                                       <h6 class="card-title">Analisis DBSCAN</h6>
                                       <ul class="mb-0">
                                           <li>Proses clustering step-by-step</li>
                                           <li>Visualisasi normalisasi data</li>
                                           <li>Hasil clustering interaktif</li>
                                           <li>Peta cluster dengan marker berwarna</li>
                                       </ul>
                                   </div>
                               </div>
                           </div>
                       </div>

                       <h6 class="fw-bold mt-4">Evaluasi Clustering</h6>
                       <p>Sistem menggunakan Davies-Bouldin Index (DBI) untuk evaluasi kualitas hasil clustering:</p>
                       <div class="table-responsive">
                           <table class="table table-bordered">
                               <thead class="bg-light">
                                   <tr>
                                       <th>Range DBI</th>
                                       <th>Interpretasi</th>
                                       <th>Keterangan</th>
                                   </tr>
                               </thead>
                               <tbody>
                                   <tr class="table-success">
                                       <td>DBI &lt; 0.5</td>
                                       <td>Sangat Baik</td>
                                       <td>Cluster sangat terpisah dan kohesif</td>
                                   </tr>
                                   <tr class="table-info">
                                       <td>0.5 ≤ DBI &lt; 1.0</td>
                                       <td>Baik</td>
                                       <td>Cluster cukup terpisah dengan kohesi baik</td>
                                   </tr>
                                   <tr class="table-warning">
                                       <td>1.0 ≤ DBI &lt; 1.5</td>
                                       <td>Cukup</td>
                                       <td>Cluster dapat diterima namun ada overlap</td>
                                   </tr>
                                   <tr class="table-danger">
                                       <td>DBI ≥ 1.5</td>
                                       <td>Kurang Baik</td>
                                       <td>Cluster terlalu berdekatan atau tidak konsisten</td>
                                   </tr>
                               </tbody>
                           </table>
                       </div>

                       <h6 class="fw-bold mt-4">Manfaat Penelitian</h6>
                       <ul>
                           <li><strong>Perencanaan Pembangunan:</strong> Membantu pemerintah dalam merencanakan pembangunan berdasarkan karakteristik demografis provinsi</li>
                           <li><strong>Alokasi Sumber Daya:</strong> Mengoptimalkan distribusi sumber daya sesuai dengan kebutuhan masing-masing cluster</li>
                           <li><strong>Kebijakan Publik:</strong> Dasar pembuatan kebijakan yang tepat sasaran untuk setiap kelompok provinsi</li>
                           <li><strong>Monitoring Perkembangan:</strong> Memantau evolusi karakteristik demografis provinsi dari tahun ke tahun</li>
                       </ul>

                       <div class="alert alert-success mt-4">
                           <h6 class="fw-bold">Keunggulan Sistem</h6>
                           <p class="mb-2">Sistem Web GIS DBSCAN ini memiliki keunggulan:</p>
                           <ul class="mb-0">
                               <li>Visualisasi interaktif dengan peta geografis</li>
                               <li>Analisis temporal untuk melihat perkembangan cluster</li>
                               <li>Interface yang user-friendly dan mudah dipahami</li>
                               <li>Metodologi yang transparan dengan step-by-step process</li>
                               <li>Evaluasi clustering yang objektif menggunakan DBI</li>
                           </ul>
                       </div>

                       <div class="alert alert-info mt-4">
                           <h6 class="fw-bold">Catatan Penggunaan</h6>
                           <p class="mb-0">Sistem ini dirancang khusus untuk analisis clustering demografis provinsi Indonesia menggunakan algoritma DBSCAN. Hasil clustering dapat digunakan sebagai dasar pengambilan kebijakan dan perencanaan pembangunan regional. Parameter yang digunakan telah dioptimalkan untuk dataset demografis Indonesia tahun 2020-2023.</p>
                       </div>
                   </div>
               </div>
           </div>
       </div>
   </div>
</div>

<?php include '../layout/footers.php'; ?>