<?php
date_default_timezone_set('Asia/Kolkata');
// databaseconnectiviy
define('DB_SERVER','localhost');
define('DB_USER','nausher');
define('DB_PASS' ,'ZX5#*,PPq$5;');
define('DB_NAME', 'stc_associate_go');

#[\AllowDynamicProperties]
class tesseract {
	public $stc_dbs;

	public function __construct(){
		$con = mysqli_connect(DB_SERVER,DB_USER,DB_PASS,DB_NAME);
		mysqli_set_charset($con,'utf8');
		$this->stc_dbs = $con;
		// Check connection
		if (mysqli_connect_errno()){
			echo "Failed to connect to Database: " . mysqli_connect_error();
		}
	}
}

require_once __DIR__ . '/product_image_url.php';
require_once __DIR__ . '/product_r2_upload.php';
require_once __DIR__ . '/stc_unit_options.php';

?>
