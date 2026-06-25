<?php include '../../config/auth.php'; ?>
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
                <li class="breadcrumb-item">
                    <a href="../users/" class="text-decoration-none">User Data</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">Edit User</li>
            </ol>
            <h4 class="fw-bold">Edit User</h4>
        </nav>

        <!-- Card -->
        <div class="row">
            <div class="col-lg-8 mx-auto">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title fw-bold">Edit User Information</h5>
                        <p class="text-muted">Please update the required fields below:</p>

                        <?php
                        $id = $_GET['id'];
                        include '../../config/koneksi.php';
                        $sql = mysqli_query($koneksi, "SELECT * FROM tbl_user WHERE id = '$id'");
                        $data = mysqli_fetch_array($sql);
                        ?>

                        <!-- Form -->
                        <form action="edit_act.php" method="POST">
                            <input type="hidden" name="id" value="<?= $data['id'] ?>">

                            <!-- Name -->
                            <div class="mb-3">
                                <label for="name" class="form-label">Name</label>
                                <input type="text" name="name" value="<?= $data['name'] ?>" class="form-control" id="name" placeholder="Enter Name" required>
                            </div>

                            <!-- Username -->
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" name="username" value="<?= $data['username'] ?>" class="form-control" id="username" placeholder="Enter Username" required>
                            </div>

                            <!-- Password -->
                            <div class="mb-3">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" name="password" value="<?= $data['password'] ?>" class="form-control" id="password" placeholder="Enter Password" required>
                            </div>

                            <!-- Role -->
                            <div class="mb-3">
                                <label for="role" class="form-label">Role</label>
                                <select name="role" id="role" class="form-select" required>
                                    <option value="admin" <?= $data['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                    <option value="user" <?= $data['role'] == 'user' ? 'selected' : '' ?>>User</option>
                                </select>
                            </div>

                            <!-- Buttons -->
                            <div class="d-flex justify-content-end">
                                <button type="submit" class="btn btn-primary me-2">Save</button>
                                <a href="index.php" class="btn btn-danger">Cancel</a>
                            </div>
                        </form>
                    </div> <!-- End of card-body -->
                </div> <!-- End of card -->
            </div> <!-- End of col-lg-8 -->
        </div> <!-- End of row -->
    </div> <!-- End of container-fluid -->
</div> <!-- End of body-wrapper -->

<?php include '../layout/footers.php'; ?>
