<?php
session_start();
date_default_timezone_set('Asia/Kolkata');
include "../../MCU/obdb.php";
/*------------------------------------------------------------------------------------------------*/
/*------------------------------------------For Agents--------------------------------------------*/
/*------------------------------------------------------------------------------------------------*/
class prime extends tesseract{
    // update tbm
	public function stc_update_tbm($stc_tbm_no, $stc_agendaofmeeting, $stc_pointtone, $stc_pointtwo, $stc_pointthree, $stc_pointfour, $stc_pointfive, $stc_pointsix, $stc_suggesionsio, $stc_gatepass){
		$optimusprime='';
		$optimusprimequery=mysqli_query($this->stc_dbs, "
			UPDATE
			    `stc_safetytbm`
			SET
			    `stc_safetytbm_agendaofmeet` 	= '".mysqli_real_escape_string($this->stc_dbs, $stc_agendaofmeeting)."',
			    `stc_safetytbm_ptone` 			= '".mysqli_real_escape_string($this->stc_dbs, $stc_pointtone)."',
			    `stc_safetytbm_pttwo` 			= '".mysqli_real_escape_string($this->stc_dbs, $stc_pointtwo)."',
			    `stc_safetytbm_ptthree` 		= '".mysqli_real_escape_string($this->stc_dbs, $stc_pointthree)."',
			    `stc_safetytbm_ptfour` 			= '".mysqli_real_escape_string($this->stc_dbs, $stc_pointfour)."',
			    `stc_safetytbm_ptfive` 			= '".mysqli_real_escape_string($this->stc_dbs, $stc_pointfive)."',
			    `stc_safetytbm_ptsix` 			= '".mysqli_real_escape_string($this->stc_dbs, $stc_pointsix)."',
			    `stc_safetytbm_gatepass_no` 	= '".mysqli_real_escape_string($this->stc_dbs, $stc_gatepass)."',
			    `stc_safetytbm_remarks` 		= '".mysqli_real_escape_string($this->stc_dbs, $stc_suggesionsio)."'
			WHERE
			    `stc_safetytbm_id`='".mysqli_real_escape_string($this->stc_dbs, $stc_tbm_no)."'
		");
		if($optimusprimequery){
			$optimusprime="success";
		}else{
			$optimusprime="not success";
		}
		return $optimusprime;
	}

	// call tbm with feilds
	public function stc_call_tbm_fields($stc_tbm_no){
		$optimusprime=array();
		$optimusprimequery=mysqli_query($this->stc_dbs, "
			SELECT * FROM `stc_safetytbm` WHERE `stc_safetytbm_id`='".$stc_tbm_no."' ORDER BY `stc_safetytbm_id` DESC
		");
		foreach($optimusprimequery as $optimusprimerow){
			$optimusprime['tbm']=$optimusprimerow;
		}

		$optimusprimegateentryquery=mysqli_query($this->stc_dbs, "
			SELECT * FROM `stc_safetytbm_gateentry` WHERE `stc_safetytbm_gateentry_tbmid`='".$stc_tbm_no."' ORDER BY `stc_safetytbm_gateentry_tbmid` DESC
		");
		foreach($optimusprimegateentryquery as $optimusprimegateentryqueryrow){
			$optimusprime['tbm_gateentry'][]=$optimusprimegateentryqueryrow;
		}

		$optimusprimeresponsibilityquery=mysqli_query($this->stc_dbs, "
			SELECT * FROM `stc_safetytbm_responsibilities` WHERE `stc_safetytbm_responsibilities_tbmid`='".$stc_tbm_no."' ORDER BY `stc_safetytbm_responsibilities_tbmid` DESC
		");
		foreach($optimusprimeresponsibilityquery as $optimusprimeresponsibilityqueryrow){
			$optimusprime['tbm_responsibility'][]=$optimusprimeresponsibilityqueryrow;
		}

		$optimusprimeppechecklistquery=mysqli_query($this->stc_dbs, "
			SELECT * FROM `stc_safetytbm_dailyfitppe_checklist` WHERE `stc_safetytbm_checklist_tbmid`='".$stc_tbm_no."' ORDER BY `stc_safetytbm_checklist_tbmid` DESC
		");
		foreach($optimusprimeppechecklistquery as $optimusprimeppechecklistrow){
			$optimusprime['tbm_ppe_checklist'][]=$optimusprimeppechecklistrow;
		}
		return $optimusprime;
	}

	private function stc_ensure_tandtdata_columns(){
		$cols = array(
			'department_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
			'model_no' => "VARCHAR(150) NOT NULL DEFAULT ''",
			'serial_thm_no' => "VARCHAR(150) NOT NULL DEFAULT ''",
			'make_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
			'range_value' => "VARCHAR(150) NOT NULL DEFAULT ''",
			// agent | vikings — each portal only sees its own rows (legacy blank/null treated as agent)
			'portal' => "VARCHAR(20) NOT NULL DEFAULT 'agent'",
		);
		foreach($cols as $name => $def){
			$q = mysqli_query($this->stc_dbs, "SHOW COLUMNS FROM `toolstackelsdata` LIKE '".$name."'");
			if($q && mysqli_num_rows($q) === 0){
				mysqli_query($this->stc_dbs, "ALTER TABLE `toolstackelsdata` ADD `".$name."` ".$def);
			}
		}
		// Equipment names from sheet can be longer than the original 90 chars
		$tq = mysqli_query($this->stc_dbs, "SHOW COLUMNS FROM `toolstackelsdata` LIKE 'title'");
		if($tq && ($trow = mysqli_fetch_assoc($tq))){
			$type = strtolower((string)($trow['Type'] ?? ''));
			if(preg_match('/varchar\((\d+)\)/', $type, $m) && (int)$m[1] < 255){
				mysqli_query($this->stc_dbs, "ALTER TABLE `toolstackelsdata` MODIFY `title` VARCHAR(255) NULL");
			}
		}
	}

	private function stc_tandtdata_ymd($value){
		$value = trim((string)$value);
		if($value === '' || strpos($value, '0000-00-00') === 0){
			return '';
		}
		$ts = strtotime($value);
		return $ts ? date('Y-m-d', $ts) : '';
	}

	private function stc_tandtdata_left_status($due){
		$due_ts = $due ? strtotime((string)$due) : false;
		if(!$due_ts){
			return array('left_day' => '', 'cal_status' => '');
		}
		$days = (int)round((strtotime(date('Y-m-d', $due_ts)) - strtotime(date('Y-m-d'))) / 86400);
		return array(
			'left_day' => $days,
			'cal_status' => $days < 0 ? 'Expired' : 'On Time',
		);
	}

	public function stc_update_tandtdata($toolData) {
		$this->stc_ensure_tandtdata_columns();
		$result = '';
		$dept = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['departmentName'] ?? '')));
		$model = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['modelNo'] ?? '')));
		$serial = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['serialThmNo'] ?? '')));
		$make = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['makeName'] ?? '')));
		$range = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['rangeValue'] ?? '')));
		$calDate = $this->stc_tandtdata_ymd($toolData['calibrationDate'] ?? '');
		$calDue = $this->stc_tandtdata_ymd($toolData['calibrationDue'] ?? '');
		$title = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['toolName'] ?? '')));
		$portal = mysqli_real_escape_string($this->stc_dbs, trim((string)($toolData['portal'] ?? 'agent')));
		if($portal !== 'vikings'){
			$portal = 'agent';
		}
		
		// Check if it's an update or insert
		if(isset($toolData['id']) && !empty($toolData['id'])){
			// Update existing record
			$updateQuery = "UPDATE `toolstackelsdata` SET 
				`title` = '".$title."',
				`department_name` = '".$dept."',
				`model_no` = '".$model."',
				`serial_thm_no` = '".$serial."',
				`make_name` = '".$make."',
				`range_value` = '".$range."',
				`calibration_date` = '".mysqli_real_escape_string($this->stc_dbs, $calDate)."',
				`calibration_due` = '".mysqli_real_escape_string($this->stc_dbs, $calDue)."'";
			
			// Update docs only if a new file was uploaded
			if(!empty($toolData['certificatePath'])){
				$updateQuery .= ", `docs` = '" . mysqli_real_escape_string($this->stc_dbs, $toolData['certificatePath']) . "'";
			}
			
			$updateQuery .= " WHERE `id` = '" . mysqli_real_escape_string($this->stc_dbs, $toolData['id']) . "'
				AND (`portal`='agent' OR `portal`='' OR `portal` IS NULL)";
			
			$queryResult = mysqli_query($this->stc_dbs, $updateQuery);
			if ($queryResult) {
				$result = "success";
			} else {
				$result = "not success: " . mysqli_error($this->stc_dbs);
			}
		} else {
			// Insert new record
			$insertQuery = mysqli_query($this->stc_dbs, "
				INSERT INTO `toolstackelsdata` (
					`title`,
					`department_name`,
					`model_no`,
					`serial_thm_no`,
					`make_name`,
					`range_value`,
					`calibration_date`,
					`calibration_due`,
					`status`,
					`docs`,
					`created_by`,
					`portal`
				) VALUES (
					'".$title."',
					'".$dept."',
					'".$model."',
					'".$serial."',
					'".$make."',
					'".$range."',
					'".mysqli_real_escape_string($this->stc_dbs, $calDate)."',
					'".mysqli_real_escape_string($this->stc_dbs, $calDue)."',
					'" . mysqli_real_escape_string($this->stc_dbs, $toolData['status']) . "',
					'" . mysqli_real_escape_string($this->stc_dbs, $toolData['certificatePath']) . "',
					'" . mysqli_real_escape_string($this->stc_dbs, $toolData['created_by']) . "',
					'".$portal."'
				)
			");
		
			if ($insertQuery) {
				$result = "success";
			} else {
				$result = "not success: " . mysqli_error($this->stc_dbs);
			}
		}
	
		return $result;
	}

	public function stc_call_tandtdata($search, $page = 1, $pageSize = 10){
		$this->stc_ensure_tandtdata_columns();
		$whereClause = "`status`='1' AND (`portal`='agent' OR `portal`='' OR `portal` IS NULL)";
		if($search!=''){
			$esc = mysqli_real_escape_string($this->stc_dbs, $search);
			$whereClause .= ' AND (
				`title` REGEXP "'.$esc.'"
				OR `department_name` REGEXP "'.$esc.'"
				OR `model_no` REGEXP "'.$esc.'"
				OR `serial_thm_no` REGEXP "'.$esc.'"
				OR `make_name` REGEXP "'.$esc.'"
				OR `range_value` REGEXP "'.$esc.'"
			)';
		}
		
		// Get total count
		$countQuery = "SELECT COUNT(*) as total FROM `toolstackelsdata` WHERE " . $whereClause;
		$countResult = mysqli_query($this->stc_dbs, $countQuery);
		$totalCount = 0;
		if($countResult && $row = mysqli_fetch_assoc($countResult)){
			$totalCount = $row['total'];
		}
		
		// Calculate offset
		$offset = ($page - 1) * $pageSize;
		
		// Get paginated data
		$query = "SELECT
				`id`,
				`title`,
				`department_name`,
				`model_no`,
				`serial_thm_no`,
				`make_name`,
				`range_value`,
				`calibration_date`,
				`calibration_due`,
				`docs`,
				`status`,
				`created_by`
			FROM `toolstackelsdata`
			WHERE " . $whereClause . "
			ORDER BY `id` DESC
			LIMIT " . intval($offset) . ", " . intval($pageSize);
		$optimusprimequery=mysqli_query($this->stc_dbs, $query);
		$data = [];
		if ($optimusprimequery && mysqli_num_rows($optimusprimequery) > 0) {
			while ($row = mysqli_fetch_assoc($optimusprimequery)) {
				$left = $this->stc_tandtdata_left_status($row['calibration_due'] ?? '');
				$calYmd = $this->stc_tandtdata_ymd($row['calibration_date'] ?? '');
				$dueYmd = $this->stc_tandtdata_ymd($row['calibration_due'] ?? '');
				$row['calibration_date'] = $calYmd !== '' ? date('d-m-Y', strtotime($calYmd)) : '';
				$row['calibration_due'] = $dueYmd !== '' ? date('d-m-Y', strtotime($dueYmd)) : '';
				$row['left_day'] = $left['left_day'];
				$row['cal_status'] = $left['cal_status'];
				$data[] = $row;
			}
		}
		
		return array(
			'data' => $data,
			'total_count' => $totalCount
		);
	}

	public function stc_call_tandtdata_by_id($id){
		$this->stc_ensure_tandtdata_columns();
		$query = "SELECT
				`id`,
				`title`,
				`department_name`,
				`model_no`,
				`serial_thm_no`,
				`make_name`,
				`range_value`,
				`calibration_date`,
				`calibration_due`,
				`docs`,
				`status`,
				`created_by`,
				`portal`
			FROM `toolstackelsdata`
			WHERE `id`='".mysqli_real_escape_string($this->stc_dbs, $id)."'
			AND `status`='1'
			AND (`portal`='agent' OR `portal`='' OR `portal` IS NULL)";
		$result = mysqli_query($this->stc_dbs, $query);
		if($result && $row = mysqli_fetch_assoc($result)){
			$row['calibration_date'] = $this->stc_tandtdata_ymd($row['calibration_date'] ?? '');
			$row['calibration_due'] = $this->stc_tandtdata_ymd($row['calibration_due'] ?? '');
			$left = $this->stc_tandtdata_left_status($row['calibration_due']);
			$row['left_day'] = $left['left_day'];
			$row['cal_status'] = $left['cal_status'];
			return array('status' => true, 'data' => $row);
		}
		return array('status' => false, 'message' => 'Tool not found');
	}

	private function stc_dso_esc($val){
		return mysqli_real_escape_string($this->stc_dbs, (string)$val);
	}

	private function stc_dso_date($val){
		$val = trim((string)$val);
		if($val === '' || $val === '0000-00-00' || strpos($val, '0000-00-00') === 0){
			return '';
		}
		$ts = strtotime($val);
		return $ts ? date('Y-m-d', $ts) : '';
	}

	public function stc_call_dso_fields($id){
		$id = (int)$id;
		$q = mysqli_query($this->stc_dbs, "SELECT * FROM `stc_safety_dso` WHERE `id`='".$id."' LIMIT 1");
		if($q && $r = mysqli_fetch_assoc($q)){
			$r['observation_date'] = $this->stc_dso_date($r['observation_date'] ?? '');
			$r['target_date'] = $this->stc_dso_date($r['target_date'] ?? '');
			$r['closure_date'] = $this->stc_dso_date($r['closure_date'] ?? '');
			return $r;
		}
		return array();
	}

	public function stc_update_dso($request){
		$id = (int)($request['dso_id'] ?? 0);
		if($id <= 0){
			return 'error';
		}
		$obs = $this->stc_dso_date($request['observation_date'] ?? '');
		$target = $this->stc_dso_date($request['target_date'] ?? '');
		$closure = $this->stc_dso_date($request['closure_date'] ?? '');
		$obsSql = $obs === '' ? 'NULL' : "'".$this->stc_dso_esc($obs)."'";
		$targetSql = $target === '' ? 'NULL' : "'".$this->stc_dso_esc($target)."'";
		$closureSql = $closure === '' ? 'NULL' : "'".$this->stc_dso_esc($closure)."'";
		$q = mysqli_query($this->stc_dbs, "
			UPDATE `stc_safety_dso` SET
				`observation_date`    = ".$obsSql.",
				`area_location`       = '".$this->stc_dso_esc($request['area_location'] ?? '')."',
				`observation_details` = '".$this->stc_dso_esc($request['observation_details'] ?? '')."',
				`observation_type`    = '".$this->stc_dso_esc($request['observation_type'] ?? '')."',
				`immediate_action`    = '".$this->stc_dso_esc($request['immediate_action'] ?? '')."',
				`responsible_person`  = '".$this->stc_dso_esc($request['responsible_person'] ?? '')."',
				`target_date`         = ".$targetSql.",
				`closure_date`        = ".$closureSql.",
				`compliance_status`   = '".$this->stc_dso_esc($request['compliance_status'] ?? '')."',
				`verified_by`         = '".$this->stc_dso_esc($request['verified_by'] ?? '')."',
				`reviewed_by`         = '".$this->stc_dso_esc($request['reviewed_by'] ?? '')."'
			WHERE `id`='".$id."'
		");
		return $q ? 'success' : 'error';
	}
}

