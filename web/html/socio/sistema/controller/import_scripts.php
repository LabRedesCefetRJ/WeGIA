<script src="controller/bower_components/jquery-ui/jquery-ui.min.js"></script>
<!-- Resolve conflict in jQuery UI tooltip with Bootstrap tooltip -->
<script>
  $.widget.bridge('uibutton', $.ui.button);
</script>
<!-- Bootstrap 3.3.7 -->
<script src="controller/bower_components/bootstrap/dist/js/bootstrap.min.js"></script>
<!-- Morris.js charts -->
<script src="controller/bower_components/raphael/raphael.min.js"></script>
<!-- Sparkline -->
<script src="controller/bower_components/jquery-sparkline/dist/jquery.sparkline.min.js"></script>
<!-- jvectormap -->
<script src="controller/plugins/jvectormap/jquery-jvectormap-1.2.2.min.js"></script>
<script src="controller/plugins/jvectormap/jquery-jvectormap-world-mill-en.js"></script>
<!-- jQuery Knob Chart -->
<script src="controller/bower_components/jquery-knob/dist/jquery.knob.min.js"></script>
<!-- daterangepicker -->
<script src="controller/bower_components/moment/min/moment.min.js"></script>
<script src="controller/bower_components/bootstrap-daterangepicker/daterangepicker.js"></script>
<!-- datepicker -->
<script src="controller/bower_components/bootstrap-datepicker/dist/js/bootstrap-datepicker.min.js"></script>
<!-- Bootstrap WYSIHTML5 -->
<script src="controller/plugins/bootstrap-wysihtml5/bootstrap3-wysihtml5.all.min.js"></script>
<!-- Slimscroll -->
<script src="controller/bower_components/jquery-slimscroll/jquery.slimscroll.min.js"></script>
<!-- FastClick -->
<script src="controller/bower_components/fastclick/lib/fastclick.js"></script>
<!-- AdminLTE App -->
<script src="controller/dist/js/adminlte.min.js"></script>
<!-- AdminLTE dashboard demo (This is only for demo purposes) -->
<script src="controller/dist/js/pages/dashboard.js"></script>
<!-- AdminLTE for demo purposes -->
<script src="controller/dist/js/demo.js"></script>
<!-- <script type="text/javascript" src="script/jquery-1.2.6.pack.js"></script> -->
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery.mask/1.14.10/jquery.mask.js"></script>
<script src="controller/script/jquery.dataTables.js"></script>
<script src="controller/script/dataTables.bootstrap4.js"></script>
<script src="controller/script/valida_cpf_cnpj.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.13.5/xlsx.full.min.js"></script>
<script src="controller/script/sistema.js?v=<?= filemtime(__DIR__ . '/script/sistema.js') ?>"></script>