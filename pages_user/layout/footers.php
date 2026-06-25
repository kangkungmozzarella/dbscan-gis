</div>
  <script src="../../assets/assets/libs/jquery/dist/jquery.min.js"></script>
  <script src="../../assets/assets/libs/bootstrap/dist/js/bootstrap.bundle.min.js"></script>
  <script src="../../assets/assets/js/sidebarmenu.js"></script>
  <script src="../../assets/assets/js/app.min.js"></script>
  <script src="../../assets/assets/libs/apexcharts/dist/apexcharts.min.js"></script>
  <script src="../../assets/assets/libs/simplebar/dist/simplebar.js"></script>
  <script src="../../assets/assets/js/dashboard.js"></script>
  <script>
    window.addEventListener('pageshow', function (event) {
      if (event.persisted) {
        if (localStorage.getItem('dbscan_auth') !== 'login') {
          window.location.replace('/dbscan-gis/index.php');
        } else {
          window.location.reload();
        }
      }
    });
  </script>
</body>

</html>