// update save for tbm
if(isset($_POST['stc_safety_updatetbm'])){
	$stc_tbm_no=$_POST['stc_tbm_no'];
	$stc_agendaofmeeting=$_POST['stc_agendaofmeeting'];
	$stc_pointtone=$_POST['stc_pointtone'];
	$stc_pointtwo=$_POST['stc_pointtwo'];
	$stc_pointthree=$_POST['stc_pointthree'];
	$stc_pointfour=$_POST['stc_pointfour'];
	$stc_pointfive=$_POST['stc_pointfive'];
	$stc_pointsix=$_POST['stc_pointsix'];
	$stc_suggesionsio=$_POST['stc_suggesionsio'];
	$stc_gatepass=$_POST['stc_gatepass'];
	$objsearchreq=new prime();
	$opobjsearchreq=$objsearchreq->stc_update_tbm($stc_tbm_no, $stc_agendaofmeeting, $stc_pointtone, $stc_pointtwo, $stc_pointthree, $stc_pointfour, $stc_pointfive, $stc_pointsix, $stc_suggesionsio, $stc_gatepass);
	echo $opobjsearchreq;
}

// call fields for tbm
if(isset($_POST['stc_safety_calltbmfields'])){
	$stc_tbm_no=$_POST['stc_tbm_no'];
	$objsearchreq=new prime();
	$opobjsearchreq=$objsearchreq->stc_call_tbm_fields($stc_tbm_no);
	echo json_encode($opobjsearchreq);
}

