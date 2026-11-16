<?php
session_start();

// Set session and cookie parameters
$session_duration = 24 * 60; // 24 minutes (cPanel limit)
$cookie_duration = 7 * 24 * 60 * 60; // 7 days in seconds

// If session exists
if(isset($_SESSION["stc_agent_id"])) {
    // Check if remember cookie exists, if not set it
    if(!isset($_COOKIE["stc_agent_remember"])) {
        setcookie("stc_agent_remember", $_SESSION["stc_agent_id"], time() + $cookie_duration, "/");
        setcookie("stc_agent_name", $_SESSION["stc_agent_name"], time() + $cookie_duration, "/");
        setcookie("stc_agent_role", $_SESSION["stc_agent_role"], time() + $cookie_duration, "/");
    }
} 
// If session doesn't exist but cookie does
elseif(isset($_COOKIE["stc_agent_remember"])) {
    // Restore session from cookie
    $_SESSION["stc_agent_id"] = $_COOKIE["stc_agent_remember"];
    $_SESSION["stc_agent_name"] = $_COOKIE["stc_agent_name"];
    $_SESSION["stc_agent_role"] = $_COOKIE["stc_agent_role"];
    // Optionally refresh the cookie
    setcookie("stc_agent_remember", $_COOKIE["stc_agent_remember"], time() + $cookie_duration, "/");
    setcookie("stc_agent_name", $_COOKIE["stc_agent_name"], time() + $cookie_duration, "/");
    setcookie("stc_agent_role", $_COOKIE["stc_agent_role"], time() + $cookie_duration, "/");
}
// Neither session nor cookie exists
else {
    header("Location: index.html");
    exit();
}
?>
<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta http-equiv="Content-Language" content="en">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Status Down List - STC</title>
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1, user-scalable=no, shrink-to-fit=no" />
    <meta name="description" content="">
    <meta name="msapplication-tap-highlight" content="no">
    <!-- Latest compiled and minified CSS -->
    <!-- <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/css/bootstrap.min.css" crossorigin="anonymous"> -->
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <link href="./main.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        .stc-std-search-result{
/*            width: 1000px;*/
        }
        .fade:not(.show) {
          opacity: 10;
        }

        .tabledata-responsvie{
                overflow-x: auto;
                white-space: nowrap;
        }

        .stc-sdl-filter-card {
            border: 1px solid #e8ecf1;
            border-radius: 10px;
            box-shadow: 0 1px 3px rgba(16, 24, 40, 0.06);
        }
        .stc-sdl-filter-card .card-body {
            padding: 18px 20px 16px;
        }
        .stc-sdl-toolbar {
            display: flex;
            flex-wrap: wrap;
            gap: 12px 14px;
            align-items: flex-end;
        }
        .stc-sdl-field {
            flex: 1 1 160px;
            min-width: 140px;
            margin: 0;
        }
        .stc-sdl-field-loc {
            flex: 2 1 260px;
            min-width: 220px;
        }
        .stc-sdl-field-actions {
            flex: 0 0 auto;
            display: flex;
            gap: 8px;
            align-items: flex-end;
            margin-left: auto;
        }
        .stc-sdl-lbl {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475467;
            margin: 0 0 6px;
            letter-spacing: 0.01em;
        }
        .stc-sdl-toolbar .form-control {
            height: 38px;
            border-radius: 8px;
            border-color: #d0d5dd;
            font-size: 13px;
            box-shadow: none;
        }
        .stc-sdl-toolbar .form-control:focus {
            border-color: #3f6ad8;
            box-shadow: 0 0 0 3px rgba(63, 106, 216, 0.12);
        }
        #stc-agent-sup-std-location-find {
            background: #fff !important;
            color: #1d2939 !important;
            border: 1px solid #d0d5dd !important;
            text-align: left !important;
            font-weight: 500;
            padding-left: 12px;
            appearance: auto;
            -webkit-appearance: menulist;
        }
        .stc-sdl-btn-find {
            height: 38px;
            min-width: 96px;
            border-radius: 8px;
            font-weight: 600;
            padding: 0 18px;
            line-height: 38px;
            display: inline-block;
            text-align: center;
            background: #12b76a !important;
            border-color: #12b76a !important;
            color: #fff !important;
            box-shadow: none;
        }
        .stc-sdl-btn-find:hover {
            background: #039855 !important;
            border-color: #039855 !important;
            color: #fff !important;
        }
        .stc-sdl-btn-fields {
            height: 38px;
            border-radius: 8px;
            font-weight: 600;
            padding: 0 14px;
            line-height: 38px;
            display: inline-block;
            white-space: nowrap;
        }
        .stc-sdl-fields-wrap {
            position: relative;
        }
        .stc-datatable-filter-ul li{
            display: none;
            list-style: none;
            margin: 0;
            padding: 6px 10px;
            clear: both;
        }
        .stc-datatable-filter-ul{
            display: none;
            background: #fff;
            position: absolute;
            top: calc(100% + 6px);
            right: 0;
            z-index: 90;
            list-style-type: none;
            margin: 0;
            padding: 8px 0;
            min-width: 280px;
            max-height: 360px;
            overflow-y: auto;
            border: 1px solid #e4e7ec;
            border-radius: 10px;
            box-shadow: 0 8px 24px rgba(16, 24, 40, 0.12);
        }
        .stc-datatable-filter-ul .filter-span {
            margin-left: 8px;
            font-size: 12px;
            color: #344054;
        }
        .stc-datatable-filter{
            z-index: 90;
        }
        .stc-sdl-results-card {
            border: 1px solid #e8ecf1;
            border-radius: 10px;
            min-height: 120px;
            overflow: visible !important;
            min-width: 0;
        }
        .stc-sdl-results-card .card-body {
            padding: 16px;
            overflow: visible !important;
            min-width: 0;
        }
        .stc-sdl-pagination-wrap .pagination .page-item.disabled .page-link{
            pointer-events: none;
            opacity: 0.55;
        }
        .stc-std-search-result {
            width: 100%;
            max-width: 100%;
            min-width: 0;
            overflow: visible !important;
        }
        /* Force horizontal scroll — do not let Bootstrap .table width:100% squeeze columns */
        .stc-sdl-table-scroll {
            display: block !important;
            width: 100% !important;
            max-width: 100% !important;
            min-width: 0 !important;
            overflow-x: scroll !important;
            overflow-y: hidden !important;
            -webkit-overflow-scrolling: touch;
            border: 1px solid #e4e7ec;
            border-radius: 8px;
            background: #fff;
        }
        table.table.stc-sdl-data-table,
        .stc-sdl-data-table {
            width: max-content !important;
            min-width: 2600px !important;
            max-width: none !important;
            margin-bottom: 0 !important;
            table-layout: auto !important;
        }
        table.table.stc-sdl-data-table thead th,
        .stc-sdl-data-table thead th {
            white-space: nowrap !important;
            vertical-align: middle;
            font-size: 12px;
            background: #f8fafc;
            position: sticky;
            top: 0;
            z-index: 2;
            min-width: 120px;
            padding: 10px 12px !important;
            word-break: normal !important;
            overflow: visible !important;
        }
        table.table.stc-sdl-data-table tbody td,
        .stc-sdl-data-table tbody td {
            white-space: nowrap !important;
            vertical-align: middle;
            font-size: 13px;
            min-width: 120px;
            padding: 8px 12px !important;
            word-break: normal !important;
            overflow: visible !important;
        }
        #view-sdl .row,
        #view-sdl .col-md-12,
        #view-sdl .col-xl-12,
        #view-sdl .col-sm-12 {
            min-width: 0;
            max-width: 100%;
        }
        .stc-sdl-loading{
            padding: 24px;
            text-align: center;
            color: #6c757d;
        }
        @media (max-width: 991px) {
            .stc-sdl-field-actions {
                width: 100%;
                margin-left: 0;
            }
            .stc-sdl-btn-find,
            .stc-sdl-btn-fields {
                flex: 1;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <div class="app-container app-theme-white body-tabs-shadow fixed-sidebar fixed-header">
        <?php include_once("header-nav.php");?>
        <?php include_once("ui-setting.php");?>        
        <div class="app-main">
            <?php include_once("sidebar-nav.php");?>                   
            <div class="app-main__outer">
                <div class="app-main__inner">
                    <ul class="body-tabs body-tabs-layout tabs-animated body-tabs-animated nav">
                        <li class="nav-item">
                        <li class="nav-item">
                            <a role="tab" class="nav-link show active" id="tab-2" data-toggle="tab" href="#view-sdl">
                                <span>View Status Down List</span>
                            </a>
                        </li>
                    </ul>
                    <div class="tab-content">
                        <div class="tab-pane tabs-animation fade show active" id="view-sdl" role="tabpanel">
                            <div class="row">
                                <div class="col-md-12 col-xl-12">
                                    <div class="main-card mb-3 card stc-sdl-filter-card">
                                        <div class="card-body">
                                            <div class="stc-sdl-toolbar">
                                                <div class="stc-sdl-field stc-sdl-field-loc">
                                                    <label class="stc-sdl-lbl" for="stc-agent-sup-std-location-find">Location / Site</label>
                                                    <select class="form-control" id="stc-agent-sup-std-location-find">
                                                        <option value="NA">Select location</option>
                                                        <?php
                                                            include_once("../MCU/db.php");
                                                            $agent_id = mysqli_real_escape_string($con, (string)$_SESSION['stc_agent_id']);
                                                            // Include locations from: own supervisors, supervisor collaboration,
                                                            // and project collaboration (same as Project Management shared projects).
                                                            $query="
                                                                SELECT loc AS stc_status_down_list_plocation FROM (
                                                                    SELECT DISTINCT SDL.`stc_status_down_list_plocation` AS loc
                                                                    FROM `stc_status_down_list` SDL
                                                                    LEFT JOIN `stc_cust_pro_supervisor` S
                                                                      ON S.`stc_cust_pro_supervisor_id` = SDL.`stc_status_down_list_created_by`
                                                                    LEFT JOIN `stc_cust_pro_supervisor_collaborate` SC
                                                                      ON SC.`stc_cust_pro_supervisor_collaborate_userid` = SDL.`stc_status_down_list_created_by`
                                                                     AND SC.`stc_cust_pro_supervisor_collaborate_status` = 1
                                                                    WHERE (
                                                                        SC.`stc_cust_pro_supervisor_collaborate_teamid` = '".$agent_id."'
                                                                        OR S.`stc_cust_pro_supervisor_created_by` = '".$agent_id."'
                                                                    )

                                                                    UNION

                                                                    SELECT DISTINCT D.`stc_status_down_list_department_location` AS loc
                                                                    FROM `stc_status_down_list_department` D
                                                                    INNER JOIN `stc_cust_project` P
                                                                      ON P.`stc_cust_project_id` = D.`stc_status_down_list_department_loc_id`
                                                                    LEFT JOIN `stc_cust_project_collaborate` C
                                                                      ON C.`stc_cust_project_collaborate_projectid` = P.`stc_cust_project_id`
                                                                     AND C.`stc_cust_project_collaborate_status` = 1
                                                                    WHERE (
                                                                        P.`stc_cust_project_createdby` = '".$agent_id."'
                                                                        OR C.`stc_cust_project_collaborate_teamid` = '".$agent_id."'
                                                                    )

                                                                    UNION

                                                                    SELECT DISTINCT SDL2.`stc_status_down_list_plocation` AS loc
                                                                    FROM `stc_status_down_list` SDL2
                                                                    INNER JOIN `stc_cust_project` P2
                                                                      ON P2.`stc_cust_project_id` = SDL2.`stc_status_down_list_location`
                                                                    LEFT JOIN `stc_cust_project_collaborate` C2
                                                                      ON C2.`stc_cust_project_collaborate_projectid` = P2.`stc_cust_project_id`
                                                                     AND C2.`stc_cust_project_collaborate_status` = 1
                                                                    WHERE (
                                                                        P2.`stc_cust_project_createdby` = '".$agent_id."'
                                                                        OR C2.`stc_cust_project_collaborate_teamid` = '".$agent_id."'
                                                                    )
                                                                ) locs
                                                                WHERE loc IS NOT NULL
                                                                  AND TRIM(loc) <> ''
                                                                  AND loc <> 'Select'
                                                                ORDER BY loc ASC
                                                            ";
                                                            $dept_qry=mysqli_query($con, $query);
                                                            if ($dept_qry) {
                                                                while ($dept_row = mysqli_fetch_assoc($dept_qry)) {
                                                                    $loc = htmlspecialchars($dept_row['stc_status_down_list_plocation'], ENT_QUOTES, 'UTF-8');
                                                                    echo '<option value="'.$loc.'">'.$loc.'</option>';
                                                                }
                                                            }
                                                        ?>
                                                    </select>
                                                </div>
                                                <div class="stc-sdl-field">
                                                    <label class="stc-sdl-lbl" for="stc-agent-sup-search-field">Search</label>
                                                    <input type="text" id="stc-agent-sup-search-field" class="form-control stc-agent-sup-search-field" placeholder="Project, area, equipment…">
                                                </div>
                                                <div class="stc-sdl-field">
                                                    <label class="stc-sdl-lbl" for="stc-agent-sup-emptype">Employee type</label>
                                                    <select class="form-control stc-agent-sup-emptype" id="stc-agent-sup-emptype">
                                                        <option value="NA">All</option>
                                                        <option value="Service Group">Service Group</option>
                                                    </select>
                                                </div>
                                                <div class="stc-sdl-field">
                                                    <label class="stc-sdl-lbl" for="stc-agent-sup-status">Work status</label>
                                                    <select class="form-control stc-agent-sup-status" id="stc-agent-sup-status">
                                                        <option value="1">PLANNING</option>
                                                        <option value="2">DOWN</option>
                                                        <option value="3">WORK-IN-PROGRESS</option>
                                                        <option value="4">WORK DONE</option>
                                                        <option value="5">WORK COMPLETE</option>
                                                        <option value="6">CLOSED</option>
                                                    </select>
                                                </div>
                                                <div class="stc-sdl-field-actions">
                                                    <a href="#" class="btn btn-success stc-sdl-btn-find stc-std-list-show-hit"><i class="fa fa-search"></i> Find</a>
                                                    <div class="stc-sdl-fields-wrap">
                                                        <a href="javascript:void(0)" class="btn btn-primary stc-sdl-btn-fields data-fields-display">Data Fields</a>
                                                        <ul class="stc-datatable-filter-ul">
                                                            <?php
                                                                $data_filter = array(
                                                                    'EQUIPMENTTYPE' => 'EQUIPMENT TYPE',
                                                                    'EQUIPMENTNO' => 'EQUIPMENT NO',
                                                                    'EQUIPMENTSTATUS' => 'EQUIPMENT STATUS',
                                                                    'QUANITTY' => 'QUANITTY',
                                                                    'CAPACITY' => 'CAPACITY',
                                                                    'REASONATTRIBUTE' => 'REASON ATTRIBUTE',
                                                                    'JOBPLANNING' => 'JOB PLANNING',
                                                                    'TYPEOFJOB' => 'TYPE OF JOB',
                                                                    'VARIETIESOFJOB' => 'VARIETIES OF JOB',
                                                                    'PERMITNO' => 'PERMIT NO',
                                                                    'RESPONSIBLEPERSONNAMEMOBILENO' => 'RESPONSIBLE PERSON NAME & MOBILE NO',
                                                                    'DOWNREASON' => 'REASON',
                                                                    'MATERIALSREQ' => 'MATERIALS REQ',
                                                                    'MANPOWERREQ' => 'MAN POWER REQ',
                                                                    'TOOLSREQ' => 'TOOLS REQ',
                                                                    'WORKCOMPLETIONTARGETDATE' => 'WORK COMPLETION TARGET DATE',
                                                                    'ACTUALWORKCOMPLETIONDATE' => 'ACTUAL WORK COMPLETION DATE',
                                                                    'USEDMATERIAL' => 'USED MATERIAL',
                                                                    'STOCKMATERIAL' => 'STOCK MATERIAL',
                                                                    'DOWNPERIOD' => 'DOWN PERIOD',
                                                                    'WORKSTATUS' => 'WORK STATUS',
                                                                    'PENDINGREASON' => 'PENDING REASON',
                                                                    'JOBDONEDETAILS' => 'JOB DONE DETAILS',
                                                                    'REMARKS' => 'REMARKS',
                                                                    'CREATEDDETAILS' => 'CREATOR NAME & CONTACT NUMBER',
                                                                    'CREATEDBY' => 'CREATED BY',
                                                                    'DESIGNATION' => 'DESIGNATION',
                                                                    'UPDATEDBY' => 'UPDATED BY',
                                                                    'UPDATEDON' => 'UPDATED ON',
                                                                    'STATUSUPDATEDBY' => 'STATUS UPDATED BY',
                                                                    'STATUSUPDATEDON' => 'STATUS UPDATED ON'
                                                                );
                                                                foreach($data_filter as $data_filter_key=>$data_filter_row){
                                                                    echo '<li><input type="checkbox" class="stc-datatable-filter" style="display:block;float:left;position:relative;top:3px" id="'.$data_filter_key.'" value="'.$data_filter_key.'"><span class="filter-span">'.$data_filter_row.'</span></li>';
                                                                }
                                                            ?>
                                                        </ul>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-12 col-xl-12">
                                    <div class="main-card mb-3 card stc-sdl-results-card">
                                        <div class="card-body">
                                            <div class="stc-std-search-result">
                                                <div class="text-muted text-center" style="padding:28px 12px;">Select a location and click Find.</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://code.jquery.com/jquery-2.2.4.min.js"></script>
    <script type="text/javascript" src="./assets/scripts/main.js"></script>
    <script src="//cdn.rawgit.com/rainabba/jquery-table2excel/1.1.0/dist/jquery.table2excel.min.js"></script>
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.4.1/js/bootstrap.min.js"></script>
    <script>
        $(document).ready(function(){
            $('body').delegate('.search-icon', 'click', function(e){
                e.preventDefault();
                $(this).hide();
                $('.search-icon-2').show();
            });

            $('body').delegate('.search-icon-2', 'click', function(e){
                var pd_title=$('.agent-pro-search').val();
                if(pd_title!=""){
                    window.location.href="stc-product.php?pd_name="+pd_title;
                }
            });    
        });
        $(document).ready(function(){
            var url = document.location.href;
            var qs = url.substring(url.indexOf('?') + 1).split('&');
            for(var i = 0, result = {}; i < qs.length; i++){
                qs[i] = qs[i].split('=');
                result[qs[i][0]] = decodeURIComponent(qs[i][1]);
            }
            $("."+result.page).addClass("mm-active");
            $("."+result.subpage).addClass("mm-active");
            if(result.page==undefined){
                $(".home").addClass("mm-active");
            }
        });
    </script>
    <script>
        $(document).ready(function(){
            var sdlPageState = { page: 1, per_page: 25 };

            function stcLoadDownList(page){
                var location_id=$('#stc-agent-sup-std-location-find').val();
                var search=$('.stc-agent-sup-search-field').val();
                var emptype=$('.stc-agent-sup-emptype').val();
                var status=$('.stc-agent-sup-status').val();
                if(location_id=="NA"){
                    alert("Please select location/sitename");
                    return;
                }
                if(page){
                    sdlPageState.page = parseInt(page, 10) || 1;
                }
                $('.stc-datatable-filter-ul').hide();
                $('.stc-datatable-filter-ul li').hide();
                $('.stc-std-search-result').html('<div class="stc-sdl-loading">Loading records...</div>');
                $.ajax({
                    url         : "nemesis/stc_project.php",
                    method      : "POST",
                    data        : {
                        stc_down_list_hit:1,
                        location_id:location_id,
                        search:search,
                        emptype:emptype,
                        status:status,
                        sdl_page:sdlPageState.page,
                        sdl_per_page:sdlPageState.per_page
                    },
                    success     : function(response_sdl){
                        $('.stc-std-search-result').html(response_sdl);
                        $('.stc-datatable-filter').prop('checked', false);
                        $('.stc-sdl-per-page').val(String(sdlPageState.per_page));
                    },
                    error       : function(){
                        $('.stc-std-search-result').html('<div class="stc-sdl-loading text-danger">Failed to load records. Please try again.</div>');
                    }
                });
            }

            $('.stc-agent-sup-search-field').on('keydown', function(e){
                if(e.which === 13){
                    e.preventDefault();
                    sdlPageState.page = 1;
                    stcLoadDownList(1);
                }
            });

            // call status down list
            $('body').delegate('.stc-std-list-show-hit', 'click', function(e){
                e.preventDefault();
                sdlPageState.page = 1;
                stcLoadDownList(1);
            });

            $('body').delegate('.stc-sdl-page-link', 'click', function(e){
                e.preventDefault();
                if($(this).closest('.page-item').hasClass('disabled')){
                    return;
                }
                var page=$(this).data('page');
                stcLoadDownList(page);
            });

            $('body').delegate('.stc-sdl-per-page', 'change', function(){
                sdlPageState.per_page = parseInt($(this).val(), 10) || 15;
                sdlPageState.page = 1;
                $('.stc-sdl-per-page').val(String(sdlPageState.per_page));
                stcLoadDownList(1);
            });

            $('body').delegate('tr', 'click', function(e){
                $('tr').css('background-color', '');
                $(this).css('background-color', 'rgb(221 219 255)');
            });
            
            // change status
            $('body').delegate('.stc-set-to-complete', 'click', function(e){
                e.preventDefault();
                var sdl_id=$(this).attr("id");
                var status_id='5';
                $(this).hide();
                $.ajax({
                    url         : "nemesis/stc_project.php",
                    method      : "POST",
                    data        : {
                        stc_status_change_hit:1,
                        status_id:status_id,
                        sdl_id:sdl_id
                    },
                    success     : function(response_sdl){
                        alert(response_sdl);
                    }
                });
            });

            // change status
            $('body').delegate('.stc-set-to-close', 'click', function(e){
                e.preventDefault();
                var sdl_id=$(this).attr("id");
                var status_id='6';
                $(this).hide();
                $.ajax({
                    url         : "nemesis/stc_project.php",
                    method      : "POST",
                    data        : {
                        stc_status_change_hit:1,
                        status_id:status_id,
                        sdl_id:sdl_id
                    },
                    success     : function(response_sdl){
                        alert(response_sdl);
                        stcLoadDownList(sdlPageState.page);
                    }
                });
            });

            // show jobdone modal
            $('body').delegate('.stc-cust-std-update', 'click', function(e){
                e.preventDefault();
                var sdl_id=$(this).attr("id");
                var sdl_message=$(this).attr("message");
                $('#stc-cust-std-hidden-stdid').val(sdl_id);
                $('.stc-cust-ag-jobdonedetails').val(sdl_message);
                $('.bd-std-jobdonedetails-modal-lg').modal('show');
            });

            // jobdone details save
            $('body').delegate('.stc-cust-ag-jobdonedetails-save', 'click', function(e){
                e.preventDefault();
                var jobdonedetails=$(".stc-cust-ag-jobdonedetails").val();
                var sdl_id=$('#stc-cust-std-hidden-stdid').val();
                if(jobdonedetails==""){
                    alert("Please provide job done details.");
                }else{
                    $.ajax({
                        url         : "nemesis/stc_project.php",
                        method      : "POST",
                        data        : {
                            stc_job_description_change_hit:1,
                            jobdonedetails:jobdonedetails,
                            sdl_id:sdl_id
                        },
                        success     : function(response_sdl){
                            alert(response_sdl);
                            $(".stc-cust-ag-jobdonedetails").val('');
                            $('.bd-std-jobdonedetails-modal-lg').modal('hide');
                        }
                    });
                }
            });

            // data table filter
            $('body').delegate('.stc-datatable-filter', 'change', function(e){
                e.preventDefault();
                var value = $(this).val();
                if($(this).prop('checked')==true){
                    $('.'+value).hide();
                }else{
                    $('.'+value).show();
                }
            });

            $('body').delegate('.data-fields-display', 'click', function(e){
                e.preventDefault();
                var $ul = $('.stc-datatable-filter-ul');
                if($ul.is(':visible')){
                    $ul.hide();
                    $ul.find('li').hide();
                }else{
                    $ul.show();
                    $ul.find('li').show();
                }
            });

            $(document).on('click', function(e){
                if(!$(e.target).closest('.stc-sdl-fields-wrap').length){
                    $('.stc-datatable-filter-ul').hide();
                    $('.stc-datatable-filter-ul li').hide();
                }
            });

            $('body').delegate('.filter-span', 'click', function(e){
                e.preventDefault();
                $(this).parent().find('input').click();
            });

        });
    </script>
</body>
</html>
<div class="modal fade bd-std-jobdonedetails-modal-lg" tabindex="-1" role="dialog" aria-labelledby="myLargeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="exampleModalLongTitle">Job Done Details</h5>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-md-12 col-sm-12 col-xl-12">
                        <div class="main-card mb-3 card">
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-12 col-sm-12 col-xl-12">
                                        <h5 class="card-title" align="center">Job Done Details</h5>
                                    </div>
                                    <div class="col-md-12 col-sm-12 col-xl-12">
                                        <textarea class="form-control stc-cust-ag-jobdonedetails" placeholder="Enter Job Done Details"></textarea>
                                    </div>
                                    <div class="col-md-12 col-sm-12 col-xl-12">
                                        <input type="hidden" id="stc-cust-std-hidden-stdid">
                                        <button class="form-control btn btn-success stc-cust-ag-jobdonedetails-save">Save</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>