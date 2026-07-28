<?php include '../../config/config.php'; ?>
<?php include '../../config/koneksi.php'; ?>

<!-- Sidebar Start -->
<aside class="left-sidebar">
      <div>
        <div class="brand-logo d-flex align-items-center justify-content-between">
          <a href="<?= $base_url ?>dashboard/" class="text-nowrap logo-img">
            <div style="color: #2c3e50; font-weight: bold; font-size: 18px; line-height: 1.2;">
                CLUSTERING DBSCAN
                <div style="font-size: 12px; color: #6c757d; font-weight: normal;">
                    Web GIS Indonesia
                </div>
            </div>
          </a>
          <div class="close-btn d-xl-none d-block sidebartoggler cursor-pointer" id="sidebarCollapse">
            <i class="ti ti-x fs-8"></i>
          </div>
        </div>
        <!-- Sidebar navigation-->
        <nav class="sidebar-nav scroll-sidebar" data-simplebar="">
          <ul id="sidebarnav">
            <li class="nav-small-cap">
              <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
              <span class="hide-menu">UTAMA</span>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>dashboard/" aria-expanded="false">
                <span>
                  <i class="ti ti-dashboard"></i>
                </span>
                <span class="hide-menu">Dashboard</span>
              </a>
            </li>
            <li class="nav-small-cap">
              <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
              <span class="hide-menu">CLUSTERING DBSCAN</span>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>dataset/" aria-expanded="false">
                <span>
                  <i class="ti ti-database"></i>
                </span>
                <span class="hide-menu">Dataset Demografis</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>dbscan/" aria-expanded="false">
                <span>
                  <i class="ti ti-chart-dots-3"></i>
                </span>
                <span class="hide-menu">Analisis DBSCAN</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>dbscan/tracking.php" aria-expanded="false">
                <span>
                  <i class="ti ti-timeline"></i>
                </span>
                <span class="hide-menu">Tracking Cluster</span>
              </a>
            </li>
            <li class="nav-small-cap">
                <i class="ti ti-dots nav-small-cap-icon fs-4"></i>
                <span class="hide-menu">SISTEM</span>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>users/" aria-expanded="false">
                <span>
                  <i class="ti ti-users"></i>
                </span>
                <span class="hide-menu">Data User</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>about/" aria-expanded="false">
                <span>
                  <i class="ti ti-info-circle"></i>
                </span>
                <span class="hide-menu">Tentang</span>
              </a>
            </li>
            <li class="sidebar-item">
              <a class="sidebar-link" href="<?= $base_url ?>auth/" aria-expanded="false">
                <span>
                  <i class="ti ti-logout"></i>
                </span>
                <span class="hide-menu">Logout</span>
              </a>
            </li>
        </nav>
      </div>
    </aside>