if (isset($_POST['tandtdataaction'])) {
	$calibrationDate = $_POST['calibrationDate'];
	$calibrationDue = $_POST['calibrationDue'];

	// Convert the dates to timestamps for comparison
	$calibrationDateTimestamp = strtotime($calibrationDate);
	$calibrationDueTimestamp = strtotime($calibrationDue);

	// Validate that calibrationDue is not less than calibrationDate
	if ($calibrationDueTimestamp < $calibrationDateTimestamp) {
		echo json_encode(['status' => false, 'message' => 'Calibration Due cannot be less than Calibration Date.']);
		exit;
	}

    $toolData = [
        'toolName' => $_POST['toolName'] ?? '',
        'departmentName' => $_POST['departmentName'] ?? '',
        'modelNo' => $_POST['modelNo'] ?? '',
        'serialThmNo' => $_POST['serialThmNo'] ?? '',
        'makeName' => $_POST['makeName'] ?? '',
        'rangeValue' => $_POST['rangeValue'] ?? '',
        'calibrationDate' => $_POST['calibrationDate'],
        'calibrationDue' => $_POST['calibrationDue'],
        'status' => 1,
        'created_by' => $_SESSION['stc_agent_id'],
        'portal' => 'agent',
        'certificatePath' => ''
    ];
    
    // Check if it's an edit operation
    if(isset($_POST['toolId']) && !empty($_POST['toolId'])){
        $toolData['id'] = $_POST['toolId'];
    }

    // Handle file upload (optional for edit mode)
    if (isset($_FILES['certificate']) && $_FILES['certificate']['error'] === UPLOAD_ERR_OK) {
		$fileTmpPath = $_FILES['certificate']['tmp_name'];
		$fileName = str_replace(' ', '-', (string)$_FILES['certificate']['name']);
		$cloudOk = false;
		if (function_exists('stc_r2_product_upload_configured') && stc_r2_product_upload_configured()
			&& function_exists('stc_r2_upload_safety_doc_from_path')
			&& is_uploaded_file($fileTmpPath)) {
			$r2 = stc_r2_upload_safety_doc_from_path($fileTmpPath, 'tandtdata', isset($toolData['id']) ? (int)$toolData['id'] : 0, $fileName);
			if (!empty($r2['ok']) && !empty($r2['public_url'])) {
				$toolData['certificatePath'] = $r2['public_url'];
				$cloudOk = true;
			}
		}
		if (!$cloudOk) {
			$uploadDir = '../docs/';
			if (!is_dir($uploadDir)) {
				mkdir($uploadDir, 0777, true);
			}
			$newFileName = uniqid() . '-' . $fileName;
			if (!move_uploaded_file($fileTmpPath, $uploadDir . $newFileName)) {
				echo json_encode(['status' => false, 'message' => 'Failed to upload file']);
				exit;
			}
			$toolData['certificatePath'] = $newFileName;
		}
	} else {
		// For edit mode, if no file uploaded, keep existing file
		if(isset($toolData['id'])){
			// Get existing docs path
			$objsearchreq_temp = new prime();
			$existingData = $objsearchreq_temp->stc_call_tandtdata_by_id($toolData['id']);
			if($existingData['status'] && isset($existingData['data']['docs'])){
				$toolData['certificatePath'] = $existingData['data']['docs'];
			} else {
				$toolData['certificatePath'] = '';
			}
		} else {
			// For new records, file is optional
			$toolData['certificatePath'] = '';
		}
	}

    // Insert data into database
    $objsearchreq = new prime();
    $result = $objsearchreq->stc_update_tandtdata($toolData);

    // Return response
    if ($result === "success") {
        $message = isset($toolData['id']) ? 'Record Updated' : 'Record Saved';
        $toolId = isset($toolData['id']) ? $toolData['id'] : mysqli_insert_id($objsearchreq->stc_dbs);
        
        echo json_encode([
            'status' => true,
            'message' => $message,
            'data' => [
                'id' => $toolId,
                'title' => $toolData['toolName'],
                'calibration_date' => date('d-m-Y', strtotime($toolData['calibrationDate'])),
                'calibration_due' => date('d-m-Y', strtotime($toolData['calibrationDue'])),
                'docs' => $toolData['certificatePath']
            ]
        ]);
    } else {
        echo json_encode(['status' => false, 'message' => 'Failed to save record.']);
    }
}

// Fetch tool data by ID
if(isset($_POST['fetchToolsDataById'])){
	$id = $_POST['id'];
	$objsearchreq = new prime();
	$opobjsearchreq = $objsearchreq->stc_call_tandtdata_by_id($id);
	echo json_encode($opobjsearchreq);
}

// call fields for tbm
if(isset($_POST['fetchToolsData'])){
	$search = isset($_POST['search']) ? $_POST['search'] : '';
	$page = isset($_POST['page']) ? intval($_POST['page']) : 1;
	$pageSize = isset($_POST['pageSize']) ? intval($_POST['pageSize']) : 10;
	$objsearchreq=new prime();
	$opobjsearchreq=$objsearchreq->stc_call_tandtdata($search, $page, $pageSize);
	echo json_encode($opobjsearchreq);
}

if(isset($_POST['stc_safety_calldsofields'])){
	$objsearchreq = new prime();
	echo json_encode($objsearchreq->stc_call_dso_fields($_POST['dso_id'] ?? 0));
}

if(isset($_POST['stc_safety_updatedso'])){
	$objsearchreq = new prime();
	echo $objsearchreq->stc_update_dso($_POST);
}
?>