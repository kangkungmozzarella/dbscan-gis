<!doctype html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Web GIS DBSCAN - Clustering Demografis</title>
  <link rel="shortcut icon" type="image/png" href="/dbscan-gis/assets/assets/images/logos/icon.png" />
  <link rel="stylesheet" href="/dbscan-gis/assets/assets/css/styles.min.css" />
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.5.1/dist/leaflet.css">
  <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css">
  
  <style type="text/css">
      #map {
          height: 600px;
          width: 100%;
      }

      .area-tooltip {
          background: red;
          border: none;
          color: red;
      }
  </style>
</head>

<body>
  <script>localStorage.setItem('dbscan_auth', 'login');</script>
  <!--  Body Wrapper -->
  <div class="page-wrapper" id="main-wrapper" data-layout="vertical" data-navbarbg="skin6" data-sidebartype="full"
    data-sidebar-position="fixed" data-header-position="fixed">

<!-- JavaScript Libraries -->
<script src="https://unpkg.com/leaflet@1.5.1/dist/leaflet.js"></script>
<script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>
<!-- Bootstrap JavaScript (PENTING untuk modal) -->
<script src="/dbscan-gis/assets/assets/libs/jquery/dist/jquery.min.js"></script>
<script src="/dbscan-gis/assets/assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>