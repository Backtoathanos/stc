<?php 
$combinerNameParam = isset($_GET['combiner_name']) ? trim((string)$_GET['combiner_name']) : '';
$hasProId = isset($_GET['pro_id']) && $_GET['pro_id'] !== '';
$combinerOnlyMode = (!$hasProId && $combinerNameParam !== '');

if($hasProId || $combinerOnlyMode){
    $dateFrom=date('Y-m-d', strtotime($_GET['dateFrom']));
    $dateTo=date('Y-m-d', strtotime($_GET['dateTo']));
    $str_length = 5;
    $num = $hasProId ? $_GET['pro_id'] : 0;
    $str = $hasProId ? substr("0000{$num}", -$str_length) : 'COMB';
    $custIdFilter = isset($_GET['cust_id']) ? (int)$_GET['cust_id'] : 0;

    include "../MCU/db.php";
    if (!function_exists('stc_rent_monthly')) {
        function stc_rent_monthly($purchase_rate, $rent_percent){
            return round((float)$purchase_rate * (float)$rent_percent / 100, 2);
        }
    }
    if (!function_exists('stc_rent_span_label')) {
        function stc_rent_span_label($days){
            $days = (int)$days;
            if ($days < 1) {
                return '0 days';
            }
            $months = (int)floor($days / 30);
            $left = $days % 30;
            $parts = array();
            if ($months > 0) {
                $parts[] = $months.' month'.($months === 1 ? '' : 's');
            }
            if ($left > 0) {
                $parts[] = $left.' day'.($left === 1 ? '' : 's');
            }
            return implode(' ', $parts);
        }
    }
    if (!function_exists('stc_rent_bill_line')) {
        function stc_rent_bill_line($qty, $sale_rate, $returnable, $rent_percent, $item_type, $rec_date, $date_from, $date_to, $purchase_rate = 0, $return_date = ''){
            $qty = (float)$qty;
            $sale_rate = round((float)$sale_rate, 2);
            $monthly = stc_rent_monthly($purchase_rate, $rent_percent);
            // Product Returnable + rent % is the source of truth (not requisition item_type).
            // Overlap of [dispatch → return/today] with sheet window — carry rent into later months until returned.
            if ((int)$returnable === 1 && $monthly > 0) {
                $start = strtotime(substr((string)$rec_date, 0, 10));
                $from = strtotime(substr((string)$date_from, 0, 10));
                $to = strtotime(substr((string)$date_to, 0, 10));
                $today = strtotime(date('Y-m-d'));
                $returned = $return_date !== '' ? strtotime(substr((string)$return_date, 0, 10)) : false;
                $out_end = $returned ?: $today;
                $win_start = max($start ?: 0, $from ?: 0);
                $win_end = min($to ?: $out_end, $out_end);
                $days = ($win_start && $win_end >= $win_start) ? (int)floor(($win_end - $win_start) / 86400) + 1 : 0;
                $months = $days / 30;
                return array(
                    'rate' => $monthly,
                    'total' => round($qty * $monthly * $months, 2),
                    'days' => $days,
                    'months' => round($months, 2),
                    'rent' => true,
                    'carried' => ($start && $from && $start < $from) ? 1 : 0,
                );
            }
            return array('rate' => $sale_rate, 'total' => round($qty * $sale_rate, 2), 'days' => 0, 'months' => 0, 'rent' => false, 'carried' => 0);
        }
    }
    foreach (array('stc_product_returnable' => 'TINYINT(1) NOT NULL DEFAULT 0', 'stc_product_rent_per_day' => 'DECIMAL(12,2) NOT NULL DEFAULT 0', 'stc_product_rent_percent' => 'DECIMAL(8,2) NOT NULL DEFAULT 0') as $col => $def) {
        $cq = mysqli_query($con, "SHOW COLUMNS FROM `stc_product` LIKE '".$col."'");
        if ($cq && mysqli_num_rows($cq) === 0) {
            mysqli_query($con, "ALTER TABLE `stc_product` ADD `".$col."` ".$def);
        }
    }

    $get_stc_purchase_product = array(
        'stc_cust_project_title' => $combinerNameParam !== '' ? $combinerNameParam : '',
        'stc_cust_project_responsive_person' => ''
    );

    if ($hasProId) {
        $checkpurchaseorder=mysqli_query($con, "
          SELECT * FROM `stc_cust_project`
          WHERE `stc_cust_project_id`='".mysqli_real_escape_string($con, $_GET['pro_id'])."'
        ");
        
        if(!$checkpurchaseorder || mysqli_num_rows($checkpurchaseorder) == 0) {
            echo "<div style='text-align: center; padding: 50px; color: #dc3545;'>";
            echo "<h2>Project Not Found</h2>";
            echo "<p>The requested project does not exist or you don't have permission to view it.</p>";
            echo "<a href='javascript:history.back()' class='btn btn-primary'>Go Back</a>";
            echo "</div>";
            exit;
        }
        
        $get_stc_purchase_product=mysqli_fetch_assoc($checkpurchaseorder);
    } else {
        // Combiner-wide view: confirm combiner reference exists
        $chkComb = mysqli_query($con, "
          SELECT stc_requisition_combiner_id
          FROM stc_requisition_combiner
          WHERE stc_requisition_combiner_refrence='".mysqli_real_escape_string($con, $combinerNameParam)."'
          LIMIT 1
        ");
        if(!$chkComb || mysqli_num_rows($chkComb) == 0) {
            echo "<div style='text-align: center; padding: 50px; color: #dc3545;'>";
            echo "<h2>Req Combiner Not Found</h2>";
            echo "<p>No combiner found for: ".htmlspecialchars($combinerNameParam, ENT_QUOTES, 'UTF-8')."</p>";
            echo "<a href='javascript:history.back()' class='btn btn-primary'>Go Back</a>";
            echo "</div>";
            exit;
        }
        $get_stc_purchase_product['stc_cust_project_title'] = $combinerNameParam;
        $get_stc_purchase_product['stc_cust_project_responsive_person'] = 'All Sites';
    }
    $get_purchase_product_merchant_name=$get_stc_purchase_product['stc_cust_project_title'];
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="X-UA-Compatible" content="ie=edge" />
    <title><?php echo $combinerOnlyMode ? 'Req Combiner Expense - '.htmlspecialchars($combinerNameParam, ENT_QUOTES, 'UTF-8') : 'Project Expense Details - STC-'.$str; ?></title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Roboto:400,700" />
    <!-- https://fonts.google.com/specimen/Roboto -->
    <link rel="stylesheet" href="css/fontawesome.min.css" />
    <!-- https://fontawesome.com/ -->
    <!-- <link rel="stylesheet" href="stark_tower/jquery-ui-datepicker/jquery-ui.min.css" type="text/css" /> -->
    <!-- http://api.jqueryui.com/datepicker/ -->
    <link rel="stylesheet" href="https://stcassociate.com/stc_symbiote/css/bootstrap.min.css" />
    <!-- https://getbootstrap.com/ -->
    <link rel="stylesheet" href="https://stcassociate.com/stc_symbiote/css/templatemo-style.css">

    <link rel="stylesheet" href="https://stcassociate.com/stc_symbiote/css/awsomeminho.css">

    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://s3-us-west-2.amazonaws.com/s.cdpn.io/3/infinite.css">

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/3.5.2/animate.min.css">

    <style>
        .invoice table {
            width: 100%;
            border-collapse: collapse;
            border-spacing: 0;
            margin-bottom: 20px;
        }

        .invoice table td,
        .invoice table th {
            padding: 5px;
            /* background: #7d6161; */
            border-bottom: 1px solid #fff;
        }

        .invoice table th {
            white-space: nowrap;
            font-weight: 400;
            font-size: 16px;
        }

        .invoice table td h3 {
            margin: 0;
            font-weight: 400;
            /* color: #7d6161; */
            font-size: 1.2em;
        }

        .invoice table .qty,
        .invoice table .total,
        .invoice table .unit {
            text-align: right;
            font-size: 1.2em;
        }

        .invoice table .no {
            color: #fff;
            font-size: 1.6em;
            background: #3989c6;
        }

        .invoice table .unit {
            background: #ddd;
        }

        .invoice table tbody tr:last-child td {
            border: none;
        }

        .invoice table tfoot td {
            background: 0 0;
            border-bottom: none;
            white-space: nowrap;
            text-align: right;
            padding: 10px 20px;
            font-size: 1.2em;
            border-top: 1px solid #aaa;
        }

        .invoice table tfoot tr:first-child td {
            border-top: none;
        }

        .invoice table tfoot tr:last-child td {
            color: #3989c6;
            font-size: 1.4em;
            border-top: 1px solid #3989c6;
        }

        .invoice table tfoot tr td:first-child {
            border: none;
        }

        .tfootar {
            font-size: 20px;
            font-weight: bold;
        }

        .invoice {
            background-color: #FFF;
        }

        .summary-card {
            transition: transform 0.3s ease;
        }

        .summary-card:hover {
            transform: translateY(-5px);
        }

        .table-row:hover {
            background-color: #f8f9fa;
        }

        .status-badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: bold;
        }

        .status-active {
            background-color: #d4edda;
            color: #155724;
        }

        .status-pending {
            background-color: #fff3cd;
            color: #856404;
        }

        .status-completed {
            background-color: #d1ecf1;
            color: #0c5460;
        }

        .page-break {
            page-break-before: always;
            break-before: page;
        }

        .table-row {
            page-break-inside: avoid;
        }

        @media print {
            .invoice {
                margin-top: -5px;
                font-size: 15px !important;
                overflow: hidden !important;
            }

            /* Repeat header on every printed page */
            .print-page {
                width: 100%;
                border-collapse: collapse;
                margin: 0;
            }

            .print-page thead {
                display: table-header-group;
            }

            .print-page tbody {
                display: table-row-group;
            }

            /* IMPORTANT: only reset the OUTER wrapper cells (not nested table cells) */
            .print-page > thead > tr > td,
            .print-page > tbody > tr > td {
                padding: 0 !important;
                border: none !important;
                background: transparent !important;
                color: black;
            }

            .invoice footer {
                position: absolute;
                bottom: 10px;
                page-break-after: always;
            }

            /*.invoice>div:last-child {
              page-break-before: always;
          }*/

            .hidden-print footer {
                visibility: hidden;
            }

            .hidden-print {
                display: none !important;
            }

            .tm-footer {
                visibility: hidden;
            }

            .block-foot {
                position: relative;
                bottom: 0px;
            }

            /*tfoot {
            page-break-inside: avoid;
          }*/
            .invoice .header {
                border-bottom: 2px solid;
                margin-bottom: 10px;
            }

            .invoice .med {
                position: relative;
                top: 0px;
                bottom: 0px;
            }

            .block-foot {
                position: fixed;
                margin-bottom: -8px;
            }

            .table {
                height: 100%;
            }

            #logo_print_pre {
                margin-top: 6px;
                float: right;
                margin-right: 0px;
            }

            #logo_print_pre {
                margin-top: 6px;
                float: right;
                margin-right: 0px;
            }
        }
    </style>
