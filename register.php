<!doctype html>
<html lang="id">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Web GIS DBSCAN - Register</title>
  <link rel="shortcut icon" type="image/png" href="assets/assets/images/logos/icon.png" />
  <link rel="stylesheet" href="assets/assets/css/styles.min.css" />
  <style>
    .research-header {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      color: white;
      padding: 20px;
      border-radius: 10px 10px 0 0;
      margin: -24px -24px 20px -24px;
    }
    .research-title {
      font-size: 1.2rem;
      font-weight: 600;
      margin-bottom: 5px;
      text-align: center;
    }
    .research-subtitle {
      font-size: 0.9rem;
      opacity: 0.9;
      text-align: center;
      line-height: 1.4;
    }
    .login-card {
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      border: none;
      border-radius: 15px;
    }
    .form-control:focus {
      border-color: #667eea;
      box-shadow: 0 0 0 0.2rem rgba(102, 126, 234, 0.25);
    }
    .btn-primary {
      background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
      border: none;
      border-radius: 8px;
      padding: 12px 20px;
      font-weight: 600;
    }
    .btn-primary:hover {
      background: linear-gradient(135deg, #5a67d8 0%, #6b46c1 100%);
      transform: translateY(-1px);
      box-shadow: 0 5px 15px rgba(0,0,0,0.2);
    }
  </style>
</head>

<body>
  <!--  Body Wrapper -->
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">
    <div
      class="position-relative overflow-hidden radial-gradient min-vh-100 d-flex align-items-center justify-content-center">
      <div class="d-flex align-items-center justify-content-center w-100">
        <div class="row justify-content-center w-100">
          <div class="col-md-8 col-lg-6 col-xxl-3">
            <div class="card mb-0 login-card">
              <div class="card-body">
                
                <!-- Research Header -->
                <div class="research-header">
                  <div class="research-title">WEB GIS CLUSTERING DBSCAN</div>
                  <div class="research-subtitle">
                    Clustering Provinsi di Indonesia Berdasarkan Karakteristik Demografis
                  </div>
                </div>
                
                <p class="text-center">Daftar Akun Baru</p>
                <form action="act.php" method="POST">
                  <input type="hidden" name="action" value="register">
                  <div class="mb-3">
                    <label for="name" class="form-label">Nama Lengkap</label>
                    <input type="text" name="name" class="form-control" id="name" placeholder="Masukkan nama lengkap Anda" required>
                  </div>
                  <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" id="username" placeholder="Masukkan username Anda" required>
                  </div>
                  <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" id="password" placeholder="Masukkan password Anda" required>
                  </div>
                  <div class="mb-4">
                    <label for="role" class="form-label">Role</label>
                    <select name="role" id="role" class="form-control" required>
                      <option value="user">User</option>
                      <option value="admin">Admin</option>
                    </select>
                  </div>
                  <button type="submit" class="btn btn-primary w-100 py-8 fs-4 mb-4 rounded-2">Daftar</button>
                  <div class="d-flex align-items-center justify-content-center">
                    <p class="fs-4 mb-0 fw-bold">Sudah memiliki akun?</p>
                    <a class="text-primary fw-bold ms-2" href="index.php">Masuk</a>
                  </div>
                </form>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="assets/assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="assets/assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>