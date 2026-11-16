<?php
ini_set("session.gc_maxlifetime", 21600);
session_set_cookie_params(21600);
session_start();
if(empty(@$_SESSION['stc_admin_info_id'])){
    header('location:login.php');
}
?>
<!DOCTYPE html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title>Add Unit - STC</title>
    <link rel = "icon" type = "image/png" href="img/stc_logo_title.png">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:400,700" />
    <link rel="stylesheet" href="css/fontawesome.min.css" />
    <link rel="stylesheet" href="css/bootstrap.min.css" />
    <link rel="stylesheet" href="css/templatemo-style.css">
    <link rel="stylesheet" href="https://s3-us-west-2.amazonaws.com/s.cdpn.io/3/infinite.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/3.5.2/animate.min.css">
  </head>

  <body id="reportsPage">
    <?php include "header.php";?>
    <div class="container mt-5">
      <div class="row">
        <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12 mx-auto">
          <div class="tm-bg-primary-dark tm-block tm-block-h-auto">
            <div class="row">
              <div class="col-xl-12 col-lg-12 col-md-12 col-sm-12">
                <div class="page-title-right">
                  <ol class="breadcrumb m-0">
                    <li class="breadcrumb-item"><a href="dashboard.php">Dashboard</a></li>
                    <li class="breadcrumb-item"><a href="erp.php" class="text-uppercase" value="">ERP</a></li>
                    <li class="breadcrumb-item active"><a href="#" class="active" value="">Add Unit</a></li>
                  </ol>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <div class="row tm-content-row">
        <div class="col-sm-12 col-md-12 col-lg-8 col-xl-8 tm-block-col">
          <div class="tm-bg-primary-dark tm-block tm-block-products">
            <form action="" class="stc-unit-form">
              <div class="form-group mb-3">
                <label for="name">Unit Name</label>
                <input id="name" name="unit_name" type="text" class="form-control validate" required />
                <input type="hidden" name="unit_hit">
              </div>
              <div class="col-12">
                <button type="submit" class="btn btn-primary btn-block text-uppercase">Add Unit</button>
              </div>
              <div> <label class="form-control" id="showcase" style="display: none;"></label></div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <?php include "footer.php";?>
    <script>
      $(function() {
        $('.stc-unit-form').on('submit', function(e){
          e.preventDefault();
          var unit_name = $('input[name="unit_name"]').val();
          $.ajax({
            url: 'asgard/mjolnir.php',
            method: 'POST',
            dataType: 'JSON',
            data: { unit_hit: 1, unit_name: unit_name },
            success: function(res){
              $('#showcase').show().html(typeof res === 'string' ? res : JSON.stringify(res));
              if (String(res).indexOf('Added') !== -1) {
                $('input[name="unit_name"]').val('');
              }
            }
          });
        });
      });
    </script>
  </body>
</html>