</head>

<body>
    <div class="text-right hidden-print">
        <button id="printInvoice" class="btn btn-info"><i class="fas fa-print"></i> Print</button>
        <button class="btn btn-info"><i class="fas fa-file-pdf-o"></i> Export as PDF</button>
    </div>

    <div class="container-fluid tm-mt-big tm-mb-big invoice">
        <div class="print-footer"></div>
        <table class="print-page">
            <thead>
                <tr>
                    <td>
                        <div class="row header">
                            <!-- Create order -->
                            <div class="col-xl-4 col-lg-4 col-md-4 col-sm-4">
                                <div style="height: 50px;"><img style="height: 50px;"
                                        src="https://stcassociate.com/stc_symbiote/img/stc-header.png"></div>
                                <p>
                                    Rajmahal Apartment, D/304 3rd Floor, Block No 1, Pardih, Jamshedpur, Jharkhand
                                    832110
                                </p>
                                <p>
                                    Mobile No. : +91-8986811304<br>
                                    E.Mail:stc111213@gmail.com<br>
                                    GSTIN: 20JCBPS6008G1ZT
                                </p>
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
                                <h2 align="center"><?php echo $combinerOnlyMode ? 'Req Combiner Expense Summary' : 'Project Expense Summary'; ?></h2>
                                <div style="text-align: center;">
                                    <?php if ($combinerOnlyMode) { ?>
                                    <h4 align="center">Req Combiner:
                                        <?php echo htmlspecialchars($combinerNameParam, ENT_QUOTES, 'UTF-8'); ?>
                                    </h4>
                                    <?php } else { ?>
                                    <h4 align="center">Project ID: STC/P/
                                        <?php echo $str; ?>
                                    </h4>
                                    <?php } ?>
                                    <h4 align="center">Date:
                                        <?php echo date('d-m-Y'); ?>
                                    </h4>
                                </div>
                            </div>
                            <div class="col-xl-2 col-lg-2 col-md-2 col-sm-2" style="text-align: right;">
                                <a target="_blank" id="logo_print_pre" href="#" style="float: right;">
                                    <img src="https://stcassociate.com/stc_symbiote/img/stc_logo.png"
                                        style="max-height: 120px; width: auto;">
                                </a>
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
                                <div style="font-size: 18px; margin-bottom: 20px;" class="">
                                    <?php if ($combinerOnlyMode) { ?>
                                    <p><strong>Req Combiner:</strong>
                                        <?php echo htmlspecialchars($combinerNameParam, ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <p><strong>Scope:</strong> All sites under this combiner</p>
                                    <?php } else { ?>
                                    <p><strong>Project:</strong>
                                        <?php echo htmlspecialchars($get_stc_purchase_product['stc_cust_project_title'], ENT_QUOTES, 'UTF-8'); ?>
                                    </p>
                                    <?php
                                    if ($combinerNameParam !== '') {
                                        echo '<p><strong>Req Combiner:</strong> '.htmlspecialchars($combinerNameParam, ENT_QUOTES, 'UTF-8').'</p>';
                                    }
                                    ?>
                                    <?php } ?>
                                </div>
                            </div>
                            <div class="col-xl-6 col-lg-6 col-md-6 col-sm-6">
                                <div style="font-size: 18px; margin-bottom: 20px;" class="">
                                    <p><strong>Duration:</strong>
                                        <?php echo date('d-m-Y', strtotime($dateFrom)); ?>
                                        to
                                        <?php echo date('d-m-Y', strtotime($dateTo)); ?>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <!-- main area -->
                        <div class="row med">
                            <div class="container-fluid">
                                <!-- Create order -->
                                <div class="row" style="margin-top: 10px;">
                                    <div class="col-xl-12 col-lg-12 col-md-12">
                                        <div class="">
                                            <h4><b>Kind Attn: Mr/Miss.
                                                    <?php echo $get_stc_purchase_product['stc_cust_project_responsive_person']; ?>
                                                </b></h4>
                                        </div>
                                        
                                    </div>
                                    <!-- Requisitions for Current Month -->
                                    <div class="row" style="margin-top: 30px;">
                                        <div class="col-xl-12 col-lg-12 col-md-12">
                                            <table border="0" cellspacing="0" cellpadding="0"
                                                style="width: 100%; border-collapse: collapse; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); table-layout: fixed;">
                                                <thead>
                                                    <tr style="background-color: #3989c6; color: white;">
                                                        <th
                                                            style="padding: 10px; text-align: center; border: 1px solid #ddd; width: 6%;">
                                                            SL
                                                            No</th>
                                                        <?php if ($combinerOnlyMode) { ?>
                                                        <th
                                                            style="padding: 10px; text-align: left; border: 1px solid #ddd; width: 22%;">
                                                            Site Name</th>
                                                        <?php } ?>
                                                        <th
                                                            style="padding: 10px; text-align: left; border: 1px solid #ddd; width: <?php echo $combinerOnlyMode ? '35%' : '50%'; ?>;">
                                                            Item Name</th>
                                                        <th
                                                            style="padding: 10px; text-align: center; border: 1px solid #ddd; width: 10%;">
                                                            Unit</th>
                                                        <th
                                                            style="padding: 10px; text-align: center; border: 1px solid #ddd; width: 10%;">
                                                            Qty</th>
                                                        <th
                                                            style="padding: 10px; text-align: right; border: 1px solid #ddd; width: 12%;">
                                                            Rate</th>
                                                        <th
                                                            style="padding: 10px; text-align: right; border: 1px solid #ddd; width: 12%;">
                                                            Total</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                <?php
                                                    // Get requisitions with proper joins and rate calculation
                                                    $combinerName = $combinerNameParam;
                                                    $combinerJoin = '';
                                                    $combinerWhere = '';
                                                    if ($combinerName !== '') {
                                                        $combinerJoin = "
                                                        INNER JOIN stc_requisition_combiner_req CR
                                                          ON CR.stc_requisition_combiner_req_requisition_id = C.stc_cust_super_requisition_list_id
                                                        INNER JOIN stc_requisition_combiner RC
                                                          ON RC.stc_requisition_combiner_id = CR.stc_requisition_combiner_req_comb_id
                                                        ";
                                                        $combinerWhere = " AND RC.stc_requisition_combiner_refrence = '".mysqli_real_escape_string($con, $combinerName)."' ";
                                                    }
                                                    $projectWhere = '';
                                                    $custWhere = '';
                                                    if ($combinerOnlyMode) {
                                                        if ($custIdFilter > 0) {
                                                            $custWhere = " AND D.stc_cust_project_cust_id = '".mysqli_real_escape_string($con, (string)$custIdFilter)."' ";
                                                        }
                                                    } else {
                                                        $projectWhere = " AND D.stc_cust_project_id = '".mysqli_real_escape_string($con, $_GET['pro_id'])."' ";
                                                    }
                                                    $query="
                                                        SELECT 
                                                        D.stc_cust_project_id,
                                                        D.stc_cust_project_title as site_name,
                                                        B.stc_cust_super_requisition_list_items_title as item_name,
                                                        B.stc_cust_super_requisition_list_items_unit as unit,
                                                        A.stc_cust_super_requisition_list_items_rec_recqty as qty,
                                                        E.stc_purchase_product_adhoc_rate as rate,
                                                        IFNULL(E.stc_purchase_product_adhoc_prate, 0) AS purchase_rate,
                                                        A.stc_cust_super_requisition_list_items_rec_date as rec_date,
                                                        IFNULL(P.stc_product_returnable, 0) AS returnable,
                                                        IFNULL(P.stc_product_rent_percent, 0) AS rent_percent,
                                                        B.stc_cust_super_requisition_items_type AS item_type
                                                        FROM stc_cust_super_requisition_list_items_rec A 
                                                        INNER JOIN stc_cust_super_requisition_list_items B
                                                        ON A.stc_cust_super_requisition_list_items_rec_list_item_id = B.stc_cust_super_requisition_list_id
                                                        INNER JOIN stc_cust_super_requisition_list C
                                                        ON A.stc_cust_super_requisition_list_items_rec_list_id = C.stc_cust_super_requisition_list_id
                                                        INNER JOIN stc_cust_project D
                                                        ON C.stc_cust_super_requisition_list_project_id = D.stc_cust_project_id
                                                        INNER JOIN stc_purchase_product_adhoc E
                                                        ON A.stc_cust_super_requisition_list_items_rec_list_poaid = E.stc_purchase_product_adhoc_id
                                                        LEFT JOIN stc_product P ON P.stc_product_id = E.stc_purchase_product_adhoc_productid
                                                        ".$combinerJoin."
                                                        WHERE (
                                                            (
                                                                IFNULL(P.stc_product_returnable,0)=1
                                                                AND IFNULL(P.stc_product_rent_percent,0)>0
                                                                AND DATE(A.stc_cust_super_requisition_list_items_rec_date) <= '".$dateTo."'
                                                            )
                                                            OR
                                                            (
                                                                (IFNULL(P.stc_product_returnable,0)=0 OR IFNULL(P.stc_product_rent_percent,0)<=0)
                                                                AND DATE(A.stc_cust_super_requisition_list_items_rec_date) BETWEEN '".$dateFrom."' AND '".$dateTo."'
                                                            )
                                                        )
                                                        ".$projectWhere.$custWhere."
                                                        AND (E.stc_purchase_product_adhoc_rate > 0 OR (IFNULL(P.stc_product_returnable,0)=1 AND IFNULL(P.stc_product_rent_percent,0)>0))
                                                        ".$combinerWhere."
                                                        ORDER BY D.stc_cust_project_title, B.stc_cust_super_requisition_list_items_title ASC
                                                    ";
                                                    // echo $query;
                                                    $requisition_query = mysqli_query($con, $query);
                                                    $rows_per_page = 20;
                                                    $grand_total = 0;
                                                    $rows = array();

                                                    if ($requisition_query) {
                                                        while ($req_row = mysqli_fetch_assoc($requisition_query)) {
                                                            $bill = stc_rent_bill_line(
                                                                $req_row['qty'],
                                                                $req_row['rate'],
                                                                $req_row['returnable'],
                                                                $req_row['rent_percent'],
                                                                $req_row['item_type'],
                                                                $req_row['rec_date'],
                                                                $dateFrom,
                                                                $dateTo,
                                                                $req_row['purchase_rate']
                                                            );
                                                            // Skip rent lines with no overlap in this sheet window
                                                            if (!empty($bill['rent']) && (int)$bill['days'] < 1) {
                                                                continue;
                                                            }
                                                            $rate = $bill['rate'];
                                                            $total = $bill['total'];
                                                            if ($bill['rent']) {
                                                                $span = stc_rent_span_label($bill['days']);
                                                                $carry = !empty($bill['carried']) ? ' carried' : '';
                                                                $req_row['item_name'] .= ' (rent ₹'.number_format($bill['rate'], 2).'/month × '.$span.$carry.')';
                                                            }
                                                            $req_row['rate'] = $rate;
                                                            $req_row['total'] = $total;
                                                            $rows[] = $req_row;
                                                            $grand_total += $total;
                                                        }
                                                    }

                                                    $total_rows = count($rows);
                                                    $total_pages = ($total_rows > 0) ? (int) ceil($total_rows / $rows_per_page) : 1;
                                                    $sl = 0;

                                                    if ($total_rows > 0) {
                                                        foreach ($rows as $req_row) {
                                                            $sl++;
                                                            $rate = $req_row['rate'];
                                                            $total = $req_row['total'];
                                                            $row_break_class = (($sl > 1) && (($sl - 1) % $rows_per_page === 0)) ? ' page-break' : '';
                                                ?>
                                                <?php $colCount = $combinerOnlyMode ? 7 : 6; $labelSpan = $colCount - 1; ?>
                                                <tr class="table-row<?php echo $row_break_class; ?>">
                                                    <td
                                                        style="padding: 12px; text-align: center; border: 1px solid #ddd; background-color: #f8f9fa;">
                                                        <?php echo $sl; ?>
                                                    </td>
                                                    <?php if ($combinerOnlyMode) { ?>
                                                    <td
                                                        style="padding: 12px; text-align: left; border: 1px solid #ddd;">
                                                        <?php echo htmlspecialchars(isset($req_row['site_name']) ? $req_row['site_name'] : ''); ?>
                                                    </td>
                                                    <?php } ?>
                                                    <td
                                                        style="padding: 12px; text-align: left; border: 1px solid #ddd;">
                                                        <?php echo htmlspecialchars($req_row['item_name']); ?>
                                                    </td>
                                                    <td
                                                        style="padding: 12px; text-align: left; border: 1px solid #ddd;">
                                                        <?php echo htmlspecialchars($req_row['unit']); ?>
                                                    </td>
                                                    <td
                                                        style="padding: 12px; text-align: center; border: 1px solid #ddd;">
                                                        <?php echo number_format($req_row['qty'], 2); ?>
                                                    </td>
                                                    <td
                                                        style="padding: 12px; text-align: right; border: 1px solid #ddd;">
                                                        ₹
                                                        <?php echo number_format($rate, 2); ?>
                                                    </td>
                                                    <td
                                                        style="padding: 12px; text-align: right; border: 1px solid #ddd; font-weight: bold;">
                                                        ₹
                                                        <?php echo number_format($total, 2); ?>
                                                    </td>
                                                </tr>
                                                <?php
                                                            if (($sl % $rows_per_page === 0) && ($sl < $total_rows)) {
                                                                $page_no = (int) ($sl / $rows_per_page);
                                                ?>
                                                <tr>
                                                    <td colspan="<?php echo $colCount; ?>"
                                                        style="padding: 8px 0; text-align: right; border: none; font-size: 12px; color: #333;">
                                                        Page <?php echo $page_no; ?> of <?php echo $total_pages; ?>
                                                    </td>
                                                </tr>
                                                <?php
                                                            }
                                                        }
                                                ?>
                                                <tr
                                                    style="background-color: #f8f9fa; font-weight: bold; border-top: 2px solid #3989c6;">
                                                    <td colspan="<?php echo $labelSpan; ?>"
                                                        style="padding: 15px; text-align: right; border: 1px solid #ddd; font-size: 16px;">
                                                        Grand Total:</td>
                                                    <td
                                                        style="padding: 15px; text-align: right; border: 1px solid #ddd; font-size: 16px; color: #3989c6;">
                                                        ₹
                                                        <?php echo number_format($grand_total, 2); ?>
                                                    </td>
                                                </tr>
                                                <?php
                                                    } else {
                                                        $colCount = $combinerOnlyMode ? 7 : 6;
                                                ?>
                                                <tr>
                                                    <td colspan="<?php echo $colCount; ?>"
                                                        style="padding: 40px; text-align: center; border: 1px solid #ddd; color: #666; background-color: #f8f9fa;">
                                                        <i class="fas fa-inbox"
                                                            style="font-size: 48px; color: #ccc; margin-bottom: 15px;"></i>
                                                        <h4 style="color: #666; margin: 15px 0;">No Requisitions Found
                                                        </h4>
                                                        <p style="margin: 0;">No requisitions were found for the date range (
                                                            <?php echo date('d M Y', strtotime($dateFrom)); ?> to
                                                            <?php echo date('d M Y', strtotime($dateTo)); ?>)
                                                        </p>
                                                    </td>
                                                </tr>
                                                <?php
                                                    }

                                                    $last_page_no = ($total_rows > 0) ? $total_pages : 1;
                                                    $colCount = $combinerOnlyMode ? 7 : 6;
                                                ?>
                                                <tr>
                                                    <td colspan="<?php echo $colCount; ?>"
                                                        style="padding: 8px 0; text-align: right; border: none; font-size: 12px; color: #333;">
                                                        Page <?php echo $last_page_no; ?> of <?php echo $total_pages; ?>
                                                    </td>
                                                </tr>
                                                <?php
                                                ?>
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <script src="https://code.jquery.com/jquery-2.2.4.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#printInvoice').click(function () {
                Popup($('.invoice')[0].outerHTML);
                function Popup(data) {
                    window.print();
                    return true;
                }
            });

            // Calculate optimal rows per page
            function calculateRowsPerPage() {
                var windowHeight = $(window).height();
                var headerHeight = $('.header').outerHeight();
                var availableHeight = windowHeight - headerHeight - 100; // 100px for margins
                var rowHeight = 50; // Approximate row height
                var optimalRows = Math.floor(availableHeight / rowHeight);
                return Math.max(10, Math.min(20, optimalRows)); // Between 10-20 rows
            }

            // Apply page break logic
            function applyPageBreaks() {
                var rowsPerPage = calculateRowsPerPage();
                $('.table-row').each(function (index) {
                    if (index > 0 && index % rowsPerPage === 0) {
                        $(this).addClass('page-break');
                    }
                });
            }

            // Apply on load
            // applyPageBreaks();
        });
    </script>
</body>

</html>
<?php
}
?>