<?php include '../../config/auth.php'; ?>
<?php include '../layout/headers.php'; ?>
<?php include '../layout/sidebars.php'; ?>

<!-- Main wrapper -->
<div class="body-wrapper">
    <!-- Breadcrumb -->
    <div class="container-fluid py-4">
        <div class="row">
            <div class="col-lg-12">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb bg-light rounded-3 p-3">
                        <li class="breadcrumb-item"><a href="../dashboard/" class="text-decoration-none">Home</a></li>
                        <li class="breadcrumb-item active" aria-current="page">User Data</li>
                    </ol>
                    <h4 class="fw-bold mt-2">User Data</h4>
                </nav>
            </div>
        </div>

        <!-- Content -->
        <div class="row mt-4">
            <div class="col-lg-12">
                <div class="card">
                    <div class="card-body">
                        <!-- Button Add User -->
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h5 class="card-title fw-bold">User List</h5>
                            <a href="add.php" class="btn btn-primary">Add User</a>
                        </div>

                        <!-- User Table -->
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle text-center">
                                <thead class="bg-light">
                                    <tr>
                                        <th>No</th>
                                        <th>Name</th>
                                        <th>Username</th>
                                        <th>Password</th>
                                        <th>Role</th>
                                        <th>Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    // Initialize row counter
                                    $no = 1;
                                    // Fetch data from tbl_user
                                    $sql = mysqli_query($koneksi, "SELECT * FROM tbl_user");
                                    while ($row = mysqli_fetch_assoc($sql)) {
                                    ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><?= htmlspecialchars($row['name']); ?></td>
                                            <td><?= htmlspecialchars($row['username']); ?></td>
                                            <td><?= htmlspecialchars($row['password']); ?></td>
                                            <td><?= htmlspecialchars($row['role']); ?></td>
                                            <td>
                                                <!-- Action buttons -->
                                                <a href="edit.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning">Edit</a>
                                                <a href="delete.php?id=<?= $row['id']; ?>" onclick="return confirm('Are you sure you want to delete this data?')" class="btn btn-sm btn-danger">Delete</a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                        <!-- End User Table -->
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../layout/footers.php'; ?>
